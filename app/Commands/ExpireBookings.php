<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * FR-034: jalankan via cron tiap menit
 *   * * * * * cd /path/tixly && php spark bookings:expire >> /dev/null 2>&1
 * (Aplikasi juga menjalankan pengecekan ini secara lazy saat halaman terkait dibuka.)
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'tix.ly';
    protected $name        = 'bookings:expire';
    protected $description = 'Membatalkan booking pending yang melewati batas pembayaran dan melepas stok.';

    public function run(array $params)
    {
        $n = (new BookingService())->expireOverdue();
        CLI::write("{$n} booking kedaluwarsa diproses.", $n ? 'yellow' : 'green');
    }
}
