{{--
    GST tax invoice body. Plain tables + inline CSS so it renders the same on screen and in dompdf (PDF).
    Expects: $invoice, $seller (array snapshot), $words.
--}}
@php
    $cur = $seller['currency_symbol'] ?? '₹';
    $m = fn ($v) => ((float) $v < 0 ? '-' : '').$cur.number_format(abs((float) $v), 2);
    $order = $invoice->order;
@endphp
<style>
    .inv { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #111; }
    .inv table { width: 100%; border-collapse: collapse; }
    .inv td, .inv th { padding: 5px 6px; vertical-align: top; }
    .inv .bordered th, .inv .bordered td { border: 1px solid #d1d5db; }
    .inv .bordered th { background: #f3f4f6; text-align: left; font-size: 11px; }
    .inv .right { text-align: right; }
    .inv .center { text-align: center; }
    .inv .muted { color: #6b7280; font-size: 11px; }
    .inv .title { font-size: 18px; font-weight: bold; }
    .inv .total td { font-size: 14px; font-weight: bold; border-top: 2px solid #111; }
    .inv .void { color: #b91c1c; font-size: 22px; font-weight: bold; border: 3px solid #b91c1c; padding: 4px 10px; display: inline-block; }
    .inv .veg { color: #15803d; } .inv .nonveg { color: #b91c1c; } .inv .egg { color: #a16207; }
</style>

<div class="inv">
    <table>
        <tr>
            <td style="width:60%">
                <div class="title">{{ $seller['name'] }}</div>
                @if (! empty($seller['tagline']))<div class="muted">{{ $seller['tagline'] }}</div>@endif
                <div>{{ $seller['address'] }}</div>
                @if (! empty($seller['phone']))<div>Ph: {{ $seller['phone'] }}@if (! empty($seller['email'])) · {{ $seller['email'] }}@endif</div>@endif
                @if (! empty($seller['gstin']))<div><strong>GSTIN:</strong> {{ $seller['gstin'] }}</div>@endif
                @if (! empty($seller['fssai_number']))<div><strong>FSSAI:</strong> {{ $seller['fssai_number'] }}</div>@endif
            </td>
            <td class="right">
                <div class="title">TAX INVOICE</div>
                @if ($invoice->isVoid())<div class="void">VOID</div>@endif
                <div><strong>{{ $invoice->invoice_number }}</strong></div>
                <div>{{ $invoice->created_at->format('d M Y, h:i A') }}</div>
                @if ($invoice->split_count > 1)<div>Split bill {{ $invoice->split_no }} of {{ $invoice->split_count }}</div>@endif
                <div class="muted">Order {{ $order->order_number }} · {{ $order->type->label() }}@if ($order->restaurantTable) · Table {{ $order->restaurantTable->number }}@endif</div>
            </td>
        </tr>
    </table>

    @if ($invoice->customer_name || $invoice->customer_phone || $invoice->customer_gstin)
        <table style="margin-top:6px">
            <tr><td>
                <strong>Bill to:</strong> {{ $invoice->customer_name }}
                @if ($invoice->customer_phone) · {{ $invoice->customer_phone }}@endif
                @if ($invoice->customer_gstin) · GSTIN: {{ $invoice->customer_gstin }}@endif
                @if ($order->delivery_address)<div class="muted">{{ $order->delivery_address }}</div>@endif
            </td></tr>
        </table>
    @endif

    <table class="bordered" style="margin-top:8px">
        <thead>
            <tr>
                <th style="width:6%">#</th>
                <th>Item</th>
                <th class="right" style="width:12%">Qty</th>
                <th class="right" style="width:16%">Rate</th>
                <th class="right" style="width:18%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <span class="{{ ['veg' => 'veg', 'non_veg' => 'nonveg', 'egg' => 'egg'][$line->food_type->value] }}">●</span>
                        {{ $line->item_name }}
                    </td>
                    <td class="right">{{ $line->displayQuantity() }}</td>
                    <td class="right">{{ $m($line->unit_price) }}</td>
                    <td class="right">{{ $m($line->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top:6px">
        <tr>
            <td style="width:55%" class="muted">
                SAC: {{ App\Models\Invoice::SAC_CODE }} (Restaurant service)<br>
                Place of supply: {{ $seller['state'] ?? '-' }}<br>
                <strong style="color:#111">{{ $words }}</strong>
            </td>
            <td>
                <table>
                    <tr><td>Subtotal</td><td class="right">{{ $m($invoice->subtotal) }}</td></tr>
                    @if ((float) $invoice->discount_amount > 0)
                        <tr><td>Discount{{ $invoice->discount_type?->value === 'percent' ? ' ('.rtrim(rtrim(number_format($invoice->discount_value, 2), '0'), '.').'%)' : '' }}</td><td class="right">- {{ $m($invoice->discount_amount) }}</td></tr>
                    @endif
                    @if ((float) $invoice->loyalty_discount > 0)
                        <tr><td>Loyalty points ({{ $invoice->loyalty_points_redeemed }} pts)</td><td class="right">- {{ $m($invoice->loyalty_discount) }}</td></tr>
                    @endif
                    @if ((float) $invoice->service_charge_amount > 0)
                        <tr><td>Service charge ({{ (float) $invoice->service_charge_rate }}%)</td><td class="right">{{ $m($invoice->service_charge_amount) }}</td></tr>
                    @endif
                    <tr><td class="muted">Taxable value</td><td class="right muted">{{ $m($invoice->taxable_amount) }}</td></tr>
                    <tr><td>CGST @ {{ (float) $invoice->cgst_rate }}%</td><td class="right">{{ $m($invoice->cgst_amount) }}</td></tr>
                    <tr><td>SGST @ {{ (float) $invoice->sgst_rate }}%</td><td class="right">{{ $m($invoice->sgst_amount) }}</td></tr>
                    @if ((float) $invoice->round_off != 0)
                        <tr><td class="muted">Round off</td><td class="right muted">{{ $m($invoice->round_off) }}</td></tr>
                    @endif
                    <tr class="total"><td>Grand Total</td><td class="right">{{ $m($invoice->grand_total) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @php $paidLines = $invoice->validPayments; @endphp
    @if ($paidLines->isNotEmpty())
        <table style="margin-top:6px">
            <tr><td>
                <strong>Payment:</strong>
                @foreach ($paidLines as $p){{ $loop->first ? '' : ' + ' }}{{ $p->method->label() }} {{ $m($p->amount) }}@endforeach
                @if ($invoice->balance() > 0) · <strong>Balance due {{ $m($invoice->balance()) }}</strong>@else · <strong style="color:#15803d">PAID</strong>@endif
            </td></tr>
        </table>
    @endif

    @if ($invoice->isVoid())
        <p style="color:#b91c1c">Voided {{ $invoice->voided_at?->format('d M Y, h:i A') }}: {{ $invoice->void_reason }}</p>
    @endif
    <p class="center" style="margin-top:12px">{{ $seller['footer'] ?? '' }}</p>
    <p class="center muted">This is a computer generated invoice. Billed by {{ $invoice->creator->name }}.</p>
</div>
