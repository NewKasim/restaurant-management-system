<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>@page { margin: 24px; } body { margin: 0; }</style>
</head>
<body>
    @include('invoices._document')
</body>
</html>
