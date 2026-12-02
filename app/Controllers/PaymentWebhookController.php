<?php

namespace App\Controllers;

use App\Services\PaymentService;

/**
 * POST /webhooks/payment — FR-039, FR-040.
 * Tidak memakai sesi login; keaslian dijamin oleh header X-Tixly-Signature.
 *
 * Contoh uji manual:
 *   BODY='{"event_id":"evt_1","payment_reference":"PAY-...","booking_code":"TXL-...","status":"paid","amount":505000}'
 *   SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "<payment.serverKey>" | cut -d' ' -f2)
 *   curl -X POST http://localhost:8080/webhooks/payment -H "Content-Type: application/json" -H "X-Tixly-Signature: $SIG" -d "$BODY"
 */
class PaymentWebhookController extends BaseController
{
    public function receive()
    {
        [$code, $message] = (new PaymentService())->handleNotification(
            (string) $this->request->getBody(),
            $this->request->getHeaderLine('X-Tixly-Signature') ?: null
        );

        return $this->response->setStatusCode($code)->setJSON(['status' => $code === 200 ? 'ok' : 'error', 'message' => $message]);
    }
}
