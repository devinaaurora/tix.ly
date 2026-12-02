<?php

namespace App\Database\Seeds;

use App\Libraries\PosterArt;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\Database\Seeder;

/**
 * Data contoh tix.ly: role, akun demo, kategori, acara, tiket, dan transaksi.
 * Jalankan: php spark db:seed TixlySeeder
 * Semua akun demo memakai password: password123
 */
class TixlySeeder extends Seeder
{
    public function run()
    {
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');
        $pw  = password_hash('password123', PASSWORD_DEFAULT);

        // ---------------------------------------------------------- roles
        $db->table('roles')->insertBatch([
            ['id' => 1, 'role_name' => 'admin', 'description' => 'Akses penuh'],
            ['id' => 2, 'role_name' => 'organizer', 'description' => 'Kelola acara sendiri'],
            ['id' => 3, 'role_name' => 'officer', 'description' => 'Validasi QR tiket'],
            ['id' => 4, 'role_name' => 'customer', 'description' => 'Pesan & bayar tiket'],
        ]);

        // ---------------------------------------------------------- users
        $users = [
            ['Administrator tix.ly', 'admin@tixly.test', 1, '081200000001'],
            ['Kolektif Senja Kreatif', 'organizer@tixly.test', 2, '081200000002'],
            ['Ruang Temu Komunitas', 'organizer2@tixly.test', 2, '081200000003'],
            ['Rizky Pratama', 'officer@tixly.test', 3, '081200000004'],
            ['Nadia Putri', 'officer2@tixly.test', 3, '081200000005'],
            ['Budi Santoso', 'customer@tixly.test', 4, '081234567890'],
            ['Siti Rahmawati', 'siti@tixly.test', 4, '081300000011'],
            ['Andi Wijaya', 'andi@tixly.test', 4, '081300000012'],
            ['Larasati Dewi', 'laras@tixly.test', 4, '081300000013'],
            ['Fajar Nugroho', 'fajar@tixly.test', 4, '081300000014'],
            ['Maya Anggraini', 'maya@tixly.test', 4, '081300000015'],
            ['Dimas Saputra', 'dimas@tixly.test', 4, '081300000016'],
            ['Intan Permata', 'intan@tixly.test', 4, '081300000017'],
        ];
        $uid = [];
        foreach ($users as [$name, $email, $role, $phone]) {
            $db->table('users')->insert([
                'role_id' => $role, 'name' => $name, 'email' => $email, 'password' => $pw, 'phone' => $phone,
                'status' => 'active', 'created_at' => date('Y-m-d H:i:s', strtotime('-40 days')), 'updated_at' => $now,
            ]);
            $uid[$email] = (int) $db->insertID();
        }

        // ---------------------------------------------------------- event categories
        $cats = [
            ['Seminar & Workshop', 'seminar-workshop', 'easel2', 'Seminar, workshop, dan kelas praktik'],
            ['Konser & Pertunjukan', 'konser-pertunjukan', 'music-note-beamed', 'Musik, teater, dan seni pertunjukan'],
            ['Pendidikan', 'pendidikan', 'mortarboard', 'Kelas, bootcamp, dan kegiatan edukasi'],
            ['Festival & Pameran', 'festival-pameran', 'balloon', 'Festival, bazar, dan pameran'],
            ['Komunitas', 'komunitas', 'people', 'Meetup dan kegiatan komunitas'],
        ];
        $catId = [];
        foreach ($cats as [$n, $slug, $icon, $d]) {
            $db->table('event_categories')->insert(['category_name' => $n, 'slug' => $slug, 'icon' => $icon, 'description' => $d, 'created_at' => $now, 'updated_at' => $now]);
            $catId[$slug] = (int) $db->insertID();
        }

        // ---------------------------------------------------------- events + tickets
        $org1 = $uid['organizer@tixly.test'];
        $org2 = $uid['organizer2@tixly.test'];
        $past = date('Y-m-d H:i:s', strtotime('-20 days'));
        $events = [
            'musicfest' => [$org1, 'konser-pertunjukan', 'concert', 'Senandung Senja Music Fest 2026', '2026-12-19', '15:00', '23:00', 'Amfiteater Taman Kota', 'Surabaya', 'Jl. Taman Kota No. 1, Genteng', 1,
                "Festival musik yang dimulai sore hari dan berlanjut sampai malam. Ada 12 penampil dari skena indie Jawa Timur yang tampil bergantian di tiga panggung.\n\nSelama acara kamu bisa mampir ke area kuliner lokal yang buka sejak pintu dibuka. Datang sebelum matahari terbenam supaya kebagian tempat yang enak di depan panggung utama.\n\nPintu dibuka pukul 14.30 WIB. Satu tiket berlaku untuk satu orang dan satu kali masuk.",
                [['Early Bird', 75000, 100, 4, '-30 days', '2026-11-30 23:59:00', 'Harga spesial pembelian awal'], ['Regular', 100000, 300, 5, '-25 days', '2026-12-18 23:59:00', 'Akses area festival'], ['VIP', 250000, 50, 4, '-25 days', '2026-12-18 23:59:00', 'Area depan panggung, merchandise, dan welcome drink']]],
            'uiux' => [$org1, 'seminar-workshop', 'workshop', 'Workshop UI/UX: Merancang dengan Empati', '2026-12-12', '09:00', '15:00', 'Gedung Inovasi Lt. 3', 'Surabaya', 'Jl. Raya Kampus No. 21, Sukolilo', 0,
                "Workshop seharian untuk belajar riset pengguna sampai membuat prototipe sederhana.\n\nPeserta dibagi ke kelompok kecil, mengerjakan satu kasus nyata, lalu mempresentasikan rancangannya di akhir sesi. Materinya ramah untuk mahasiswa maupun desainer yang baru mulai.\n\nModul, makan siang, dan e-sertifikat sudah termasuk dalam harga tiket.",
                [['Mahasiswa', 50000, 40, 2, '-20 days', '2026-12-11 23:59:00', 'Wajib menunjukkan KTM saat registrasi ulang'], ['Umum', 85000, 30, 3, '-20 days', '2026-12-11 23:59:00', null]]],
            'cyber' => [$org1, 'seminar-workshop', 'seminar', 'Seminar Nasional Keamanan Siber 2027', '2027-01-16', '08:00', '16:00', 'Balai Konvensi Nusantara', 'Jakarta', 'Jl. Gatot Subroto Kav. 10, Jakarta Selatan', 1,
                "Seminar nasional yang membahas ancaman siber terbaru dan cara melindungi data pribadi pengguna aplikasi web.\n\nPembicaranya berasal dari industri dan kampus. Sesi panel ditutup dengan pembahasan studi kasus kebocoran data yang pernah terjadi di Indonesia.",
                [['Regular', 150000, 200, 5, '-15 days', '2027-01-15 23:59:00', 'Seminar kit & e-sertifikat'], ['Premium', 275000, 80, 3, '-15 days', '2027-01-15 23:59:00', 'Termasuk makan siang & sesi networking']]],
            'kopi' => [$org2, 'festival-pameran', 'coffee', 'Festival Kopi Nusantara', '2027-01-09', '10:00', '21:00', 'Alun-Alun Kota', 'Malang', 'Jl. Merdeka Selatan, Klojen', 0,
                "Lebih dari 40 roaster dan petani kopi dari berbagai daerah berkumpul di Alun-Alun Malang.\n\nPengunjung bisa mencicipi kopi spesialti di tiap stan. Ada juga kelas seduh manual yang dibuka beberapa kali sehari, dan para petani ikut hadir untuk bercerita soal kebunnya.",
                [['Day Pass', 35000, 500, 6, '-10 days', '2027-01-08 23:59:00', 'Akses festival & 3 kupon cicip'], ['Cupping Class', 120000, 40, 2, '+8 days', '2027-01-08 23:59:00', 'Kelas cupping bersama Q-grader']]],
            'ilustrasi' => [$org2, 'festival-pameran', 'exhibition', 'Pameran Ilustrasi Lokal: Garis & Warna', '2026-12-27', '10:00', '20:00', 'Galeri Ruang Seni', 'Yogyakarta', 'Jl. Prawirotaman No. 8', 0,
                "Pameran karya 30 ilustrator lokal yang mengangkat tema kota dan ingatan.\n\nSetiap pukul 16.00 kurator mengajak pengunjung berkeliling sambil menceritakan proses di balik karya. Di ruang sebelah ada lokakarya membuat zine dan pasar kecil yang menjual cetakan karya.",
                [['Tiket Masuk', 25000, 400, 6, '-12 days', '2026-12-27 18:00:00', null]]],
            'fun5k' => [$org2, 'komunitas', 'run', 'Lari Pagi Komunitas 5K', '2026-12-14', '05:30', '09:00', 'Kawasan Car Free Day', 'Surabaya', 'Jl. Raya Darmo, Surabaya', 0,
                "Lari santai sejauh 5 km bersama komunitas lari se-Surabaya. Pelari pemula juga boleh ikut.\n\nAcara dibuka dengan pemanasan bersama. Di sepanjang rute ada pos minum, dan setelah finis akan diundi doorprize untuk peserta.",
                [['Fun Run', 0, 200, 2, '-14 days', '2026-12-13 20:00:00', 'Gratis, tanpa jersey'], ['Fun Run + Jersey', 85000, 150, 4, '-14 days', '2026-12-10 23:59:00', 'Jersey dry-fit & medali']]],
            'datasci' => [$org1, 'pendidikan', 'class', 'Kelas Data Science untuk Pemula', '2027-01-23', '09:00', '16:00', 'Ruang Belajar Digital', 'Bandung', 'Jl. Dago No. 112, Coblong', 0,
                "Kelas intensif satu hari untuk yang baru mau belajar data. Materinya dimulai dari dasar Python, lalu lanjut ke pengolahan data memakai pandas sampai membuat grafik.\n\nPeserta membawa laptop sendiri. Materi dan dataset dikirim beberapa hari sebelum kelas.",
                [['Early Access', 99000, 30, 2, '-7 days', '2026-12-31 23:59:00', 'Kuota terbatas'], ['Regular', 149000, 50, 3, '-7 days', '2027-01-22 23:59:00', null]]],
            'teater' => [$org1, 'konser-pertunjukan', 'theater', 'Teater Malam: Kisah Kota Lama', '2027-02-06', '19:00', '21:30', 'Gedung Pertunjukan Kota Lama', 'Semarang', 'Jl. Letjen Suprapto No. 5', 0,
                "Pertunjukan teater musikal tentang kehidupan di pelabuhan Semarang zaman dulu.\n\nDurasinya 150 menit dengan satu kali jeda. Pertunjukan ini tidak disarankan untuk anak di bawah 10 tahun.",
                [['Tribun', 60000, 250, 6, '-5 days', '2027-02-05 23:59:00', null], ['VIP', 150000, 40, 4, '-5 days', '2027-02-05 23:59:00', 'Kursi baris depan & buku program']]],
            'cimeetup' => [$org2, 'komunitas', 'meetup', 'Meetup Developer CodeIgniter Indonesia', '2026-12-10', '18:30', '21:00', 'Coworking Space Arunika', 'Surabaya', 'Jl. Kertajaya No. 45, Gubeng', 0,
                "Meetup santai untuk developer PHP yang memakai CodeIgniter 4. Beberapa anggota akan berbagi pengalaman lewat lightning talk, lalu acara dilanjutkan dengan ngobrol bebas.",
                [['Peserta', 0, 120, 1, '-18 days', '2026-12-10 12:00:00', 'Gratis, wajib registrasi']]],
            'talkshow' => [$org1, 'seminar-workshop', 'talkshow', 'Talkshow Karier Digital 2026', '2026-12-30', '13:00', '16:00', 'Aula Serbaguna', 'Surabaya', 'Jl. Pemuda No. 17, Genteng', 0,
                "Talkshow bersama praktisi industri digital yang membahas cara menyusun portofolio dan mencari pekerjaan pertama.",
                [['Umum', 30000, 120, 3, '-35 days', '2026-12-29 23:59:00', null]]],
        ];

        $eid = [];
        $tid = [];
        foreach ($events as $key => [$org, $cat, $motif, $name, $date, $start, $end, $venue, $city, $addr, $featured, $desc, $tickets]) {
            $poster = $key . '-' . substr(md5($name), 0, 6) . '.svg';
            file_put_contents(FCPATH . 'uploads/posters/' . $poster, PosterArt::make($motif, crc32($name)));
            $db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $catId[$cat], 'event_name' => $name, 'slug' => url_title($name, '-', true),
                'description' => $desc, 'poster' => $poster, 'event_date' => $date, 'start_time' => $start, 'end_time' => $end,
                'venue' => $venue, 'city' => $city, 'address' => $addr, 'status' => 'published', 'is_featured' => $featured,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . mt_rand(5, 30) . ' days')), 'updated_at' => $now,
            ]);
            $eid[$key] = (int) $db->insertID();
            foreach ($tickets as [$tn, $price, $quota, $max, $s, $e, $d]) {
                $db->table('ticket_categories')->insert([
                    'event_id' => $eid[$key], 'ticket_name' => $tn, 'description' => $d, 'price' => $price, 'quota' => $quota,
                    'max_per_order' => $max, 'sale_start' => date('Y-m-d H:i:s', strtotime($s)), 'sale_end' => $e, 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $tid[$key][$tn] = (int) $db->insertID();
            }
        }

        // Event pending persetujuan & draft
        foreach ([
            [$org2, 'pendidikan', 'photo', 'Kelas Fotografi Ponsel', '2027-01-30', 'pending'],
            [$org1, 'konser-pertunjukan', 'acoustic', 'Konser Akustik Akhir Tahun', '2026-12-31', 'draft'],
        ] as [$org, $cat, $motif, $name, $date, $status]) {
            $poster = url_title($name, '-', true) . '.svg';
            file_put_contents(FCPATH . 'uploads/posters/' . $poster, PosterArt::make($motif, crc32($name)));
            $db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $catId[$cat], 'event_name' => $name, 'slug' => url_title($name, '-', true),
                'description' => 'Penyelenggara masih menyiapkan acara ini. Detailnya akan diperbarui setelah jadwal pengisi acara pasti.', 'poster' => $poster,
                'event_date' => $date, 'start_time' => '10:00', 'end_time' => '14:00', 'venue' => 'Studio Kreatif', 'city' => 'Surabaya',
                'address' => 'Jl. Dharmahusada No. 30', 'status' => $status, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $db->table('ticket_categories')->insert([
                'event_id' => $db->insertID(), 'ticket_name' => 'Regular', 'price' => 75000, 'quota' => 50, 'max_per_order' => 3,
                'sale_start' => $now, 'sale_end' => date('Y-m-d 23:59:59', strtotime($date . ' -1 day')), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Petugas
        foreach (['musicfest', 'uiux', 'talkshow', 'fun5k', 'cimeetup', 'kopi', 'ilustrasi'] as $k) {
            $db->table('event_officers')->insert(['event_id' => $eid[$k], 'officer_id' => $uid['officer@tixly.test'], 'assigned_at' => $now]);
        }
        foreach (['kopi', 'ilustrasi', 'fun5k'] as $k) {
            $db->table('event_officers')->insert(['event_id' => $eid[$k], 'officer_id' => $uid['officer2@tixly.test'], 'assigned_at' => $now]);
        }

        // ---------------------------------------------------------- transaksi
        mt_srand(2026);
        $bs       = new BookingService();
        $ps       = new PaymentService();
        $customers = ['siti@tixly.test', 'andi@tixly.test', 'laras@tixly.test', 'fajar@tixly.test', 'maya@tixly.test', 'dimas@tixly.test', 'intan@tixly.test', 'customer@tixly.test'];
        $names    = ['Rina', 'Yoga', 'Ayu', 'Bagas', 'Tari', 'Hendra', 'Putri', 'Reza', 'Wulan', 'Galih'];
        $methods  = [['virtual_account', 'bca'], ['qris', 'qris'], ['ewallet', 'gopay'], ['virtual_account', 'bni'], ['bank_transfer', 'mandiri'], ['ewallet', 'ovo'], ['qris', 'qris']];

        $book = function (string $email, string $ev, array $q, string $outcome, int $daysAgo) use ($bs, $ps, $uid, $eid, $tid, $users, $names, $methods, $db) {
            $u   = array_values(array_filter($users, static fn ($x) => $x[1] === $email))[0];
            $evt = (new EventModel())->find($eid[$ev]);
            $qty = [];
            $att = [];
            foreach ($q as $tn => $n) {
                $qty[$tid[$ev][$tn]] = $n;
                for ($i = 0; $i < $n; $i++) {
                    $att[$tid[$ev][$tn]][$i] = ['name' => $i === 0 ? $u[0] : $names[mt_rand(0, 9)] . ' ' . explode(' ', $u[0])[1], 'email' => ''];
                }
            }
            $b = $bs->create($uid[$email], $evt, $qty, ['name' => $u[0], 'email' => $email, 'phone' => $u[3]], $att);
            if ($b['status'] === 'paid') { // tiket gratis
                $outcome = 'free';
            } elseif ($outcome !== 'pending' && $outcome !== 'expired' && $outcome !== 'cancelled') {
                [$m, $c] = $methods[mt_rand(0, count($methods) - 1)];
                if ($outcome === 'retry') {
                    $p1  = $ps->create($b, 'ewallet', 'dana');
                    $raw = json_encode(PaymentService::buildNotification($p1, $b, 'failed'));
                    $ps->handleNotification($raw, PaymentService::signature($raw));
                }
                $p   = $ps->create($b, $m, $c);
                $raw = json_encode(PaymentService::buildNotification($p, $b, 'paid'));
                $ps->handleNotification($raw, PaymentService::signature($raw));
            } elseif ($outcome === 'expired') {
                $ps->create($b, 'virtual_account', 'bri');
                $db->table('bookings')->where('id', $b['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
                $bs->expireOverdue();
            } elseif ($outcome === 'cancelled') {
                $bs->cancel((int) $b['id'], $uid[$email]);
            }

            if ($outcome !== 'pending' && $daysAgo > 0) {
                $t  = strtotime("-{$daysAgo} days") - mt_rand(0, 36000);
                $c  = date('Y-m-d H:i:s', $t);
                $pd = date('Y-m-d H:i:s', $t + mt_rand(120, 700));
                $db->table('bookings')->where('id', $b['id'])->update(['booking_date' => $c, 'created_at' => $c, 'updated_at' => $pd, 'expired_at' => date('Y-m-d H:i:s', $t + 900)] + (in_array($outcome, ['paid', 'retry', 'free'], true) ? ['paid_at' => $pd] : []));
                $db->query('UPDATE payments SET created_at = ?, updated_at = ?, expired_at = ?, paid_at = IF(paid_at IS NULL, NULL, ?) WHERE booking_id = ?', [$c, $pd, date('Y-m-d H:i:s', $t + 900), $pd, $b['id']]);
                $db->query('UPDATE e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id SET t.issued_at = ? WHERE bi.booking_id = ?', [$pd, $b['id']]);
                $db->query('UPDATE payment_logs l JOIN payments p ON p.id = l.payment_id SET l.processed_at = ? WHERE p.booking_id = ?', [$pd, $b['id']]);
            }

            return $b;
        };

        // Budi (akun demo customer) — sesuai contoh infografik: VIP x2 = Rp505.000
        $book('customer@tixly.test', 'musicfest', ['VIP' => 2], 'paid', 3);
        $book('customer@tixly.test', 'uiux', ['Umum' => 1], 'retry', 6);
        $book('customer@tixly.test', 'talkshow', ['Umum' => 1], 'paid', 12);
        $book('customer@tixly.test', 'ilustrasi', ['Tiket Masuk' => 2], 'expired', 4);

        $plan = [
            ['musicfest', ['Regular' => 2], 18], ['musicfest', ['VIP' => 1], 9], ['musicfest', ['Regular' => 4], 2], ['musicfest', ['Regular' => 1], 1],
            ['musicfest', ['VIP' => 2], 5], ['musicfest', ['Regular' => 3], 7], ['musicfest', ['Regular' => 2], 0],
            ['uiux', ['Mahasiswa' => 2], 10], ['uiux', ['Mahasiswa' => 1], 4], ['uiux', ['Umum' => 2], 3], ['uiux', ['Mahasiswa' => 2], 1],
            ['cyber', ['Regular' => 3], 8], ['cyber', ['Premium' => 1], 6], ['cyber', ['Regular' => 2], 2],
            ['kopi', ['Day Pass' => 4], 5], ['kopi', ['Day Pass' => 2], 3], ['kopi', ['Day Pass' => 3], 1],
            ['ilustrasi', ['Tiket Masuk' => 2], 7], ['ilustrasi', ['Tiket Masuk' => 1], 2],
            ['fun5k', ['Fun Run + Jersey' => 2], 9], ['fun5k', ['Fun Run' => 2], 6], ['fun5k', ['Fun Run + Jersey' => 1], 4],
            ['datasci', ['Early Access' => 2], 5], ['datasci', ['Regular' => 1], 2],
            ['teater', ['Tribun' => 4], 3], ['teater', ['VIP' => 2], 1],
            ['cimeetup', ['Peserta' => 1], 8], ['cimeetup', ['Peserta' => 1], 5],
            ['talkshow', ['Umum' => 3], 13], ['talkshow', ['Umum' => 2], 11], ['talkshow', ['Umum' => 1], 10], ['talkshow', ['Umum' => 2], 9],
        ];
        foreach ($plan as $i => [$ev, $q, $days]) {
            $book($customers[$i % 7], $ev, $q, 'paid', $days);
        }
        $book('andi@tixly.test', 'musicfest', ['VIP' => 1], 'cancelled', 2);
        $book('maya@tixly.test', 'cyber', ['Premium' => 2], 'expired', 1);
        $book('dimas@tixly.test', 'teater', ['VIP' => 1], 'pending', 0);
        $book('customer@tixly.test', 'cyber', ['Regular' => 2], 'pending', 0);

        // Acara "Talkshow" sudah berlangsung: geser tanggal ke masa lalu lalu check-in sebagian peserta
        $db->table('events')->where('id', $eid['talkshow'])->update(['event_date' => date('Y-m-d', strtotime('-8 days'))]);
        $db->table('ticket_categories')->where('event_id', $eid['talkshow'])->update(['sale_end' => date('Y-m-d 23:59:59', strtotime('-9 days'))]);
        $officer = ['id' => $uid['officer@tixly.test'], 'role' => 'officer', 'name' => 'Rizky Pratama'];
        $tickets = $db->query('SELECT t.qr_token FROM e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = ? ORDER BY t.id', [$eid['talkshow']])->getResultArray();
        $ts = new TicketService();
        foreach ($tickets as $i => $t) {
            if ($i % 4 !== 3) {
                $ts->checkIn($t['qr_token'], $eid['talkshow'], $officer);
            }
        }
        if ($tickets) {
            $ts->checkIn($tickets[0]['qr_token'], $eid['talkshow'], $officer); // percobaan ulang -> ditolak
        }
        $base = strtotime(date('Y-m-d', strtotime('-8 days')) . ' 12:40:00');
        $rows = $db->table('check_ins')->where('event_id', $eid['talkshow'])->orderBy('id')->get()->getResultArray();
        foreach ($rows as $i => $r) {
            $tm = date('Y-m-d H:i:s', $base + $i * 97);
            $db->table('check_ins')->where('id', $r['id'])->update(['checkin_time' => $tm]);
            if ($r['status'] === 'success') {
                $db->table('e_tickets')->where('id', $r['e_ticket_id'])->update(['used_at' => $tm]);
            }
        }

        // Check-in Budi pada talkshow untuk contoh tiket "Terpakai" sudah tercakup di atas.
        log_activity('seed', 'Data contoh tix.ly dibuat', $uid['admin@tixly.test']);
    }
}
