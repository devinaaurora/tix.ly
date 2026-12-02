<?php

namespace App\Controllers\Officer;

use App\Controllers\BaseController;
use App\Services\TicketService;

/**
 * Halaman Ticket Officer: pilih acara, kamera pemindai QR, hasil validasi, riwayat check-in (PRD 9.4).
 */
class ScanController extends BaseController
{
    public function index()
    {
        $service = new TicketService();
        $events  = $service->eventsFor(auth_user());
        // Default: acara terdekat yang belum lewat
        $default = $events[0]['id'] ?? 0;
        foreach ($events as $e) {
            if ($e['event_date'] >= date('Y-m-d')) {
                $default = $e['id'];
                break;
            }
        }
        $eventId = (int) ($this->request->getGet('event') ?: $default);
        $event   = null;
        foreach ($events as $e) {
            if ((int) $e['id'] === $eventId) {
                $event = $e;
            }
        }

        $stats  = ['present' => 0, 'total' => 0];
        $recent = [];
        if ($event) {
            [$stats, $recent] = $this->eventStats($eventId);
        }

        return view('officer/scan', [
            'title'  => 'Pindai Tiket',
            'events' => $events,
            'event'  => $event,
            'stats'  => $stats,
            'recent' => $recent,
        ]);
    }

    /** AJAX: validasi token hasil scan / input manual. */
    public function validateTicket()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $result  = (new TicketService())->checkIn((string) $this->request->getPost('token'), $eventId, auth_user());
        [$stats] = $this->eventStats($eventId);

        $t = $result['ticket'] ?? null;

        return $this->response->setJSON([
            'ok'      => $result['ok'],
            'code'    => $result['code'],
            'message' => $result['message'],
            'stats'   => $stats,
            'ticket'  => $t ? [
                'code'     => $t['ticket_code'],
                'name'     => $t['attendee_name'],
                'category' => $t['ticket_name'],
                'event'    => $t['event_name'],
                'booking'  => $t['booking_code'],
                'status'   => $t['status'],
                'used_at'  => $t['used_at'] ? tgl($t['used_at'], false, true) : null,
            ] : null,
            'csrf'    => csrf_hash(),
        ]);
    }

    public function history()
    {
        $db = db_connect();
        $b  = $db->table('check_ins c')->select('c.*, t.ticket_code, t.attendee_name, e.event_name, bi.ticket_name, u.name AS officer_name')
            ->join('e_tickets t', 't.id = c.e_ticket_id')->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('events e', 'e.id = c.event_id')->join('users u', 'u.id = c.officer_id')
            ->orderBy('c.checkin_time', 'DESC')->limit(100);
        if (is_role('officer')) {
            $b->where('c.officer_id', auth_user('id'));
        } elseif (is_role('organizer')) {
            $b->where('e.organizer_id', auth_user('id'));
        }

        return view('officer/history', ['title' => 'Riwayat Check-in', 'rows' => $b->get()->getResultArray()]);
    }

    private function eventStats(int $eventId): array
    {
        $db    = db_connect();
        $stats = $db->query(
            "SELECT SUM(t.status = 'used') AS present, SUM(t.status <> 'cancelled') AS total
             FROM e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id JOIN bookings b ON b.id = bi.booking_id
             WHERE b.event_id = ? AND b.status = 'paid'",
            [$eventId]
        )->getRowArray();
        $recent = $db->table('check_ins c')->select('c.*, t.ticket_code, t.attendee_name, bi.ticket_name, u.name AS officer_name')
            ->join('e_tickets t', 't.id = c.e_ticket_id')->join('booking_items bi', 'bi.id = t.booking_item_id')->join('users u', 'u.id = c.officer_id')
            ->where('c.event_id', $eventId)->orderBy('c.id', 'DESC')->limit(8)->get()->getResultArray();

        return [['present' => (int) ($stats['present'] ?? 0), 'total' => (int) ($stats['total'] ?? 0)], $recent];
    }
}
