<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $dateFormat     = "datetime";
    protected $allowedFields  = ['event_id', 'ticket_name', 'description', 'price', 'quota', 'reserved_qty', 'sold_qty', 'max_per_order', 'sale_start', 'sale_end', 'status'];

    /** Available = Quota - Reserved Qty - Sold Qty (PRD 8.4) */
    public static function available(array $t): int
    {
        return max(0, (int) $t["quota"] - (int) $t["reserved_qty"] - (int) $t["sold_qty"]);
    }

    /** Status penjualan kategori tiket untuk ditampilkan ke pelanggan. */
    public static function saleState(array $t): string
    {
        $now = date("Y-m-d H:i:s");
        if ($t["status"] !== "active") return "inactive";
        if ($now < $t["sale_start"]) return "upcoming";
        if ($now > $t["sale_end"]) return "closed";
        if (self::available($t) <= 0) return "soldout";
        return "open";
    }
}
