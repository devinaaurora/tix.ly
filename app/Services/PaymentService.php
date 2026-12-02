<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Pembayaran & callback payment gateway.
 * FR-036 s.d. FR-044, PRD 11.5 (signature, pencocokan nominal, transisi status sah, idempotency, log).
 *
 * Gateway yang dipakai adalah "tix.ly Pay" — simulator payment gateway (sandbox) bawaan aplikasi.
 * Kontrak callback-nya dibuat menyerupai gateway sungguhan: JSON body + header X-Tixly-Signature
 * (HMAC-SHA256 atas raw body dengan server key). Untuk gateway asli (Midtrans/Xendit) cukup ganti
 * method signature() dan mapping payload di handleNotification().
 */
class PaymentService
{
    private BaseConnection $db;

    public const CHANNELS = [
        'virtual_account' => ['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'mandiri' => 'Mandiri'],
        'qris'            => ['qris' => 'QRIS'],
        'ewallet'         => ['gopay' => 'GoPay', 'ovo' => 'OVO', 'dana' => 'DANA', 'shopeepay' => 'ShopeePay'],
        'bank_transfer'   => ['bca' => 'BCA', 'mandiri' => 'Mandiri'],
    ];

    public function __construct()
    {
        $this->db = db_connect();
    }

    public static function serverKey(): string
    {
        return (string) env('payment.serverKey', 'SB-TIXLY-SERVER-KEY');
    }

    public static function signature(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, self::serverKey());
    }

