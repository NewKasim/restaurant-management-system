<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KOT #{{ $kot->batch }} · {{ $kot->order->order_number }}</title>
    <style>
        /* 80mm thermal printer friendly */
        body { font-family: monospace; width: 72mm; margin: 0 auto; padding: 4mm 0; font-size: 13px; color: #000; }
        h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
        .center { text-align: center; }
        .row { display: flex; justify-content: space-between; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        .qty { width: 12mm; font-weight: bold; font-size: 15px; }
        .note { font-style: italic; font-size: 12px; }
        .no-print { margin-top: 12px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <h1>KOT #{{ $kot->batch }}</h1>
    <div class="center">{{ setting('restaurant_name') }}</div>
    <hr>
    <div class="row"><strong>{{ $kot->order->type->label() }}</strong><strong>{{ $kot->order->headline() }}</strong></div>
    <div class="row"><span>{{ $kot->order->order_number }}</span><span>{{ $kot->createdAt()->format('d/m/y h:i A') }}</span></div>
    @if ($kot->order->guests)<div>Guests: {{ $kot->order->guests }}</div>@endif
    <div>By: {{ $kot->order->creator->name }}</div>
    <hr>
    <table>
        @foreach ($kot->items as $item)
            <tr>
                <td class="qty">{{ $item->quantity }} x</td>
                <td>
                    {{ $item->item_name }} ({{ $item->food_type->label() }})
                    @if ($item->notes)<div class="note">** {{ $item->notes }}</div>@endif
                </td>
            </tr>
        @endforeach
    </table>
    <hr>
    @if ($kot->order->notes)<div class="note">Order note: {{ $kot->order->notes }}</div><hr>@endif
    <div class="center">Items: {{ $kot->items->sum('quantity') }}</div>
    <div class="no-print"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button></div>
</body>
</html>
