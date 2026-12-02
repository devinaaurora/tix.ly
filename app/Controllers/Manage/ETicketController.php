<?php

namespace App\Controllers\Manage;

/** Data e-ticket & rekap kehadiran (FR-060). */
class ETicketController extends ManageBaseController
{
    public function index()
    {
        $event  = (int) $this->request->getGet('event');
        $status = (string) $this->request->getGet('status');
        $b      = db_connect()->table('e_tickets t')
            ->select('t.*, bi.ticket_name, b.booking_code, e.event_name, e.event_date')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
            ->orderBy('t.issued_at', 'DESC')->limit(1000);
        if ($this->orgId) {
            $b->where('e.organizer_id', $this->orgId);
        }
        if ($event) {
            $b->where('e.id', $event);
        }
        if ($status !== '') {
            $b->where('t.status', $status);
        }

        return $this->render('etickets/index', ['title' => 'E-Ticket', 'rows' => $b->get()->getResultArray(), 'events' => $this->eventOptions(), 'event' => $event, 'status' => $status]);
    }

    public function checkins()
    {
        $db    = db_connect();
        $recap = $db->table('events e')
            ->select("e.id, e.event_name, e.event_date, SUM(t.status = 'used') present, SUM(t.status <> 'cancelled') total")
            ->join('bookings b', "b.event_id = e.id AND b.status = 'paid'")->join('booking_items bi', 'bi.booking_id = b.id')->join('e_tickets t', 't.booking_item_id = bi.id')
            ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('e.event_date', 'DESC');
        $log = $db->table('check_ins c')->select('c.*, t.ticket_code, t.attendee_name, e.event_name, u.name officer_name')
            ->join('e_tickets t', 't.id = c.e_ticket_id')->join('events e', 'e.id = c.event_id')->join('users u', 'u.id = c.officer_id')
            ->orderBy('c.id', 'DESC')->limit(200);
        if ($this->orgId) {
            $recap->where('e.organizer_id', $this->orgId);
            $log->where('e.organizer_id', $this->orgId);
        }

        return $this->render('etickets/checkins', ['title' => 'Check-in', 'recap' => $recap->get()->getResultArray(), 'log' => $log->get()->getResultArray()]);
    }
}
