<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $dateFormat     = "datetime";
    protected $allowedFields  = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'city', 'address', 'status', 'is_featured'];

    /** Query event lengkap dengan kategori, organizer, harga termurah & sisa kuota. */
    public function detailed()
    {
        return $this->select("events.*, event_categories.category_name, event_categories.slug AS category_slug, event_categories.icon AS category_icon, users.name AS organizer_name,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = \"active\" AND tc.deleted_at IS NULL AND tc.sale_end >= NOW()) AS min_price,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = \"active\" AND tc.deleted_at IS NULL) AS available_qty,
                (SELECT COALESCE(SUM(tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS sold_total", false)
            ->join("event_categories", "event_categories.id = events.category_id")
            ->join("users", "users.id = events.organizer_id");
    }

    /** Event yang tampil ke publik. */
    public function published()
    {
        return $this->detailed()->where("events.status", "published")->where("events.event_date >=", date("Y-m-d"));
    }
}
