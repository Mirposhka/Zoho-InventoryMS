<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Stock Ledger Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        thead th { background-color: #0f766e; color: #ffffff; font-weight: bold; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
    </style>
</head>
<body>
<h2>Stock Movement Ledger</h2>
<table>
    <thead>
    <tr>
        <th>Date</th>
        <th>Product</th>
        <th>Type</th>
        <th>Change</th>
        <th>Before</th>
        <th>After</th>
        <th>Reason</th>
        <th>User</th>
    </tr>
    </thead>
    <tbody>
    @foreach($movements as $m)
        <tr>
            <td>{{ $m->occurred_at }}</td>
            <td>{{ $m->product?->name ?? '-' }}</td>
            <td>{{ ucfirst($m->type) }}</td>
            <td>{{ $m->qty_change >= 0 ? '+'.$m->qty_change : $m->qty_change }}</td>
            <td>{{ $m->qty_before }}</td>
            <td>{{ $m->qty_after }}</td>
            <td>{{ $m->reason ?: '-' }}</td>
            <td>{{ $m->user?->name ?? 'System' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
