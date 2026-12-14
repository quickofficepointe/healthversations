<?php

namespace App\Services;

use App\Models\CartOrder;
use App\Models\Consultation;
use App\Models\EbookOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * "Payment Received" emails to the customer and to sales, for M-Pesa and card payments.
 * Call it only after the order has been saved as paid: a mail problem never undoes a payment.
 */
class PaymentNotifier
{
    public const SALES_EMAIL = 'sales@healthversation.com';

    /**
     * @param  string  $method     "M-Pesa" or "Card"
     * @param  string  $amount     Already formatted, e.g. "KSh 5,000" or "USD 31.00"
     * @param  string  $reference  M-Pesa receipt or card transaction reference
     * @param  string|null  $phone Fallback phone number when the order has none
     */
    public static function paymentReceived(Model $order, string $method, string $amount, string $reference, ?string $phone = null, string $kind = ''): void
    {
        $salesEmail = self::SALES_EMAIL;
        $refLabel = $method === 'M-Pesa' ? 'M-Pesa receipt' : 'Card transaction ref';
        $reference = $reference !== '' ? $reference : 'N/A';
        $paidAt = now('Africa/Nairobi')->format('F j, Y g:i A') . ' (Kenya time)';

        // Consultations store the client as name/email; every other order uses customer_*
        $name = $order->customer_name ?? $order->name ?? 'Customer';
        $email = $order->customer_email ?? $order->email ?? null;
        $phone = $order->customer_phone ?? $order->phone ?? $phone ?? 'not given';

        if ($order instanceof Consultation) {
            $what = 'Consultation';
            $detail = "Type: " . (Consultation::getTypes()[$order->type] ?? ucfirst((string) $order->type)) . "\n"
                . "Date: " . date('F j, Y', strtotime($order->consultation_date)) . "\n"
                . "Time: " . date('g:i A', strtotime($order->consultation_time)) . "\n"
                . "Duration: " . $order->getDuration();
            $next = $order->type === Consultation::TYPE_PHYSICAL
                ? "Your consultation is confirmed. It will be held at Trio Complex, Behind Garden City, Nairobi. Our team will contact you to confirm the appointment."
                : "Your consultation is confirmed. Our team will contact you within 24 hours with the meeting details.";
        } elseif ($order instanceof CartOrder) {
            $what = 'Product order';
            $lines = collect($order->items ?? [])->map(function ($item) {
                $label = ($item['name'] ?? 'Item') . (!empty($item['variant_name']) ? " ({$item['variant_name']})" : '');
                return "- {$label} x " . ($item['quantity'] ?? 1);
            })->implode("\n");
            $detail = "Order: {$order->order_id}\n" . ($lines ? "Items:\n{$lines}\n" : '')
                . "Delivery: " . ucfirst((string) ($order->delivery_method ?? 'pickup'))
                . ($order->address ? " - {$order->address}" : '');
            $next = "We are now preparing your order and will contact you about " . (($order->delivery_method ?? 'pickup') === 'pickup' ? 'pickup.' : 'delivery.');
        } elseif ($order instanceof EbookOrder) {
            $what = 'Ebook order';
            $detail = "Order: {$order->order_id}\nEbook: " . (optional($order->ebook)->title ?? 'Ebook');
            $next = "Our team will send you your ebook shortly.";
        } else {
            $what = $kind !== '' ? ucfirst(str_replace('_', ' ', $kind)) . ' payment' : 'Payment';
            $detail = "Reference: " . ($order->order_id ?? $order->id);
            $next = "Our team will contact you shortly.";
        }

        if ($email) {
            try {
                Mail::raw("Dear {$name},

Thank you. We have received your " . ($method === 'M-Pesa' ? 'M-Pesa' : 'card') . " payment.

PAYMENT RECEIVED
{$what}
Amount: {$amount}
{$refLabel}: {$reference}
Paid on: {$paidAt}

{$detail}

{$next}

If you have any questions, please contact us at {$salesEmail}

Best regards,
Health Versations Team
www.healthversation.com", function ($message) use ($email, $what) {
                    $message->to($email)->subject("Payment Received - {$what} - Health Versations");
                });
            } catch (\Throwable $e) {
                Log::error('Payment email to customer failed: ' . $e->getMessage(), ['order' => get_class($order) . '#' . $order->id]);
            }
        }

        try {
            Mail::raw("PAYMENT RECEIVED (" . strtoupper($method) . ")
==========================================

{$what}
Amount: {$amount}
{$refLabel}: {$reference}
Paid on: {$paidAt}

CUSTOMER
Name: {$name}
Email: " . ($email ?: 'not given') . "
Phone: {$phone}

{$detail}
", function ($message) use ($salesEmail, $what, $name, $amount, $method) {
                $message->to($salesEmail)->subject("Payment Received ({$method}): {$what} - {$name} - {$amount}");
            });
        } catch (\Throwable $e) {
            Log::error('Payment email to sales failed: ' . $e->getMessage(), ['order' => get_class($order) . '#' . $order->id]);
        }

        Log::info('Payment emails sent', [
            'method' => $method,
            'order_type' => get_class($order),
            'order_id' => $order->id,
            'customer_email' => $email,
        ]);
    }
}
