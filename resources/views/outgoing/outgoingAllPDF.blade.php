<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Outgoing Products Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11.5px; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        thead th { background-color: #0f766e; color: #ffffff; font-weight: bold; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .num { text-align: right; }
    </style>
</head>
<body>
<h2>Outgoing Products Report</h2>
<table>
    <thead>
    <tr>
        <th>Ref</th>
        <th>Date</th>
        <th>Product</th>
        <th>Customer</th>
        <th class="num">Qty</th>
        <th class="num">Unit Price</th>
        <th class="num">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($outgoingProducts as $p)
        <tr>
            <td>{{ $p->reference_no ?: 'SO-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT) }}</td>
            <td>{{ $p->date }}</td>
            <td>{{ $p->product?->name ?? '-' }}</td>
            <td>{{ $p->customer?->name ?? '-' }}</td>
            <td class="num">{{ $p->qty }}</td>
            <td class="num">{{ number_format((int) $p->unit_price) }}</td>
            <td class="num">{{ number_format((int) $p->total_price) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
