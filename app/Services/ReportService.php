<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * FR-061 s.d. FR-068: laporan (PDF / Excel) dan statistik dashboard.
 * Semua query menerima scope organizer agar organizer hanya melihat acaranya sendiri.
 */
class ReportService
{
    public const TYPES = [
        'events'       => 'Daftar Acara',
        'sales'        => 'Penjualan Tiket',
        'payments'     => 'Transaksi Pembayaran',
        'revenue'      => 'Pendapatan per Acara',
        'categories'   => 'Penjualan per Kategori Tiket',
        'participants' => 'Daftar Peserta',
        'attendance'   => 'Kehadiran Peserta',
    ];

    private $db;

    public function __construct(private ?int $organizerId = null)
    {
        $this->db = db_connect();
    }

    private function scope(BaseBuilder $b, string $eventAlias = 'e'): BaseBuilder
    {
        if ($this->organizerId) {
            $b->where("{$eventAlias}.organizer_id", $this->organizerId);
        }

        return $b;
    }

    private function period(BaseBuilder $b, string $col, array $f): void
    {
        if (! empty($f['from'])) {
            $b->where("{$col} >=", $f['from'] . ' 00:00:00');
        }
        if (! empty($f['to'])) {
            $b->where("{$col} <=", $f['to'] . ' 23:59:59');
        }
    }

