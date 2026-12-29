<?php

namespace App\Http\Controllers\Payments;

use App\Exceptions\InvalidPaymentNotificationException;
use App\Http\Controllers\Controller;
use App\Jobs\ConfirmPayment;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TwoC2PWebhookController extends Controller
{
    /**
     * Receive a payment notification from 2C2P's servers.
     *
     * It only tells which payment to look up; the result comes from an inquiry.
     */
    public function __invoke(Request $request, PaymentGateway $gateway): Response
    {
        try {
            $invoiceNo = $gateway->verifyNotification($request->string('payload')->toString());
        } catch (InvalidPaymentNotificationException $exception) {
            Log::channel('orders')->warning('Payment notification rejected.', ['reason' => $exception->getMessage()]);

            abort(400);
        }

        $payment = Payment::query()->where('invoice_no', $invoiceNo)->first();

        if ($payment === null) {
            Log::channel('orders')->warning('Payment notification for an unknown invoice.', ['invoice_no' => $invoiceNo]);

            abort(404);
        }

        ConfirmPayment::dispatch($payment);

        return response('OK');
    }
}
