<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\ETicketModel;

/**
 * FR-050: kirim e-ticket via email.
 * Jika SMTP belum dikonfigurasi di .env (email.SMTPHost), email disimpan ke writable/outbox/
 * sebagai file HTML agar alur tetap dapat didemokan secara lokal.
 */
class NotificationService
{
    public function sendETickets(int $bookingId): bool
    {
        $booking = (new BookingModel())->detailed()->where('bookings.id', $bookingId)->first();
        if (! $booking) {
            return false;
        }
        $tickets = (new ETicketModel())->detailed()->where('booking_items.booking_id', $bookingId)->findAll();
        $qr      = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->pngDataUri(TicketService::qrPayload($t['qr_token']), 5);
        }
        unset($t);

        $html    = view('emails/eticket', ['booking' => $booking, 'tickets' => $tickets]);
        $subject = "E-Ticket {$booking['event_name']} ({$booking['booking_code']})";

        if (env('email.SMTPHost')) {
            $email = service('email');
            $email->setFrom(env('email.fromEmail', 'noreply@tixly.test'), 'tix.ly');
            $email->setTo($booking['customer_email']);
            $email->setSubject($subject);
            $email->setMessage($html);
            if ($email->send(false)) {
                log_activity('email.sent', "E-ticket {$booking['booking_code']} dikirim ke {$booking['customer_email']}", (int) $booking['user_id']);

                return true;
            }
            log_message('error', 'Email gagal: ' . $email->printDebugger(['headers']));
        }

        if (! is_dir(WRITEPATH . 'outbox')) {
            mkdir(WRITEPATH . 'outbox', 0775, true);
        }
        file_put_contents(WRITEPATH . "outbox/{$booking['booking_code']}.html", "<!-- To: {$booking['customer_email']} | Subject: {$subject} -->\n" . $html);
        log_activity('email.outbox', "E-ticket {$booking['booking_code']} disimpan ke outbox untuk {$booking['customer_email']}", (int) $booking['user_id']);

        return true;
    }
}
