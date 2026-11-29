<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\URL;

/**
 * Bill share on WhatsApp using click-to-chat links (https://wa.me/...).
 * No WhatsApp Business API or token is needed: the link opens WhatsApp
 * (app or web) with the bill text ready, staff only press Send.
 */
class WhatsAppService
{
    /** WhatsApp message text is cut by some phones above this, keep the bill readable. */
    public const MAX_ITEM_LINES = 25;

    /** "9876543210" -> "919876543210" (wa.me wants country code, digits only). */
    public function internationalNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        $code = preg_replace('/\D/', '', (string) setting('whatsapp_country_code', '91'));

        // 10 digit local number -> add country code; 0 prefixed (09876...) -> drop the 0
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? $code.$digits : $digits;
    }

    /** Signed, expiring link to the bill PDF that works without login (null when disabled). */
    public function pdfLink(Invoice $invoice): ?string
    {
        $days = (int) setting('whatsapp_link_days', 7);

        return $days > 0
            ? URL::temporarySignedRoute('bill.shared-pdf', now()->addDays($days), ['invoice' => $invoice->id])
            : null;
    }

    /** Plain text bill (WhatsApp formatting: *bold*, _italic_). */
    public function message(Invoice $invoice): string
    {
        $invoice->loadMissing(['items', 'order.restaurantTable']);
        $cur = setting('currency_symbol');
        $money = fn ($v) => $cur.number_format((float) $v, 2);
        $seller = $invoice->seller ?: [];

        $lines = [];
        $lines[] = '*'.($seller['name'] ?? setting('restaurant_name')).'*';
        if ($invoice->customer_name) {
            $lines[] = 'Hello '.$invoice->customer_name.', thank you for dining with us!';
        }
        $lines[] = '';
        $lines[] = '🧾 *Bill '.$invoice->invoice_number.'*'.($invoice->split_count > 1 ? " ({$invoice->split_no}/{$invoice->split_count})" : '');
        $lines[] = $invoice->created_at->format('d M Y, h:i A').($invoice->order?->restaurantTable ? ' · Table '.$invoice->order->restaurantTable->number : '');
        $lines[] = '';

        $items = $invoice->items;
        foreach ($items->take(self::MAX_ITEM_LINES) as $item) {
            /** @var InvoiceItem $item */
            $qty = rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.');
            $lines[] = "{$qty} × {$item->item_name} = ".$money($item->line_total);
        }
        if ($items->count() > self::MAX_ITEM_LINES) {
            $lines[] = '+ '.($items->count() - self::MAX_ITEM_LINES).' more item(s)';
        }

        $lines[] = '';
        $lines[] = 'Subtotal: '.$money($invoice->subtotal);
        if ((float) $invoice->discount_amount > 0) {
            $lines[] = 'Discount: -'.$money($invoice->discount_amount);
        }
        if ((float) $invoice->loyalty_discount > 0) {
            $lines[] = "Points used ({$invoice->loyalty_points_redeemed}): -".$money($invoice->loyalty_discount);
        }
        if ((float) $invoice->service_charge_amount > 0) {
            $lines[] = 'Service charge: '.$money($invoice->service_charge_amount);
        }
        if ((float) $invoice->cgst_amount > 0) {
            $lines[] = 'CGST '.(float) $invoice->cgst_rate.'%: '.$money($invoice->cgst_amount);
            $lines[] = 'SGST '.(float) $invoice->sgst_rate.'%: '.$money($invoice->sgst_amount);
        }
        if ((float) $invoice->round_off != 0) {
            $lines[] = 'Round off: '.$money($invoice->round_off);
        }
        $lines[] = '*Total: '.$money($invoice->grand_total).'*';

        if ($invoice->isPayable()) {
            $lines[] = (float) $invoice->paid_amount > 0
                ? 'Paid: '.$money($invoice->paid_amount).' · *Due: '.$money($invoice->balance()).'*'
                : '*Payment due*';
            if (setting('upi_id')) {
                $lines[] = 'Pay by UPI: '.setting('upi_id');
            }
        } else {
            $lines[] = '✅ Paid. Thank you!';
        }

        if ($link = $this->pdfLink($invoice)) {
            $lines[] = '';
            $lines[] = '📄 Download bill (PDF): '.$link;
        }

        if ($footer = setting('invoice_footer')) {
            $lines[] = '';
            $lines[] = '_'.$footer.'_';
        }

        return implode("\n", $lines);
    }

    /** Click-to-chat URL. Without a phone WhatsApp asks whom to send to. */
    public function url(Invoice $invoice, ?string $phone = null): string
    {
        $number = $this->internationalNumber($phone);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode($this->message($invoice));
    }
}
