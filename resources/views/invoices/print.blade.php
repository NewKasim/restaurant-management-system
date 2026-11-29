@php
    $cur = $seller['currency_symbol'] ?? '₹';
    $m = fn ($v) => number_format((float) $v, 2);
    $order = $invoice->order;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        /* 80mm thermal printer */
        body { font-family: monospace; width: 72mm; margin: 0 auto; padding: 4mm 0; font-size: 12px; color: #000; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        h1 { font-size: 15px; margin: 0; text-align: center; }
        hr { border: 0; border-top: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; } td { padding: 1px 0; vertical-align: top; }
        .big td { font-size: 15px; font-weight: bold; }
        .no-print { margin-top: 10px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <h1>{{ $seller['name'] }}</h1>
    <div class="c">{{ $seller['address'] }}</div>
    @if (! empty($seller['phone']))<div class="c">Ph: {{ $seller['phone'] }}</div>@endif
    @if (! empty($seller['gstin']))<div class="c">GSTIN: {{ $seller['gstin'] }}</div>@endif
    @if (! empty($seller['fssai_number']))<div class="c">FSSAI: {{ $seller['fssai_number'] }}</div>@endif
    <hr>
    <div class="c b">TAX INVOICE{{ $invoice->isVoid() ? ' (VOID)' : '' }}</div>
    <div>Bill: {{ $invoice->invoice_number }}@if ($invoice->split_count > 1) ({{ $invoice->split_no }}/{{ $invoice->split_count }})@endif</div>
    <div>Date: {{ $invoice->created_at->format('d/m/Y h:i A') }}</div>
    <div>{{ $order->type->label() }}@if ($order->restaurantTable) · Table {{ $order->restaurantTable->number }}@endif · {{ $order->order_number }}</div>
    @if ($invoice->customer_name)<div>Cust: {{ $invoice->customer_name }} {{ $invoice->customer_phone }}</div>@endif
    @if ($invoice->customer_gstin)<div>Cust GSTIN: {{ $invoice->customer_gstin }}</div>@endif
    <hr>
    <table>
        <tr class="b"><td>Item</td><td class="r">Qty</td><td class="r">Amt</td></tr>
        @foreach ($invoice->items as $line)
            <tr><td colspan="3">{{ $line->item_name }}</td></tr>
            <tr><td>&nbsp; @ {{ $m($line->unit_price) }}</td><td class="r">{{ $line->displayQuantity() }}</td><td class="r">{{ $m($line->line_total) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ $m($invoice->subtotal) }}</td></tr>
        @if ((float) $invoice->discount_amount > 0)<tr><td>Discount</td><td class="r">-{{ $m($invoice->discount_amount) }}</td></tr>@endif
        @if ((float) $invoice->loyalty_discount > 0)<tr><td>Loyalty ({{ $invoice->loyalty_points_redeemed }} pts)</td><td class="r">-{{ $m($invoice->loyalty_discount) }}</td></tr>@endif
        @if ((float) $invoice->service_charge_amount > 0)<tr><td>Service charge</td><td class="r">{{ $m($invoice->service_charge_amount) }}</td></tr>@endif
        <tr><td>Taxable</td><td class="r">{{ $m($invoice->taxable_amount) }}</td></tr>
        <tr><td>CGST {{ (float) $invoice->cgst_rate }}%</td><td class="r">{{ $m($invoice->cgst_amount) }}</td></tr>
        <tr><td>SGST {{ (float) $invoice->sgst_rate }}%</td><td class="r">{{ $m($invoice->sgst_amount) }}</td></tr>
        @if ((float) $invoice->round_off != 0)<tr><td>Round off</td><td class="r">{{ $m($invoice->round_off) }}</td></tr>@endif
    </table>
    <hr>
    <table class="big"><tr><td>TOTAL</td><td class="r">{{ $cur }}{{ $m($invoice->grand_total) }}</td></tr></table>
    <hr>
    @foreach ($invoice->validPayments as $p)
        <table><tr><td>Paid ({{ $p->method->label() }})</td><td class="r">{{ $m($p->amount) }}</td></tr></table>
    @endforeach
    @if ($invoice->validPayments->isNotEmpty() && $invoice->balance() > 0)
        <table><tr class="b"><td>Balance due</td><td class="r">{{ $m($invoice->balance()) }}</td></tr></table>
    @endif
    <div style="font-size:11px">{{ $words }}</div>
    <div class="c" style="margin-top:6px">{{ $seller['footer'] ?? '' }}</div>
    <div class="no-print"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button></div>
</body>
</html>
