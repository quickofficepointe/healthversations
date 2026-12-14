<?php

namespace App\Http\Controllers;

use App\Models\CartOrder;
use App\Models\CoachingEnrollment;
use App\Models\Consultation;
use App\Models\EbookOrder;
use App\Services\PaymentNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * iVeri Lite (card) results. iVeri sends the customer's browser back here with the
 * outcome: approved payments to /payment/success, declines to /payment/fail, and
 * problems (such as a timed-out session) to /payment/error.
 */
class PaymentController extends Controller
{
    // A transaction token older than this is not accepted as proof of payment
    private const TOKEN_MAX_AGE_SECONDS = 86400;

    public function success(Request $request)
    {
        $reference = $this->reference($request);

        // No iVeri data: the customer came back another way (for example the M-Pesa
        // checkout sends people here after paying). Thank them without an error.
        if (!$reference && !$request->filled('LITE_ORDER_AMOUNT')) {
            return view('frontendviews.orders.card-result', ['state' => 'thanks', 'order' => null]);
        }

        $status = (string) $request->input('LITE_PAYMENT_CARD_STATUS', '');
        if ($status !== '' && $status !== '0') {
            return $this->fail($request);
        }

        $cents = (string) $request->input('LITE_ORDER_AMOUNT', '');
        $email = (string) $request->input('ECOM_BILLTO_ONLINE_EMAIL', '');
        $transactionRef = $this->transactionRef($request);
        $currency = strtoupper((string) $request->input('LITE_CURRENCY_ALPHACODE', 'KES'));
        $amountLabel = $this->formatAmount($cents, $currency);

        if (!$reference || $cents === '' || !$this->verifyTransactionToken((string) $request->input('LITE_TRANSACTION_TOKEN', ''), $cents, $email)) {
            Log::error('iVeri success rejected: missing data or invalid token', $this->safeRequest($request));
            return $this->review(null, $reference, $amountLabel, $transactionRef, 'The payment response could not be verified.');
        }

        $order = $this->findOrder($reference);
        if (!$order) {
            Log::error("iVeri success for unknown order {$reference}", $this->safeRequest($request));
            return $this->review(null, $reference, $amountLabel, $transactionRef, 'No order matches this payment.');
        }

        $expectedCents = (int) round($this->expectedAmount($order) * 100);
        if ($expectedCents !== (int) $cents) {
            Log::error("iVeri amount mismatch for {$reference}: paid {$cents}, expected {$expectedCents}", $this->safeRequest($request));
            return $this->review($order, $reference, $amountLabel, $transactionRef, "The amount paid ({$amountLabel}) does not match the order total.");
        }

        // Mark paid once; iVeri or the customer may load this page more than once
        $newlyPaid = DB::transaction(function () use ($order, $transactionRef) {
            $fresh = $order->newQuery()->lockForUpdate()->find($order->getKey());
            if ($this->isPaid($fresh)) {
                return false;
            }
            $fresh->update($this->paidAttributes($fresh, $transactionRef));
            return true;
        });
        $order->refresh();

        if ($newlyPaid) {
            Log::info("iVeri card payment confirmed for {$reference}", [
                'order_type' => get_class($order),
                'order_id' => $order->getKey(),
                'transaction' => $transactionRef,
                'amount' => $amountLabel,
            ]);
            PaymentNotifier::paymentReceived($order, 'Card', $amountLabel, $transactionRef, null, class_basename($order));
        }

        return view('frontendviews.orders.card-result', [
            'state' => 'success',
            'order' => $order,
            'reference' => $reference,
            'amount' => $amountLabel,
            'transaction' => $transactionRef,
            'isConsultation' => $order instanceof Consultation,
        ]);
    }

