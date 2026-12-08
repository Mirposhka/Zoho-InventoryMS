<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Inventory Report {{ $dateFrom }} to {{ $dateTo }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11.5px; color: #0f172a; margin: 20px; }
        h1 { margin: 0 0 4px; font-size: 18px; color: #0f766e; }
        h2 { margin: 18px 0 8px; font-size: 14px; }
        .meta { color: #64748b; margin-bottom: 16px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        thead th { background-color: #0f766e; color: #ffffff; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Inventory &amp; Movement Report</h1>
    <div class="meta">Period: {{ $dateFrom }} to {{ $dateTo }}</div>

    <table>
        <thead>
        <tr>
            <th>Inventory Value</th>
            <th>Units on Hand</th>
            <th>Purchase Spend</th>
            <th>Outgoing Value</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>{{ number_format($summary['inventory_value']) }}</td>
            <td>{{ number_format($summary['total_units']) }}</td>
            <td>{{ number_format($summary['purchase_spend']) }}</td>
            <td>{{ number_format($summary['outgoing_value']) }}</td>
        </tr>
        </tbody>
    </table>

    <h2>Top-Moving Products</h2>
    <table>
        <thead>
        <tr>
            <th>Product</th>
            <th class="num">Dispatched Qty</th>
            <th class="num">Dispatched Value</th>
        </tr>
        </thead>
        <tbody>
        @forelse($topMoving as $row)
            <tr>
                <td>{{ $row->product?->name ?? '-' }}</td>
                <td class="num">{{ number_format((int) $row->dispatched_qty) }}</td>
                <td class="num">{{ number_format((int) $row->dispatched_value) }}</td>
            </tr>
        @empty
            <tr><td colspan="3">No outgoing movement in range.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Category Valuation</h2>
    <table>
        <thead>
        <tr>
            <th>Category</th>
            <th class="num">SKUs</th>
            <th class="num">Units</th>
            <th class="num">Value</th>
        </tr>
        </thead>
        <tbody>
        @foreach($categoryBreakdown as $row)
            <tr>
                <td>{{ $row->category_name }}</td>
                <td class="num">{{ number_format((int) $row->sku_count) }}</td>
                <td class="num">{{ number_format((int) $row->total_qty) }}</td>
                <td class="num">{{ number_format((int) $row->total_value) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
