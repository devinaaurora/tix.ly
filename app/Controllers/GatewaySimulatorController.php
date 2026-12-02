<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use App\Services\QRCodeService;

/**
 * tix.ly Pay — simulator payment gateway (sandbox).
 *
 * Halaman ini berperan sebagai halaman checkout milik payment gateway. Saat tombol simulasi
 * ditekan, simulator menyusun payload notifikasi, menandatanganinya (HMAC-SHA256 dengan server key)
 * dan mengirimkannya ke endpoint webhook aplikasi — persis seperti gateway sungguhan.
 *
 * Mode pengiriman (.env  payment.simulatorTransport):
 *  - internal (default): payload dikirim langsung ke PaymentService::handleNotification(), jalur
 *    yang sama dengan PaymentWebhookController. Aman untuk `php spark serve` yang single-thread.
 *  - http: payload di-POST ke /webhooks/payment via HTTP (cocok untuk Apache/XAMPP).
 */
class GatewaySimulatorController extends BaseController
{
    public function show(string $ref)
    {
        [$payment, $booking] = $this->load($ref);

        $qr = null;
        if ($payment['payment_method'] === 'qris') {
            $qr = (new QRCodeService())->svg('00020101021226TIXLYPAY' . $payment['payment_reference'] . '5303360540' . (int) $payment['amount'], '#1f2a37');
        }

        return view('gateway/pay', [
            'title'   => 'tix.ly Pay',
            'payment' => $payment,
            'booking' => $booking,
            'qr'      => $qr,
            'channel' => PaymentService::CHANNELS[$payment['payment_method']][$payment['payment_channel']] ?? strtoupper((string) $payment['payment_channel']),
        ]);
    }

    public function status(string $ref)
    {
        [$payment, $booking] = $this->load($ref);

        return $this->response->setJSON(['payment_status' => $payment['payment_status'], 'booking_status' => $booking['status']]);
    }

    public function simulate(string $ref)
    {
        [$payment, $booking] = $this->load($ref);
        $action = $this->request->getPost('action') === 'failed' ? 'failed' : 'paid';
        if ($payment['payment_status'] !== 'pending') {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']));
        }

        $payload   = PaymentService::buildNotification($payment, $booking, $action);
        $raw       = json_encode($payload);
        $signature = PaymentService::signature($raw);

        if (env('payment.simulatorTransport', 'internal') === 'http') {
            $res  = service('curlrequest', ['timeout' => 10, 'http_errors' => false])->post(site_url('webhooks/payment'), [
                'body'    => $raw,
                'headers' => ['Content-Type' => 'application/json', 'X-Tixly-Signature' => $signature],
            ]);
            $code = $res->getStatusCode();
            $msg  = json_decode($res->getBody(), true)['message'] ?? '';
        } else {
            [$code, $msg] = (new PaymentService())->handleNotification($raw, $signature);
        }

        if ($code !== 200) {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('error', 'Notifikasi pembayaran ditolak: ' . $msg);
        }

        return $action === 'paid'
            ? redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('success', 'Pembayaran terverifikasi! E-ticket kamu sudah terbit.')
            : redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('error', 'Pembayaran gagal. Silakan pilih metode lain sebelum batas waktu.');
    }

    private function load(string $ref): array
    {
        $payment = (new PaymentModel())->where('payment_reference', $ref)->first();
        $booking = $payment ? (new BookingModel())->detailed()->where('bookings.id', $payment['booking_id'])->first() : null;
        if (! $payment || ((int) $booking['user_id'] !== (int) auth_user('id') && ! is_role('admin'))) {
            $this->notFound('Transaksi tidak ditemukan');
        }

        return [$payment, $booking];
    }
}
