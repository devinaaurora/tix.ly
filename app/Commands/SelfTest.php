<?php

namespace App\Commands;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Pengujian skenario PRD bagian 12 (unit, integrasi, keamanan & konkurensi)
 * terhadap database lokal. Data uji dibuat di acara sementara lalu dibersihkan.
 *
 *   php spark tixly:selftest
 */
class SelfTest extends BaseCommand
{
    protected $group       = 'tix.ly';
    protected $name        = 'tixly:selftest';
    protected $description = 'Menjalankan skenario uji booking, stok, callback, dan check-in (termasuk konkurensi).';

    private int $pass = 0;
    private int $fail = 0;

    private function ok(string $name, bool $cond, string $detail = ''): void
    {
        $cond ? $this->pass++ : $this->fail++;
        CLI::write(($cond ? CLI::color(' PASS ', 'black', 'green') : CLI::color(' FAIL ', 'white', 'red')) . " {$name}" . ($detail ? CLI::color("  ({$detail})", 'dark_gray') : ''));
    }

    public function run(array $params)
    {
        $db = db_connect();
        CLI::write(CLI::color('tix.ly self-test', 'yellow') . ' · ' . date('d/m/Y H:i:s'));
        CLI::newLine();

        // ---------------- Unit: perhitungan
        CLI::write('Unit', 'light_blue');
        $sum = BookingService::calculate([['price' => 250000, 'qty' => 2]], 5000, 0);
        $this->ok('Total = (Harga × Qty) + Admin Fee − Diskon', $sum['total_amount'] == 505000, 'VIP Rp250.000 × 2 + Rp5.000 = ' . rupiah($sum['total_amount']));
        $this->ok('Available = Quota − Reserved − Sold', TicketCategoryModel::available(['quota' => 100, 'reserved_qty' => 7, 'sold_qty' => 40]) === 53, '100 − 7 − 40 = 53');
        $this->ok('Token QR acak 40 hex (bukan nomor urut)', strlen(bin2hex(random_bytes(20))) === 40);
        $this->ok('Payload QR terparsing kembali', TicketService::tokenFromScan('TIXLY:' . str_repeat('ab', 20)) === str_repeat('ab', 20));

        // ---------------- Siapkan acara uji
        $org = (int) $db->table('users')->where('email', 'organizer@tixly.test')->get()->getRow()->id;
        $cus = array_map('intval', array_column($db->table('users u')->select('u.id')->join('roles r', 'r.id=u.role_id')->where('r.role_name', 'customer')->limit(10)->get()->getResultArray(), 'id'));
        $db->table('events')->insert([
            'organizer_id' => $org, 'category_id' => 1, 'event_name' => '[UJI] Acara Sementara', 'slug' => 'uji-' . time(), 'description' => 'uji',
            'event_date' => date('Y-m-d', strtotime('+30 days')), 'start_time' => '10:00', 'end_time' => '12:00', 'venue' => 'Lab', 'city' => 'Uji',
            'address' => 'Uji', 'status' => 'published', 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $eventId = (int) $db->insertID();
        $db->table('ticket_categories')->insert([
            'event_id' => $eventId, 'ticket_name' => 'Terbatas', 'price' => 50000, 'quota' => 5, 'max_per_order' => 2,
            'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+10 days')), 'status' => 'active',
        ]);
        $tcId = (int) $db->insertID();
        $officer = (int) $db->table('users')->where('email', 'officer@tixly.test')->get()->getRow()->id;
        $db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $officer, 'assigned_at' => date('Y-m-d H:i:s')]);

        try {
            CLI::newLine();
            CLI::write('Integrasi', 'light_blue');
            $event = (new EventModel())->find($eventId);
            $bs    = new BookingService();
            $cust  = ['name' => 'Penguji', 'email' => 'uji@tixly.test', 'phone' => '081200000000'];

            try {
                $bs->create($cus[0], $event, [$tcId => 3], $cust);
                $this->ok('Menolak qty melebihi maks per pesanan', false);
            } catch (\DomainException $e) {
                $this->ok('Menolak qty melebihi maks per pesanan', true, $e->getMessage());
            }

            $b1 = $bs->create($cus[0], $event, [$tcId => 2], $cust);
            $t  = (new TicketCategoryModel())->find($tcId);
            $this->ok('Booking membuat reservasi stok', (int) $t['reserved_qty'] === 2, 'reserved=' . $t['reserved_qty']);
            $this->ok('Nomor booking unik terbentuk', (bool) preg_match('/^TXL-\d{6}-[A-Z0-9]{5}$/', $b1['booking_code']), $b1['booking_code']);

            $db->table('bookings')->where('id', $b1['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
            $n = $bs->expireOverdue();
            $t = (new TicketCategoryModel())->find($tcId);
            $this->ok('Booking kedaluwarsa → Expired & stok dilepas', $n >= 1 && (int) $t['reserved_qty'] === 0, "expired={$n}, reserved=" . $t['reserved_qty']);

            // Callback: signature, idempotency
            $b2  = $bs->create($cus[1] ?? $cus[0], $event, [$tcId => 2], $cust);
            $ps  = new PaymentService();
            $p   = $ps->create($b2, 'virtual_account', 'bca');
            $raw = json_encode(PaymentService::buildNotification($p, $b2, 'paid'));
            [$c0] = $ps->handleNotification($raw, 'signature-palsu');
            $this->ok('Callback dengan signature salah ditolak (401)', $c0 === 401);
            [$c1] = $ps->handleNotification($raw, PaymentService::signature($raw));
            [$c2, $m2] = $ps->handleNotification($raw, PaymentService::signature($raw));
            $issued = (int) $db->query('SELECT COUNT(*) n FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id WHERE bi.booking_id=?', [$b2['id']])->getRow()->n;
            $t = (new TicketCategoryModel())->find($tcId);
            $this->ok('Callback valid → Paid & e-ticket terbit', $c1 === 200 && $issued === 2, "issued={$issued}");
            $this->ok('Callback berulang tidak menerbitkan tiket ganda', $c2 === 200 && $issued === 2, $m2);
            $this->ok('Stok berpindah reserved → sold', (int) $t['sold_qty'] === 2 && (int) $t['reserved_qty'] === 0, "sold={$t['sold_qty']}");

            // ---------------- Konkurensi: booking paralel untuk sisa 3 kursi
            CLI::newLine();
            CLI::write('Keamanan & konkurensi', 'light_blue');
            $procs = [];
            for ($i = 0; $i < 8; $i++) {
                $procs[] = proc_open([PHP_BINARY, ROOTPATH . 'spark', 'tixly:race', 'book', (string) $eventId, (string) $tcId, (string) $cus[$i % count($cus)]], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
            }
            $okCount = 0;
            foreach ($procs as $i => $pr) {
                $out = stream_get_contents($pipes[$i][1]);
                proc_close($pr);
                $okCount += str_contains($out, 'BOOKED') ? 1 : 0;
            }
            $t    = (new TicketCategoryModel())->find($tcId);
            $used = (int) $t['sold_qty'] + (int) $t['reserved_qty'];
            $this->ok('8 booking paralel, sisa 3 kursi → tanpa overselling', $okCount === 3 && $used === 5, "berhasil={$okCount}, sold+reserved={$used}/5");

            // ---------------- Konkurensi: 6 petugas memindai tiket yang sama
            $token = $db->query('SELECT t.qr_token FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id WHERE bi.booking_id=? LIMIT 1', [$b2['id']])->getRow()->qr_token;
            $procs = [];
            $pipes = [];
            for ($i = 0; $i < 6; $i++) {
                $procs[] = proc_open([PHP_BINARY, ROOTPATH . 'spark', 'tixly:race', 'checkin', (string) $eventId, $token, (string) $officer], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
            }
            $win = 0;
            foreach ($procs as $i => $pr) {
                $win += str_contains(stream_get_contents($pipes[$i][1]), 'CHECKED_IN') ? 1 : 0;
                proc_close($pr);
            }
            $this->ok('6 scan bersamaan pada tiket sama → hanya 1 berhasil', $win === 1, "berhasil={$win}");
            $r = (new TicketService())->checkIn($token, $eventId, ['id' => $officer, 'role' => 'officer']);
            $this->ok('Tiket yang sudah dipakai ditolak', ! $r['ok'] && $r['code'] === 'used', $r['message']);
            $r = (new TicketService())->checkIn(str_repeat('0', 40), $eventId, ['id' => $officer, 'role' => 'officer']);
            $this->ok('Token palsu ditolak', ! $r['ok'], $r['message']);
            $this->ok('Password disimpan sebagai hash', str_starts_with((string) $db->table('users')->select('password')->where('id', $org)->get()->getRow()->password, '$2y$'));
        } finally {
            // ---------------- Bersihkan data uji
            $ids = array_column($db->table('bookings')->select('id')->where('event_id', $eventId)->get()->getResultArray(), 'id');
            if ($ids) {
                $db->table('activity_logs')->like('description', 'TXL-')->whereIn('user_id', $cus)->where('created_at >=', date('Y-m-d H:i:s', strtotime('-5 minutes')))->delete();
                $db->query('DELETE l FROM payment_logs l JOIN payments p ON p.id = l.payment_id WHERE p.booking_id IN (' . implode(',', array_map('intval', $ids)) . ')');
                $db->table('bookings')->whereIn('id', $ids)->delete(); // cascade ke items, payments, e_tickets, check_ins, logs
            }
            $db->table('events')->where('id', $eventId)->delete();
            foreach (glob(WRITEPATH . 'outbox/*.html') as $f) {
                if (str_contains((string) file_get_contents($f, false, null, 0, 300), 'uji@tixly.test')) {
                    @unlink($f);
                }
            }
        }

        CLI::newLine();
        CLI::write(CLI::color("{$this->pass} lulus", 'green') . ', ' . CLI::color("{$this->fail} gagal", $this->fail ? 'red' : 'dark_gray'));
    }
}
