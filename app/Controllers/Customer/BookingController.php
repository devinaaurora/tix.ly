<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use Dompdf\Dompdf;
use DomainException;

/**
 * FR-027 s.d. FR-035, FR-036, FR-044
 */
class BookingController extends BaseController
{
    /** Halaman checkout: ringkasan tiket terpilih + data pemesan/peserta. */
    public function checkout(string $slug)
    {
        $event = (new EventModel())->detailed()->where('events.slug', $slug)->where('events.status', 'published')->first();
        if (! $event) {
            $this->notFound('Acara tidak ditemukan');
        }
        $q     = array_filter(array_map('intval', (array) $this->request->getGet('q')), static fn ($v) => $v > 0);
        $lines = [];
        if ($q !== []) {
            $tickets = (new TicketCategoryModel())->where('event_id', $event['id'])->whereIn('id', array_keys($q))->findAll();
            foreach ($tickets as $t) {
                $state = TicketCategoryModel::saleState($t);
                $qty   = min($q[$t['id']], (int) $t['max_per_order'], TicketCategoryModel::available($t));
                if ($state === 'open' && $qty > 0) {
                    $lines[] = ['ticket' => $t, 'qty' => $qty, 'price' => (float) $t['price']];
                }
            }
        }
        if ($lines === []) {
            return redirect()->to(site_url('events/' . $slug))->with('error', 'Pilih jumlah tiket terlebih dahulu.');
        }

        return view('customer/checkout', [
            'title'   => 'Checkout',
            'event'   => $event,
            'lines'   => $lines,
            'summary' => BookingService::calculate($lines),
            'step'    => 3,
        ]);
    }

    public function store()
    {
        $rules = [
            'event_id'       => 'required|is_natural_no_zero',
            'customer_name'  => 'required|min_length[3]|max_length[120]',
            'customer_email' => 'required|valid_email',
            'customer_phone' => 'required|regex_match[/^[0-9+]{9,16}$/]',
            'agree'          => 'required',
        ];
        if (! $this->validate($rules, ['agree' => ['required' => 'Setujui syarat & ketentuan terlebih dahulu.'], 'customer_phone' => ['regex_match' => 'Nomor HP hanya angka (9 sampai 16 digit).']])) {
            return $this->failValidation();
        }
        $event = (new EventModel())->find((int) $this->request->getPost('event_id'));
        if (! $event) {
            $this->notFound();
        }

        try {
            $booking = (new BookingService())->create(
                (int) auth_user('id'),
                $event,
                (array) $this->request->getPost('q'),
                [
                    'name'  => trim((string) $this->request->getPost('customer_name')),
                    'email' => trim((string) $this->request->getPost('customer_email')),
                    'phone' => trim((string) $this->request->getPost('customer_phone')),
                ],
                (array) $this->request->getPost('attendees')
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $booking['status'] === 'paid'
            ? 'Tiket gratis berhasil diterbitkan!'
            : 'Pesanan dibuat. Selesaikan pembayaran sebelum ' . date('H:i', strtotime($booking['expired_at'])) . ' WIB.';

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('success', $msg);
    }

    public function index()
    {
        (new BookingService())->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $m      = (new BookingModel())->detailed()->where('bookings.user_id', auth_user('id'))->orderBy('bookings.created_at', 'DESC');
        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $m->where('bookings.status', $status);
        }

        return view('customer/bookings', [
            'title'    => 'Riwayat Pemesanan',
            'bookings' => $m->paginate(8),
            'pager'    => $m->pager,
            'status'   => $status,
        ]);
    }

    public function show(string $code)
    {
        $service = new BookingService();
        $service->expireOverdue();
        $booking = $this->ownedBooking($code);

        return view('customer/booking_detail', [
            'title'    => 'Pesanan ' . $booking['booking_code'],
            'booking'  => $booking,
            'items'    => $service->items((int) $booking['id']),
            'payments' => $service->payments((int) $booking['id']),
            'tickets'  => (new ETicketModel())->detailed()->where('booking_items.booking_id', $booking['id'])->findAll(),
            'methods'  => PaymentService::CHANNELS,
            'step'     => $booking['status'] === 'paid' ? 6 : 4,
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->ownedBooking($code);
        if (! (new BookingService())->cancel((int) $booking['id'])) {
            return redirect()->back()->with('error', 'Pesanan tidak dapat dibatalkan.');
        }

        return redirect()->to(site_url('customer/bookings/' . $code))->with('success', 'Pesanan dibatalkan dan kuota tiket dikembalikan.');
    }

    /** FR-044: bukti transaksi (PDF). */
    public function receipt(string $code)
    {
        $booking = $this->ownedBooking($code);
        if (! in_array($booking['status'], ['paid', 'refunded'], true)) {
            return redirect()->back()->with('error', 'Bukti transaksi tersedia setelah pembayaran lunas.');
        }
        $service = new BookingService();
        $paid    = (new PaymentModel())->where('booking_id', $booking['id'])->whereIn('payment_status', ['paid', 'refunded'])->first();
        $dompdf  = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml(view('pdf/receipt', ['booking' => $booking, 'items' => $service->items((int) $booking['id']), 'payment' => $paid]));
        $dompdf->setPaper('A5', 'portrait');
        $dompdf->render();

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="Bukti-' . $booking['booking_code'] . '.pdf"')
            ->setBody($dompdf->output());
    }

    private function ownedBooking(string $code): array
    {
        $b = (new BookingModel())->detailed()->where('bookings.booking_code', $code)->first();
        if (! $b || ((int) $b['user_id'] !== (int) auth_user('id') && ! is_role('admin'))) {
            $this->notFound('Pesanan tidak ditemukan');
        }

        return $b;
    }
}
