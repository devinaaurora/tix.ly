<?php

namespace App\Controllers\Manage;

/** Data pembayaran & status (PRD 9.3 Payments), FR-042 histori pembayaran. */
class PaymentController extends ManageBaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $method = (string) $this->request->getGet('method');
        $b      = db_connect()->table('payments p')
            ->select('p.*, b.booking_code, b.customer_name, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
            ->orderBy('p.created_at', 'DESC')->limit(500);
        if ($this->orgId) {
            $b->where('e.organizer_id', $this->orgId);
        }
        if ($status !== '') {
            $b->where('p.payment_status', $status);
        }
        if ($method !== '') {
            $b->where('p.payment_method', $method);
        }
        $rows = $b->get()->getResultArray();

        $sum = ['paid' => 0, 'pending' => 0, 'failed' => 0];
        foreach ($rows as $r) {
            if ($r['payment_status'] === 'paid') {
                $sum['paid'] += (float) $r['amount'];
            } elseif ($r['payment_status'] === 'pending') {
                $sum['pending'] += (float) $r['amount'];
            } elseif (in_array($r['payment_status'], ['failed', 'expired'], true)) {
                $sum['failed']++;
            }
        }

        return $this->render('payments/index', ['title' => 'Pembayaran', 'rows' => $rows, 'status' => $status, 'method' => $method, 'sum' => $sum]);
    }
}
