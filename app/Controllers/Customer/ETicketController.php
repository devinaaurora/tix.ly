<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Services\QRCodeService;
use App\Services\TicketService;
use Dompdf\Dompdf;

/** FR-048 tampil e-ticket, FR-049 unduh PDF, FR-051 info acara pada e-ticket. */
class ETicketController extends BaseController
{
    public function index()
    {
        $tab = $this->request->getGet('tab') === 'past' ? 'past' : 'upcoming';
        $m   = (new ETicketModel())->detailed()->where('bookings.user_id', auth_user('id'))->whereIn('bookings.status', ['paid', 'refunded']);
        $tab === 'past'
            ? $m->groupStart()->where('events.event_date <', date('Y-m-d'))->orWhereIn('e_tickets.status', ['used', 'cancelled'])->groupEnd()->orderBy('events.event_date', 'DESC')
            : $m->where('events.event_date >=', date('Y-m-d'))->where('e_tickets.status', 'valid')->orderBy('events.event_date', 'ASC');
        $tickets = $m->findAll();

        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->svg(TicketService::qrPayload($t['qr_token']));
        }
        unset($t);

        return view('customer/tickets', ['title' => 'Tiket Saya', 'tickets' => $tickets, 'tab' => $tab]);
    }

    public function show(string $code)
    {
        $ticket = $this->owned()->where('e_tickets.ticket_code', $code)->first();
        if (! $ticket) {
            $this->notFound('Tiket tidak ditemukan');
        }
        $ticket['qr'] = (new QRCodeService())->svg(TicketService::qrPayload($ticket['qr_token']));

        return view('customer/ticket_detail', ['title' => $ticket['ticket_code'], 't' => $ticket, 'step' => 6]);
    }

    /** {code} = kode tiket (satu tiket) atau kode booking (semua tiket dalam pesanan). */
    public function pdf(string $code)
    {
        $m = $this->owned();
        str_starts_with($code, 'TXL-') ? $m->where('bookings.booking_code', $code) : $m->where('e_tickets.ticket_code', $code);
        $tickets = $m->orderBy('e_tickets.id')->findAll();
        if ($tickets === []) {
            $this->notFound('Tiket tidak ditemukan');
        }
        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->pngDataUri(TicketService::qrPayload($t['qr_token']), 6);
        }
        unset($t);

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'chroot' => FCPATH]);
        $dompdf->loadHtml(view('pdf/eticket', ['tickets' => $tickets]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        log_activity('eticket.download', 'Unduh e-ticket ' . $code);

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="E-Ticket-' . $code . '.pdf"')
            ->setBody($dompdf->output());
    }

    private function owned(): ETicketModel
    {
        $m = (new ETicketModel())->detailed()->whereIn('bookings.status', ['paid', 'refunded']);
        if (! is_role('admin')) {
            $m->where('bookings.user_id', auth_user('id'));
        }

        return $m;
    }
}
