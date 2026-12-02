<?php

namespace App\Services;

use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Penerbitan e-ticket (FR-045 s.d. FR-051) dan validasi QR / check-in (FR-052 s.d. FR-060, PRD 11.4).
 */
class TicketService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Terbitkan satu e-ticket per kursi. Idempoten: item yang sudah punya tiket dilewati.
     */
    public function issueForBooking(int $bookingId): int
    {
        $model  = new ETicketModel();
        $issued = 0;
        foreach ((new BookingService())->items($bookingId) as $it) {
            if ($model->where('booking_item_id', $it['id'])->countAllResults() > 0) {
                continue;
            }
            $people = json_decode((string) $it['attendees'], true) ?: [];
            for ($i = 0; $i < (int) $it['quantity']; $i++) {
                $model->insert([
                    'booking_item_id' => $it['id'],
                    'ticket_code'     => $this->ticketCode(),
                    'attendee_name'   => $people[$i]['name'] ?? '-',
                    'attendee_email'  => $people[$i]['email'] ?? null,
                    // token acak 160-bit, bukan nomor urut (PRD 11.4)
                    'qr_token'        => bin2hex(random_bytes(20)),
                    'status'          => 'valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    private function ticketCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $c = 'TIX-';
            for ($i = 0; $i < 8; $i++) {
                $c .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ((new ETicketModel())->where('ticket_code', $c)->countAllResults() > 0);

        return $c;
    }

    /** Isi QR: prefiks aplikasi + token. */
    public static function qrPayload(string $token): string
    {
        return 'TIXLY:' . $token;
    }

    public static function tokenFromScan(string $raw): string
    {
        $raw = trim($raw);
        if (str_starts_with($raw, 'TIXLY:')) {
            $raw = substr($raw, 6);
        }

        return strtolower(preg_replace('/[^a-fA-F0-9]/', '', $raw));
    }

    /** Event yang boleh divalidasi oleh user (officer: yang ditugaskan; organizer: miliknya; admin: semua). */
    public function eventsFor(array $user): array
    {
        $m = (new EventModel())->select('events.id, events.event_name, events.event_date, events.venue')
            ->whereIn('events.status', ['published', 'archived'])->orderBy('event_date', 'ASC');
        if ($user['role'] === 'officer') {
            $ids = array_column((new EventOfficerModel())->where('officer_id', $user['id'])->findAll(), 'event_id');
            if ($ids === []) {
                return [];
            }
            $m->whereIn('events.id', $ids);
        } elseif ($user['role'] === 'organizer') {
            $m->where('organizer_id', $user['id']);
        }

        return $m->findAll();
    }

    /**
     * Check-in atomik: UPDATE ... WHERE status='valid' memastikan dua petugas
     * yang memindai bersamaan tidak sama-sama berhasil.
     */
    public function checkIn(string $raw, int $eventId, array $officer): array
    {
        $token   = self::tokenFromScan($raw);
        $allowed = array_column($this->eventsFor($officer), 'id');
        if (! in_array($eventId, array_map('intval', $allowed), true)) {
            return ['ok' => false, 'code' => 'forbidden', 'message' => 'Anda tidak ditugaskan pada acara ini.'];
        }
        if (strlen($token) !== 40) {
            return ['ok' => false, 'code' => 'unknown', 'message' => 'QR Code tidak dikenali sebagai tiket tix.ly.'];
        }

        $ticket = (new ETicketModel())->detailed()->where('e_tickets.qr_token', $token)->first();
        if (! $ticket) {
            return ['ok' => false, 'code' => 'unknown', 'message' => 'Tiket tidak ditemukan / palsu.'];
        }

        $now    = date('Y-m-d H:i:s');
        $reject = function (string $code, string $msg) use ($ticket, $eventId, $officer, $now) {
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $eventId, 'officer_id' => $officer['id'],
                'checkin_time' => $now, 'status' => 'rejected', 'note' => $msg,
            ]);

            return ['ok' => false, 'code' => $code, 'message' => $msg, 'ticket' => $ticket];
        };

        if ((int) $ticket['event_id'] !== $eventId) {
            return $reject('wrong_event', 'Tiket ini untuk acara lain: ' . $ticket['event_name']);
        }
        if ($ticket['booking_status'] !== 'paid') {
            return $reject('unpaid', 'Pembayaran tiket belum terverifikasi.');
        }
        if ($ticket['status'] === 'cancelled') {
            return $reject('cancelled', 'Tiket sudah dibatalkan.');
        }
        if ($ticket['status'] === 'used') {
            return $reject('used', 'Tiket sudah digunakan pada ' . tgl($ticket['used_at'], false, true) . '.');
        }

        $this->db->transStart();
        $this->db->query("UPDATE e_tickets SET status = 'used', used_at = ? WHERE id = ? AND status = 'valid'", [$now, $ticket['id']]);
        $won = $this->db->affectedRows() === 1;
        if ($won) {
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $eventId, 'officer_id' => $officer['id'],
                'checkin_time' => $now, 'status' => 'success', 'note' => 'Check-in berhasil',
            ]);
        }
        $this->db->transComplete();

        if (! $won) {
            return $reject('used', 'Tiket baru saja divalidasi petugas lain.');
        }
        log_activity('checkin', "Check-in {$ticket['ticket_code']} ({$ticket['attendee_name']})", $officer['id']);
        $ticket['status']  = 'used';
        $ticket['used_at'] = $now;

        return ['ok' => true, 'code' => 'success', 'message' => 'Check-in berhasil. Selamat datang!', 'ticket' => $ticket];
    }
}
