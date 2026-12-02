<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Services\PaymentService;
use DomainException;

/** FR-037: membuat transaksi pembayaran lalu diarahkan ke halaman gateway. */
class PaymentController extends BaseController
{
    public function store()
    {
        if (! $this->validate(['booking_code' => 'required', 'method' => 'required|in_list[virtual_account,qris,ewallet,bank_transfer]'])) {
            return $this->failValidation();
        }
        $booking = (new BookingModel())->where('booking_code', $this->request->getPost('booking_code'))->first();
        if (! $booking || (int) $booking['user_id'] !== (int) auth_user('id')) {
            $this->notFound('Pesanan tidak ditemukan');
        }

        try {
            $payment = (new PaymentService())->create($booking, (string) $this->request->getPost('method'), (string) $this->request->getPost('channel'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('pay/' . $payment['payment_reference']));
    }
}