    public function fail(Request $request)
    {
        $transactionId = $this->transactionRef($request) ?: 'unknown';
        $statusCode = (string) $request->input('LITE_PAYMENT_CARD_STATUS', 'unknown');
        $errorMessage = $request->input('LITE_RESULT_DESCRIPTION', $request->input('LITE_RESPONSE_MESSAGE', 'Payment failed'));

        Log::warning('iVeri payment failed', [
            'reference' => $this->reference($request),
            'transaction_id' => $transactionId,
            'status_code' => $statusCode,
            'error_message' => $errorMessage,
            'amount' => $request->input('LITE_ORDER_AMOUNT'),
            'reason' => $this->getFailureReason($statusCode),
        ]);

        return view('frontendviews.orders.fail', [
            'error' => $errorMessage,
            'status_code' => $statusCode,
            'transaction_id' => $transactionId,
            'can_retry' => $this->isRetryableStatus($statusCode),
            'support_email' => PaymentNotifier::SALES_EMAIL,
        ]);
    }

    public function error(Request $request)
    {
        $errorMessage = $request->input('error', $request->input('LITE_RESULT_DESCRIPTION', $request->input('LITE_RESPONSE_MESSAGE', 'Payment processing error')));
        $transactionId = $this->transactionRef($request) ?: 'unknown';

        Log::error('iVeri payment error', [
            'reference' => $this->reference($request),
            'transaction_id' => $transactionId,
            'status_code' => $request->input('LITE_PAYMENT_CARD_STATUS'),
            'error' => $errorMessage,
        ]);

        return view('frontendviews.orders.error', [
            'error' => $errorMessage,
            'transaction_id' => $transactionId,
            'support_email' => PaymentNotifier::SALES_EMAIL,
        ]);
    }

    public function retry(Request $request)
    {
        $message = $request->input('LITE_RESULT_DESCRIPTION', $request->input('LITE_RESPONSE_MESSAGE', 'The card payment could not be completed right now. Please try again in a few minutes.'));

        Log::notice('iVeri payment asks to try later', [
            'reference' => $this->reference($request),
            'transaction_id' => $this->transactionRef($request),
            'message' => $message,
        ]);

        return view('frontendviews.orders.trylater', [
            'message' => $message,
            'transaction_id' => $this->transactionRef($request) ?: ($this->reference($request) ?? 'N/A'),
            'retry_time' => now('Africa/Nairobi')->addMinutes(30)->format('g:i A'),
            'support_email' => PaymentNotifier::SALES_EMAIL,
        ]);
    }

    /**
     * Check the transaction token we created for this payment:
     * "x:" . time . "-" . sha256(secret . time . resource . applicationId . amount . email)
     */
    private function verifyTransactionToken(string $token, string $amount, string $email): bool
    {
        if (!preg_match('/^x:(\d+)-([a-f0-9]{64})$/i', $token, $m)) {
            return false;
        }

        [$all, $time, $receivedHash] = $m;
        if (abs(time() - (int) $time) > self::TOKEN_MAX_AGE_SECONDS) {
            Log::warning('iVeri token too old', ['token_time' => $time]);
            return false;
        }

        $secret = (string) config('services.iveri.shared_secret');
        $appId = (string) config('services.iveri.application_id', config('services.iveri.app_id'));
        if ($secret === '') {
            Log::error('iVeri shared secret is not configured');
            return false;
        }

        $expected = hash('sha256', $secret . $time . '/Lite/Authorise.aspx' . $appId . $amount . $email);

        return hash_equals($expected, strtolower($receivedHash));
    }

    /**
     * Our order number as sent to iVeri (Ecom_ConsumerOrderID), echoed back as MERCHANTREFERENCE.
     */
    private function reference(Request $request): ?string
    {
        $ref = trim((string) ($request->input('MERCHANTREFERENCE') ?: $request->input('ECOM_CONSUMERORDERID') ?: ''));
        return $ref !== '' ? $ref : null;
    }

    private function transactionRef(Request $request): string
    {
        return (string) ($request->input('LITE_TRANSACTIONINDEX') ?: $request->input('LITE_BANKREFERENCE') ?: '');
    }

