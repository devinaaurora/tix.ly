<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table          = 'bookings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $dateFormat     = "datetime";
    protected $allowedFields  = ['booking_code', 'user_id', 'event_id', 'customer_name', 'customer_email', 'customer_phone', 'booking_date', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at'];

    public function detailed()
    {
        return $this->select("bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.city, events.poster, events.organizer_id, users.name AS user_name, users.email AS user_email")
            ->join("events", "events.id = bookings.event_id")
            ->join("users", "users.id = bookings.user_id");
    }
}