    public function build(string $type, array $f): array
    {
        $eventId = (int) ($f['event_id'] ?? 0);

        switch ($type) {
            case 'events':
                $b = $this->db->table('events e')->select('e.event_name, c.category_name, e.event_date, e.venue, e.city, e.status,
                        COALESCE(SUM(t.quota),0) quota, COALESCE(SUM(t.sold_qty),0) sold')
                    ->join('event_categories c', 'c.id = e.category_id')
                    ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL', 'left')
                    ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('e.event_date');
                if (! empty($f['from'])) $b->where('e.event_date >=', $f['from']);
                if (! empty($f['to'])) $b->where('e.event_date <=', $f['to']);
                $rows = $this->scope($b)->get()->getResultArray();
                foreach ($rows as &$r) { $r['event_date'] = tgl($r['event_date'], false); $r['status'] = ucfirst($r['status']); }

                return $this->pack($type, ['event_name' => 'Acara', 'category_name' => 'Kategori', 'event_date' => 'Tanggal', 'venue' => 'Venue', 'city' => 'Kota', 'status' => 'Status', 'quota' => 'Kuota', 'sold' => 'Terjual'], $rows,
                    ['Total acara' => count($rows), 'Total tiket terjual' => array_sum(array_column($rows, 'sold'))]);

            case 'sales':
                $b = $this->db->table('booking_items bi')->select('b.booking_code, b.paid_at, e.event_name, bi.ticket_name, bi.quantity, bi.unit_price, bi.subtotal, b.customer_name')
                    ->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'paid')->orderBy('b.paid_at', 'DESC');
                $this->period($b, 'b.paid_at', $f);
                if ($eventId) $b->where('e.id', $eventId);
                $rows = $this->scope($b)->get()->getResultArray();
                $sumQ = array_sum(array_column($rows, 'quantity')); $sumS = array_sum(array_column($rows, 'subtotal'));
                foreach ($rows as &$r) { $r['paid_at'] = tgl($r['paid_at'], false, true); $r['unit_price'] = rupiah($r['unit_price']); $r['subtotal'] = rupiah($r['subtotal']); }

                return $this->pack($type, ['booking_code' => 'Booking', 'paid_at' => 'Waktu Bayar', 'event_name' => 'Acara', 'ticket_name' => 'Tiket', 'quantity' => 'Qty', 'unit_price' => 'Harga', 'subtotal' => 'Subtotal', 'customer_name' => 'Pemesan'], $rows,
                    ['Tiket terjual' => $sumQ, 'Nilai penjualan tiket' => rupiah($sumS, false)]);

            case 'payments':
                $b = $this->db->table('payments p')->select('p.payment_reference, b.booking_code, e.event_name, p.payment_method, p.payment_channel, p.amount, p.payment_status, p.created_at, p.paid_at')
                    ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')->orderBy('p.created_at', 'DESC');
                $this->period($b, 'p.created_at', $f);
                if ($eventId) $b->where('e.id', $eventId);
                if (! empty($f['status'])) $b->where('p.payment_status', $f['status']);
                $rows = $this->scope($b)->get()->getResultArray();
                $paid = array_sum(array_map(static fn ($r) => $r['payment_status'] === 'paid' ? (float) $r['amount'] : 0, $rows));
                foreach ($rows as &$r) {
                    $r['payment_method'] = \App\Models\PaymentModel::METHODS[$r['payment_method']] . ($r['payment_channel'] ? ' · ' . strtoupper($r['payment_channel']) : '');
                    $r['amount'] = rupiah($r['amount'], false); $r['payment_status'] = ucfirst($r['payment_status']);
                    $r['created_at'] = tgl($r['created_at'], false, true); $r['paid_at'] = $r['paid_at'] ? tgl($r['paid_at'], false, true) : '-';
                    unset($r['payment_channel']);
                }

                return $this->pack($type, ['payment_reference' => 'Referensi', 'booking_code' => 'Booking', 'event_name' => 'Acara', 'payment_method' => 'Metode', 'amount' => 'Nominal', 'payment_status' => 'Status', 'created_at' => 'Dibuat', 'paid_at' => 'Dibayar'], $rows,
                    ['Jumlah transaksi' => count($rows), 'Total diterima (Paid)' => rupiah($paid, false)]);

            case 'revenue':
                $b = $this->db->table('events e')->select('e.event_name, e.event_date,
                        COUNT(DISTINCT b.id) bookings, COALESCE(SUM(b.subtotal),0) ticket_revenue, COALESCE(SUM(b.admin_fee),0) fee, COALESCE(SUM(b.total_amount),0) total')
                    ->join('bookings b', "b.event_id = e.id AND b.status = 'paid'", 'left')
                    ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('total', 'DESC');
                if (! empty($f['from'])) $b->where("(b.paid_at IS NULL OR b.paid_at >= '" . $this->db->escapeString($f['from']) . " 00:00:00')", null, false);
                if (! empty($f['to'])) $b->where("(b.paid_at IS NULL OR b.paid_at <= '" . $this->db->escapeString($f['to']) . " 23:59:59')", null, false);
                if ($eventId) $b->where('e.id', $eventId);
                $rows = $this->scope($b)->get()->getResultArray();
                $tot = array_sum(array_column($rows, 'total'));
                foreach ($rows as &$r) { $r['event_date'] = tgl($r['event_date'], false); foreach (['ticket_revenue', 'fee', 'total'] as $k) $r[$k] = rupiah($r[$k], false); }

                return $this->pack($type, ['event_name' => 'Acara', 'event_date' => 'Tanggal', 'bookings' => 'Booking Lunas', 'ticket_revenue' => 'Penjualan Tiket', 'fee' => 'Biaya Admin', 'total' => 'Total Pendapatan'], $rows,
                    ['Total pendapatan' => rupiah($tot, false)]);

            case 'categories':
                $b = $this->db->table('ticket_categories t')->select('e.event_name, t.ticket_name, t.price, t.quota, t.sold_qty, t.reserved_qty, (t.quota - t.sold_qty - t.reserved_qty) available, (t.price * t.sold_qty) revenue')
                    ->join('events e', 'e.id = t.event_id')->where('t.deleted_at', null)->where('e.deleted_at', null)->orderBy('e.event_name')->orderBy('t.price');
                if ($eventId) $b->where('e.id', $eventId);
                $rows = $this->scope($b)->get()->getResultArray();
                $rev  = array_sum(array_column($rows, 'revenue'));
                foreach ($rows as &$r) { $r['price'] = rupiah($r['price']); $r['revenue'] = rupiah($r['revenue'], false); }

                return $this->pack($type, ['event_name' => 'Acara', 'ticket_name' => 'Kategori Tiket', 'price' => 'Harga', 'quota' => 'Kuota', 'sold_qty' => 'Terjual', 'reserved_qty' => 'Direservasi', 'available' => 'Tersedia', 'revenue' => 'Pendapatan'], $rows,
                    ['Total terjual' => array_sum(array_column($rows, 'sold_qty')), 'Pendapatan tiket' => rupiah($rev, false)]);

            case 'participants':
            case 'attendance':
                $b = $this->db->table('e_tickets t')->select("t.ticket_code, t.attendee_name, t.attendee_email, bi.ticket_name, b.booking_code, e.event_name, t.status, t.used_at")
                    ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
                    ->orderBy('e.event_name')->orderBy('t.attendee_name');
                if ($eventId) $b->where('e.id', $eventId);
                if ($type === 'participants') $this->period($b, 't.issued_at', $f);
                $rows = $this->scope($b)->get()->getResultArray();
                $present = count(array_filter($rows, static fn ($r) => $r['status'] === 'used'));
                $valid   = count(array_filter($rows, static fn ($r) => $r['status'] !== 'cancelled'));
                foreach ($rows as &$r) {
                    $r['status']  = ['valid' => 'Belum hadir', 'used' => 'Hadir', 'cancelled' => 'Dibatalkan'][$r['status']];
                    $r['used_at'] = $r['used_at'] ? tgl($r['used_at'], false, true) : '-';
                }
                if ($type === 'participants') {
                    return $this->pack($type, ['ticket_code' => 'Kode Tiket', 'attendee_name' => 'Nama Peserta', 'attendee_email' => 'Email', 'ticket_name' => 'Kategori', 'booking_code' => 'Booking', 'event_name' => 'Acara'], $rows,
                        ['Total peserta' => $valid]);
                }

                return $this->pack($type, ['ticket_code' => 'Kode Tiket', 'attendee_name' => 'Nama Peserta', 'ticket_name' => 'Kategori', 'event_name' => 'Acara', 'status' => 'Kehadiran', 'used_at' => 'Waktu Check-in'], $rows,
                    ['Peserta' => $valid, 'Hadir' => $present, 'Tingkat kehadiran' => $valid ? round($present / $valid * 100, 1) . '%' : '0%']);
        }

        throw new \InvalidArgumentException('Jenis laporan tidak dikenal');
    }

    private function pack(string $type, array $columns, array $rows, array $summary): array
    {
        $clean = [];
        foreach ($rows as $r) {
            $line = [];
            foreach (array_keys($columns) as $k) {
                $line[$k] = $r[$k] ?? '';
            }
            $clean[] = $line;
        }

        return ['type' => $type, 'title' => self::TYPES[$type], 'columns' => $columns, 'rows' => $clean, 'summary' => $summary];
    }

    public function pdf(array $report, array $filters, string $scopeLabel): string
    {
        $opt = new Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($opt);
        $dompdf->loadHtml(view('reports/pdf', ['report' => $report, 'filters' => $filters, 'scopeLabel' => $scopeLabel]));
        $dompdf->setPaper('A4', count($report['columns']) > 6 ? 'landscape' : 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function excel(array $report, array $filters, string $scopeLabel): string
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle(substr($report['title'], 0, 31));
        $sh->setCellValue('A1', 'Laporan ' . $report['title'] . ' tix.ly');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $period = ($filters['from'] ?? '') || ($filters['to'] ?? '') ? (($filters['from'] ?: '…') . ' s.d. ' . ($filters['to'] ?: '…')) : 'Semua periode';
        $sh->setCellValue('A2', "Periode: {$period} · Cakupan: {$scopeLabel} · Dicetak: " . date('d/m/Y H:i'));

        $col = 1;
        foreach ($report['columns'] as $label) {
            $sh->setCellValue([$col++, 4], $label);
        }
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($report['columns']));
        $sh->getStyle("A4:{$lastCol}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle("A4:{$lastCol}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('8C2F4F');

        $row = 5;
        foreach ($report['rows'] as $r) {
            $col = 1;
            foreach ($r as $v) {
                $sh->setCellValue([$col++, $row], $v);
            }
            $row++;
        }
        $row++;
        foreach ($report['summary'] as $k => $v) {
            $sh->setCellValue([1, $row], $k);
            $sh->setCellValue([2, $row], $v);
            $sh->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
        }
        foreach (range(1, count($report['columns'])) as $i) {
            $sh->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'rpt');
        (new Xlsx($ss))->save($tmp);
        $bin = file_get_contents($tmp);
        unlink($tmp);

        return $bin;
    }

    /** FR-068: data dashboard statistik. */
    public function dashboard(): array
    {
        $ev = $this->scope($this->db->table('events e')->where('e.deleted_at', null));
        $totalEvents = $ev->countAllResults();

        $paid = $this->scope($this->db->table('bookings b')->select('COUNT(*) n, COALESCE(SUM(b.total_amount),0) revenue')->join('events e', 'e.id = b.event_id')->where('b.status', 'paid'))->get()->getRowArray();
        $sold = $this->scope($this->db->table('ticket_categories t')->select('COALESCE(SUM(t.sold_qty),0) sold, COALESCE(SUM(t.quota),0) quota, COALESCE(SUM(t.reserved_qty),0) reserved')->join('events e', 'e.id = t.event_id')->where('t.deleted_at', null)->where('e.deleted_at', null))->get()->getRowArray();
        $pending = $this->scope($this->db->table('bookings b')->join('events e', 'e.id = b.event_id')->where('b.status', 'pending'))->countAllResults();
        $chk = $this->scope($this->db->table('e_tickets t')->select("SUM(t.status='used') present, SUM(t.status<>'cancelled') total")
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id'))->get()->getRowArray();

        // Grafik penjualan 14 hari terakhir
        $from  = date('Y-m-d', strtotime('-13 days'));
        $daily = $this->scope($this->db->table('bookings b')->select('DATE(b.paid_at) d, COUNT(*) n, SUM(b.total_amount) revenue')
            ->join('events e', 'e.id = b.event_id')->where('b.status', 'paid')->where('b.paid_at >=', $from . ' 00:00:00')->groupBy('DATE(b.paid_at)'))->get()->getResultArray();
        $map = array_column($daily, null, 'd');
        $chart = ['labels' => [], 'revenue' => [], 'count' => []];
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $chart['labels'][]  = date('j/n', strtotime($d));
            $chart['revenue'][] = (float) ($map[$d]['revenue'] ?? 0);
            $chart['count'][]   = (int) ($map[$d]['n'] ?? 0);
        }

        $recent = $this->scope($this->db->table('bookings b')->select('b.booking_code, b.customer_name, b.total_amount, b.status, b.created_at, e.event_name')
            ->join('events e', 'e.id = b.event_id')->orderBy('b.created_at', 'DESC')->limit(6))->get()->getResultArray();
        $popular = $this->scope($this->db->table('events e')->select('e.id, e.event_name, e.slug, e.event_date, e.poster, COALESCE(SUM(t.sold_qty),0) sold, COALESCE(SUM(t.quota),0) quota')
            ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL', 'left')->where('e.deleted_at', null)
            ->groupBy('e.id')->orderBy('sold', 'DESC')->limit(5))->get()->getResultArray();
        $byMethod = $this->scope($this->db->table('payments p')->select('p.payment_method, COUNT(*) n')->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
            ->where('p.payment_status', 'paid')->groupBy('p.payment_method'))->get()->getResultArray();

        return [
            'total_events' => $totalEvents,
            'paid_count'   => (int) $paid['n'],
            'revenue'      => (float) $paid['revenue'],
            'sold'         => (int) $sold['sold'],
            'quota'        => (int) $sold['quota'],
            'available'    => max(0, (int) $sold['quota'] - (int) $sold['sold'] - (int) $sold['reserved']),
            'pending'      => $pending,
            'present'      => (int) ($chk['present'] ?? 0),
            'participants' => (int) ($chk['total'] ?? 0),
            'chart'        => $chart,
            'recent'       => $recent,
            'popular'      => $popular,
            'by_method'    => $byMethod,
        ];
    }
}