    private function findOrder(string $reference): ?Model
    {
        if (preg_match('/^CONS-(\d+)-/', $reference, $m)) {
            return Consultation::find((int) $m[1]);
        }

        foreach ([CartOrder::class, EbookOrder::class, CoachingEnrollment::class] as $model) {
            if ($order = $model::where('order_id', $reference)->first()) {
                return $order;
            }
        }

        return null;
    }

    private function expectedAmount(Model $order): float
    {
        if ($order instanceof Consultation) {
            return (float) $order->display_amount['amount'];
        }

        return (float) $order->amount;
    }

    private function isPaid(Model $order): bool
    {
        if ($order instanceof Consultation) {
            return $order->payment_status === 'paid';
        }

        return in_array($order->status, ['confirmed', 'completed', 'paid'], true);
    }

    private function paidAttributes(Model $order, string $transactionRef): array
    {
        if ($order instanceof Consultation) {
            return [
                'status' => 'approved',
                'payment_status' => 'paid',
                'payment_method' => 'iveri',
                'payment_reference' => $transactionRef ?: null,
            ];
        }

        $attributes = ['status' => 'confirmed', 'iveri_reference' => $transactionRef ?: null];
        if ($order instanceof CartOrder) {
            $attributes['payment_method'] = 'iveri';
            $attributes['payment_status'] = 'paid';
        }

        return $attributes;
    }

    /**
     * A card result we could not safely match to an order: tell sales to check the iVeri portal,
     * and tell the customer we are checking rather than showing an error.
     */
    private function review(?Model $order, ?string $reference, string $amountLabel, string $transactionRef, string $problem)
    {
        try {
            \Illuminate\Support\Facades\Mail::raw("CARD PAYMENT NEEDS CHECKING
==========================================

{$problem}

Order reference: " . ($reference ?: 'not given') . "
Amount: {$amountLabel}
Card transaction ref: " . ($transactionRef ?: 'not given') . "

Please check this transaction in the iVeri portal before confirming the order.
", function ($message) use ($reference) {
                $message->to(PaymentNotifier::SALES_EMAIL)->subject('Card payment needs checking - ' . ($reference ?: 'unknown order'));
            });
        } catch (\Throwable $e) {
            Log::error('Card review email failed: ' . $e->getMessage());
        }

        return view('frontendviews.orders.card-result', [
            'state' => 'review',
            'order' => $order,
            'reference' => $reference,
            'amount' => $amountLabel,
            'transaction' => $transactionRef,
        ]);
    }

    private function formatAmount(string $cents, string $currency): string
    {
        if ($cents === '' || !is_numeric($cents)) {
            return 'unknown amount';
        }

        $value = ((float) $cents) / 100;

        return $currency === 'KES'
            ? 'KSh ' . number_format($value)
            : $currency . ' ' . number_format($value, 2);
    }

    private function safeRequest(Request $request): array
    {
        return ['request' => $request->except([
            'ECOM_PAYMENT_CARD_NUMBER', 'ECOM_PAYMENT_CARD_VERIFICATION', 'LITE_TRANSACTION_TOKEN', '_token',
        ])];
    }

    private function getFailureReason(string $statusCode): string
    {
        $reasons = [
            '1' => 'System error',
            '3' => 'Card blocked',
            '4' => 'Payment denied',
            '5' => 'Please call your bank',
            '9' => 'Unable to process',
            '14' => 'Invalid card number',
            '51' => 'Insufficient funds',
            '54' => 'Expired card',
            '61' => 'Transaction limit exceeded',
            '255' => 'Session timed out',
        ];

        return $reasons[$statusCode] ?? 'Unknown error';
    }

    private function isRetryableStatus(string $statusCode): bool
    {
        return in_array($statusCode, ['1', '5', '9', '255'], true);
    }
}