    /** FR-037: membuat transaksi pembayaran untuk booking pending. */
    public function create(array $booking, string $method, ?string $channel = null): array
    {
        if ($booking['status'] !== 'pending') {
            throw new DomainException('Booking ini tidak menunggu pembayaran.');
        }
        if (strtotime($booking['expired_at']) < time()) {
            (new BookingService())->expireOverdue();

            throw new DomainException('Batas waktu pembayaran sudah lewat.');
        }
        if (! isset(PaymentModel::METHODS[$method]) || $method === 'manual') {
            throw new DomainException('Metode pembayaran tidak dikenal.');
        }
        $channels = self::CHANNELS[$method];
        $channel  = isset($channels[$channel]) ? $channel : array_key_first($channels);

        $model = new PaymentModel();
        // Satu percobaan pending per metode+channel: gunakan ulang bila ada
        $existing = $model->where(['booking_id' => $booking['id'], 'payment_method' => $method, 'payment_channel' => $channel, 'payment_status' => 'pending'])->first();
        if ($existing) {
            return $existing;
        }

        $ref = 'PAY-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $va  = null;
        if (in_array($method, ['virtual_account', 'bank_transfer'], true)) {
            $prefix = ['bca' => '39358', 'bni' => '98812', 'bri' => '26215', 'mandiri' => '89508'][$channel] ?? '88000';
            $va     = $method === 'virtual_account'
                ? $prefix . str_pad((string) random_int(0, 99999999999), 11, '0', STR_PAD_LEFT)
                : ['bca' => '8730-555-210', 'mandiri' => '142-00-1234567-8'][$channel];
        }
        $id = $model->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $ref,
            'payment_method'    => $method,
            'payment_channel'   => $channel,
            'va_number'         => $va,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
            'expired_at'        => $booking['expired_at'],
        ]);
        log_activity('payment.create', "Membuat pembayaran {$ref} via " . PaymentModel::METHODS[$method] . " untuk {$booking['booking_code']}");

        return $model->find($id);
    }

    /**
     * Payload notifikasi standar yang dikirim gateway (dipakai juga oleh simulator).
     */
    public static function buildNotification(array $payment, array $booking, string $status): array
    {
        return [
            'event_id'          => 'evt_' . bin2hex(random_bytes(10)),
            'payment_reference' => $payment['payment_reference'],
            'booking_code'      => $booking['booking_code'],
            'status'            => $status,                // paid | failed | expired
            'amount'            => (int) round((float) $payment['amount']),
            'payment_method'    => $payment['payment_method'],
            'payment_channel'   => $payment['payment_channel'],
            'paid_at'           => $status === 'paid' ? date('c') : null,
            'sent_at'           => date('c'),
        ];
    }

    /**
     * FR-039 s.d. FR-041: memproses notifikasi/callback dari payment gateway.
     *
     * @return array{0:int,1:string} [HTTP status, pesan]
     */
    public function handleNotification(string $rawBody, ?string $signature): array
    {
        $payload  = json_decode($rawBody, true);
        $sigValid = $signature !== null && hash_equals(self::signature($rawBody), $signature);
        $eventId  = is_array($payload) ? (string) ($payload['event_id'] ?? '') : '';
        $logs     = new PaymentLogModel();
        $payment  = is_array($payload) && ! empty($payload['payment_reference'])
            ? (new PaymentModel())->where('payment_reference', $payload['payment_reference'])->first()
            : null;

        $log = function (string $result) use ($logs, $payment, $eventId, $rawBody, $sigValid) {
            $logs->insert([
                'payment_id'       => $payment['id'] ?? null,
                'gateway_event_id' => $eventId ?: 'unknown',
                'payload'          => mb_substr($rawBody, 0, 5000),
                'signature_valid'  => $sigValid ? 1 : 0,
                'result'           => $result,
                'processed_at'     => date('Y-m-d H:i:s'),
            ]);
        };

        if (! is_array($payload) || $eventId === '') {
            $log('rejected: payload tidak valid');

            return [400, 'Payload tidak valid'];
        }
        if (! $sigValid) {
            $log('rejected: signature tidak valid');

            return [401, 'Signature tidak valid'];
        }
        // Idempotency: event yang sama tidak diproses dua kali (replay / retry gateway)
        if ($logs->where('gateway_event_id', $eventId)->where('signature_valid', 1)->like('result', 'processed', 'after')->countAllResults() > 0) {
            $log('duplicate: diabaikan');

            return [200, 'Notifikasi sudah pernah diproses'];
        }
        if (! $payment) {
            $log('rejected: referensi pembayaran tidak ditemukan');

            return [404, 'Referensi pembayaran tidak ditemukan'];
        }
        $booking = (new BookingModel())->find($payment['booking_id']);
        if (($payload['booking_code'] ?? '') !== $booking['booking_code']
            || (int) $payload['amount'] !== (int) round((float) $payment['amount'])
            || (int) round((float) $payment['amount']) !== (int) round((float) $booking['total_amount'])) {
            $log('rejected: data transaksi tidak cocok');

            return [422, 'Booking code atau nominal tidak cocok'];
        }

        $status = (string) ($payload['status'] ?? '');

        try {
            $result = match ($status) {
                'paid'              => $this->completePaid($payment),
                'failed', 'expired' => $this->markFailed($payment, $status),
                default             => throw new DomainException('Status tidak dikenal'),
            };
        } catch (DomainException $e) {
            $log('rejected: ' . $e->getMessage());

            return [409, $e->getMessage()];
        }
        $log('processed: ' . $result);

        return [200, $result];
    }

    /**
     * Menyelesaikan pembayaran sukses: reserved -> sold, booking Paid, terbitkan e-ticket.
     * Hanya satu pembayaran sukses yang boleh menyelesaikan booking (PRD 8.3).
     */
    public function completePaid(array $payment): string
    {
        $this->db->transStart();
        $p = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$payment['id']])->getRowArray();
        $b = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$p['booking_id']])->getRowArray();

        if ($p['payment_status'] === 'paid') {
            $this->db->transComplete();

            return 'sudah lunas sebelumnya';
        }
        if ($p['payment_status'] !== 'pending') {
            $this->db->transComplete();

            throw new DomainException("Transisi {$p['payment_status']} -> paid tidak sah");
        }
        if ($b['status'] !== 'pending') {
            $this->db->transComplete();

            throw new DomainException("Booking berstatus {$b['status']}, pembayaran perlu ditinjau/refund manual");
        }

        $now = date('Y-m-d H:i:s');
        foreach ((new BookingService())->items((int) $b['id']) as $it) {
            $this->db->query(
                'UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0), sold_qty = sold_qty + ? WHERE id = ?',
                [$it['quantity'], $it['quantity'], $it['ticket_category_id']]
            );
        }
        $this->db->table('payments')->where('id', $p['id'])->update(['payment_status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);
        $this->db->table('payments')->where('booking_id', $b['id'])->where('id !=', $p['id'])->where('payment_status', 'pending')
            ->update(['payment_status' => 'failed', 'updated_at' => $now]);
        $this->db->table('bookings')->where('id', $b['id'])->update(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);
        $issued = (new TicketService())->issueForBooking((int) $b['id']);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new DomainException('Gagal menyimpan pembayaran');
        }
        log_activity('payment.paid', "Pembayaran {$p['payment_reference']} lunas, {$issued} e-ticket diterbitkan untuk {$b['booking_code']}", (int) $b['user_id']);
        (new NotificationService())->sendETickets((int) $b['id']);

        return "booking {$b['booking_code']} lunas, {$issued} e-ticket terbit";
    }

    public function markFailed(array $payment, string $status): string
    {
        $updated = $this->db->table('payments')->where('id', $payment['id'])->where('payment_status', 'pending')
            ->update(['payment_status' => $status === 'expired' ? 'expired' : 'failed', 'updated_at' => date('Y-m-d H:i:s')]);
        if (! $updated || $this->db->affectedRows() === 0) {
            throw new DomainException("Pembayaran berstatus {$payment['payment_status']}, tidak dapat diubah ke {$status}");
        }

        return "pembayaran {$payment['payment_reference']} {$status}";
    }

    /** Booking gratis (total Rp0) langsung lunas. */
    public function completeFreeBooking(array $booking): void
    {
        $model = new PaymentModel();
        $id    = $model->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => 'FREE-' . $booking['booking_code'],
            'payment_method'    => 'manual',
            'payment_channel'   => 'gratis',
            'amount'            => 0,
            'payment_status'    => 'pending',
            'expired_at'        => $booking['expired_at'],
        ]);
        $this->completePaid($model->find($id));
    }

    /** Konfirmasi manual oleh admin/organizer (metode opsional pada PRD 4.5). */
    public function confirmManual(array $booking, int $adminId): string
    {
        $model = new PaymentModel();
        $p     = $model->where(['booking_id' => $booking['id'], 'payment_status' => 'pending'])->orderBy('id', 'DESC')->first();
        if (! $p) {
            $id = $model->insert([
                'booking_id'        => $booking['id'],
                'payment_reference' => 'MAN-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2))),
                'payment_method'    => 'manual',
                'payment_channel'   => 'admin',
                'amount'            => $booking['total_amount'],
                'payment_status'    => 'pending',
                'expired_at'        => $booking['expired_at'],
            ]);
            $p = $model->find($id);
        }
        $msg = $this->completePaid($p);
        log_activity('payment.manual', "Konfirmasi manual pembayaran {$booking['booking_code']}", $adminId);

        return $msg;
    }

    /** Refund: booking Refunded, tiket yang belum dipakai dibatalkan, stok dikembalikan. */
    public function refund(array $booking, int $adminId): void
    {
        if ($booking['status'] !== 'paid') {
            throw new DomainException('Hanya booking lunas yang dapat direfund.');
        }
        $this->db->transStart();
        $now = date('Y-m-d H:i:s');
        foreach ((new BookingService())->items((int) $booking['id']) as $it) {
            $unused = $this->db->table('e_tickets')->where('booking_item_id', $it['id'])->where('status', 'valid')->countAllResults();
            $this->db->table('e_tickets')->where('booking_item_id', $it['id'])->where('status', 'valid')->update(['status' => 'cancelled']);
            $this->db->query('UPDATE ticket_categories SET sold_qty = GREATEST(sold_qty - ?, 0) WHERE id = ?', [$unused, $it['ticket_category_id']]);
        }
        $this->db->table('payments')->where('booking_id', $booking['id'])->where('payment_status', 'paid')->update(['payment_status' => 'refunded', 'updated_at' => $now]);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => 'refunded', 'updated_at' => $now]);
        $this->db->transComplete();
        log_activity('booking.refund', "Refund booking {$booking['booking_code']}", $adminId);
    }
}
