<?php

namespace App\Controllers\Manage;

use App\Models\ETicketModel;
use App\Models\PaymentLogModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use DomainException;

/** Pengelolaan transaksi pemesanan (PRD 9.3 Bookings). */
class BookingController extends ManageBaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $f = ['status' => (string) $this->request->getGet('status'), 'event' => (int) $this->request->getGet('event'), 'q' => trim((string) $this->request->getGet('q'))];
        $m = $this->bookings()->orderBy('bookings.created_at', 'DESC');
        if ($f['status'] !== '') {
            $m->where('bookings.status', $f['status']);
        }
        if ($f['event']) {
            $m->where('bookings.event_id', $f['event']);
        }
        if ($f['q'] !== '') {
            $m->groupStart()->like('bookings.booking_code', $f['q'])->orLike('bookings.customer_name', $f['q'])->orLike('bookings.customer_email', $f['q'])->groupEnd();
        }

        return $this->render('bookings/index', ['title' => 'Pemesanan', 'bookings' => $m->findAll(500), 'f' => $f, 'events' => $this->eventOptions()]);
    }

    public function show(string $code)
    {
        $b       = $this->ownedBooking($code);
        $service = new BookingService();
        $pays    = $service->payments((int) $b['id']);
        $logs    = $pays ? (new PaymentLogModel())->whereIn('payment_id', array_column($pays, 'id'))->orderBy('id', 'DESC')->findAll() : [];

        return $this->render('bookings/show', [
            'title'    => 'Pesanan ' . $code,
            'b'        => $b,
            'items'    => $service->items((int) $b['id']),
            'payments' => $pays,
            'logs'     => $logs,
            'tickets'  => (new ETicketModel())->detailed()->where('booking_items.booking_id', $b['id'])->findAll(),
        ]);
    }

    /** Konfirmasi pembayaran manual (verifikasi pembayaran oleh Admin/Organizer). */
    public function confirm(string $code)
    {
        $b = $this->ownedBooking($code);

        try {
            (new PaymentService())->confirmManual($b, (int) $this->user['id']);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Pembayaran dikonfirmasi manual. E-ticket diterbitkan.');
    }

    public function cancel(string $code)
    {
        $b = $this->ownedBooking($code);
        if (! (new BookingService())->cancel((int) $b['id'], (int) $this->user['id'])) {
            return redirect()->back()->with('error', 'Hanya pesanan berstatus menunggu yang dapat dibatalkan.');
        }

        return redirect()->back()->with('success', 'Pesanan dibatalkan dan stok dilepas.');
    }

    public function refund(string $code)
    {
        if (! $this->isAdmin) {
            return redirect()->back()->with('error', 'Refund hanya dapat diproses Super Admin.');
        }
        $b = $this->ownedBooking($code);

        try {
            (new PaymentService())->refund($b, (int) $this->user['id']);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Refund dicatat. Tiket yang belum dipakai dibatalkan.');
    }
}
