<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table          = 'e_tickets';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;
    protected $allowedFields  = ['booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status', 'issued_at', 'used_at'];

    public function detailed()
    {
        return $this->select("e_tickets.*, booking_items.ticket_name, booking_items.booking_id, bookings.booking_code, bookings.user_id, bookings.status AS booking_status, bookings.event_id,
                events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.city, events.address, events.poster, events.organizer_id")
            ->join("booking_items", "booking_items.id = e_tickets.booking_item_id")
            ->join("bookings", "bookings.id = booking_items.booking_id")
            ->join("events", "events.id = bookings.event_id");
    }
}
