<?php

namespace App\Services;

use App\Libraries\AppSettings;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Logika pemesanan: validasi, reservasi stok atomik, kedaluwarsa, pembatalan.
 * FR-026 s.d. FR-035, PRD 8.3–8.4, 11.1–11.2
 */
class BookingService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Total = (Harga × Quantity) + Admin Fee − Discount
     */
    public static function calculate(array $lines, ?int $adminFee = null, float $discount = 0): array
    {
        $subtotal = 0;
        foreach ($lines as $l) {
            $subtotal += (float) $l['price'] * (int) $l['qty'];
        }
        $fee = $subtotal > 0 ? (float) ($adminFee ?? AppSettings::get('admin_fee', 5000)) : 0;

        return [
            'subtotal'     => $subtotal,
            'admin_fee'    => $fee,
            'discount'     => $discount,
            'total_amount' => max(0, $subtotal + $fee - $discount),
        ];
    }

    /**
     * Membuat booking + reservasi stok dalam satu database transaction dengan row locking
     * (SELECT ... FOR UPDATE) agar tidak terjadi overselling.
     *
     * @param array<int,int> $quantities  [ticket_category_id => qty]
     * @param array          $customer    name, email, phone
     * @param array          $attendees   [ticket_category_id => [ [name,email], ... ]]
     */
    public function create(int $userId, array $event, array $quantities, array $customer, array $attendees = []): array
    {
        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new DomainException('Pilih minimal satu tiket.');
        }
        if ($event['status'] !== 'published' || $event['event_date'] < date('Y-m-d')) {
            throw new DomainException('Acara ini tidak sedang membuka penjualan.');
        }

        $this->db->transException(true)->transStart();

        try {
            $ids  = array_keys($quantities);
            $rows = $this->db->query(
                'SELECT * FROM ticket_categories WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                [...$ids, $event['id']]
            )->getResultArray();

            if (count($rows) !== count($ids)) {
                throw new DomainException('Kategori tiket tidak valid untuk acara ini.');
            }

            $lines = [];
            foreach ($rows as $t) {
                $qty   = $quantities[$t['id']];
                $state = TicketCategoryModel::saleState($t);
                if ($state !== 'open') {
                    $msg = ['soldout' => 'sudah habis', 'upcoming' => 'belum dibuka', 'closed' => 'sudah ditutup', 'inactive' => 'tidak aktif'][$state];

                    throw new DomainException("Tiket {$t['ticket_name']} {$msg}.");
                }
                if ($qty > (int) $t['max_per_order']) {
                    throw new DomainException("Maksimal {$t['max_per_order']} tiket {$t['ticket_name']} per pesanan.");
                }
                $available = TicketCategoryModel::available($t);
                if ($qty > $available) {
                    throw new DomainException("Sisa tiket {$t['ticket_name']} hanya {$available}.");
                }
                $lines[] = ['ticket' => $t, 'qty' => $qty, 'price' => (float) $t['price']];
            }

            $sum       = self::calculate($lines);
            $expiry    = (int) AppSettings::get('expiry_minutes', 15);
            $now       = date('Y-m-d H:i:s');
            $isFree    = $sum['total_amount'] <= 0;
            $bookingId = (new BookingModel())->insert([
                'booking_code'   => $this->generateCode(),
                'user_id'        => $userId,
                'event_id'       => $event['id'],
                'customer_name'  => $customer['name'],
                'customer_email' => strtolower($customer['email']),
                'customer_phone' => $customer['phone'],
                'booking_date'   => $now,
                'subtotal'       => $sum['subtotal'],
                'admin_fee'      => $sum['admin_fee'],
                'discount'       => $sum['discount'],
                'total_amount'   => $sum['total_amount'],
                'status'         => 'pending',
                'expired_at'     => date('Y-m-d H:i:s', strtotime("+{$expiry} minutes")),
            ]);

            $itemModel = new BookingItemModel();
            foreach ($lines as $l) {
                $t = $l['ticket'];
                // Reservasi stok (atomik di dalam transaksi + lock)
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$l['qty'], $t['id']]);

                $people = [];
                for ($i = 0; $i < $l['qty']; $i++) {
                    $a        = $attendees[$t['id']][$i] ?? [];
                    $people[] = [
                        'name'  => trim($a['name'] ?? '') ?: $customer['name'],
                        'email' => trim($a['email'] ?? '') ?: $customer['email'],
                    ];
                }
                $itemModel->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $t['id'],
                    'ticket_name'        => $t['ticket_name'],
                    'quantity'           => $l['qty'],
                    'unit_price'         => $l['price'],          // snapshot harga
                    'subtotal'           => $l['price'] * $l['qty'],
                    'attendees'          => json_encode($people),
                ]);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->db->transException(false);
            log_message('error', 'Booking gagal: ' . $e->getMessage());

            throw $e instanceof DomainException ? $e : new DomainException('Pemesanan gagal diproses, silakan coba lagi.', 0, $e);
        }
        $this->db->transException(false);

        $booking = (new BookingModel())->find($bookingId);
        log_activity('booking.create', "Membuat booking {$booking['booking_code']} ({$event['event_name']})", $userId);

        // Acara gratis: langsung terbit tanpa pembayaran
        if ($isFree) {
            (new PaymentService())->completeFreeBooking($booking);
            $booking = (new BookingModel())->find($bookingId);
        }

        return $booking;
    }

    private function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $rand = '';
            for ($i = 0; $i < 5; $i++) {
                $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'TXL-' . date('ymd') . '-' . $rand;
        } while ((new BookingModel())->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }

    /**
     * Melepas stok booking yang direservasi. Dipanggil di dalam transaksi.
     */
    public function releaseStock(int $bookingId): void
    {
        $items = (new BookingItemModel())->where('booking_id', $bookingId)->findAll();
        foreach ($items as $it) {
            $this->db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0) WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
        }
    }

    /**
     * FR-034: batalkan booking pending yang melewati batas waktu, lepaskan stok.
     */
    public function expireOverdue(): int
    {
        $ids = array_column(
            $this->db->table('bookings')->select('id')->where('status', 'pending')->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray(),
            'id'
        );
        $count = 0;
        foreach ($ids as $id) {
            if ($this->transition((int) $id, 'expired')) {
                $count++;
            }
        }

        return $count;
    }

    public function cancel(int $bookingId, ?int $byUser = null): bool
    {
        $ok = $this->transition($bookingId, 'cancelled');
        if ($ok) {
            $b = (new BookingModel())->find($bookingId);
            log_activity('booking.cancel', "Membatalkan booking {$b['booking_code']}", $byUser);
        }

        return $ok;
    }

    /** pending -> expired / cancelled dengan pelepasan stok yang atomik. */
    private function transition(int $bookingId, string $to): bool
    {
        $this->db->transStart();
        $row = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
        if (! $row || $row['status'] !== 'pending') {
            $this->db->transComplete();

            return false;
        }
        $this->releaseStock($bookingId);
        $this->db->table('bookings')->where('id', $bookingId)->update(['status' => $to, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->db->table('payments')->where('booking_id', $bookingId)->where('payment_status', 'pending')
            ->update(['payment_status' => $to === 'expired' ? 'expired' : 'failed', 'updated_at' => date('Y-m-d H:i:s')]);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function items(int $bookingId): array
    {
        return (new BookingItemModel())->where('booking_id', $bookingId)->findAll();
    }

    public function payments(int $bookingId): array
    {
        return (new PaymentModel())->where('booking_id', $bookingId)->orderBy('id', 'DESC')->findAll();
    }
}
