<?php

namespace App\Commands;

use App\Models\EventModel;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Helper untuk uji konkurensi (dipanggil paralel oleh tixly:selftest). */
class Race extends BaseCommand
{
    protected $group       = 'tix.ly';
    protected $name        = 'tixly:race';
    protected $description = '[internal] satu aksi booking/check-in untuk uji konkurensi.';

    public function run(array $params)
    {
        [$mode, $eventId, $arg, $userId] = $params + [null, null, null, null];
        usleep(random_int(0, 30000));
        if ($mode === 'book') {
            try {
                (new BookingService())->create((int) $userId, (new EventModel())->find((int) $eventId), [(int) $arg => 1], ['name' => 'Race', 'email' => 'uji@tixly.test', 'phone' => '081200000000']);
                CLI::write('BOOKED');
            } catch (\DomainException $e) {
                CLI::write('REJECTED ' . $e->getMessage());
            }
        } else {
            $r = (new TicketService())->checkIn($arg, (int) $eventId, ['id' => (int) $userId, 'role' => 'officer']);
            CLI::write($r['ok'] ? 'CHECKED_IN' : 'REJECTED ' . $r['message']);
        }
    }
}
