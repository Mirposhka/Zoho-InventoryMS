<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Products Inventory Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        thead th { background-color: #0f766e; color: #ffffff; font-weight: bold; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
    </style>
</head>
<body>
<h2>Products Inventory Report</h2>
<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>SKU</th>
        <th>Name</th>
        <th>Category</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Reorder</th>
        <th>Stock Value</th>
    </tr>
    </thead>
    <tbody>
    @foreach($products as $p)
        <tr>
            <td>{{ $p->id }}</td>
            <td>{{ $p->sku ?? '-' }}</td>
            <td>{{ $p->name }}</td>
            <td>{{ $p->category?->name ?? '-' }}</td>
            <td>{{ number_format((int) $p->price) }}</td>
            <td>{{ $p->qty }} {{ $p->unit ?: 'pcs' }}</td>
            <td>{{ $p->reorder_level ?? 5 }}</td>
            <td>{{ number_format((int) $p->price * (int) $p->qty) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
