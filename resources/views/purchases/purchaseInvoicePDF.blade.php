<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Invoice {{ $purchase->reference_no ?: '#'.$purchase->id }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; margin: 24px; }
        h1 { margin: 0 0 4px; font-size: 18px; color: #0f766e; }
        .meta { color: #64748b; margin-bottom: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .num { text-align: right; }
        .total-row td { font-weight: bold; background-color: #f8fafc; }
        .signoff { text-align: right; margin-top: 32px; color: #334155; }
    </style>
</head>
<body>
    <h1>Purchase Order Invoice</h1>
    <div class="meta">
        Reference: {{ $purchase->reference_no ?: 'PO-'.str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT) }}
        &middot; Date: {{ $purchase->date }}
    </div>

    <table>
        <tr>
            <th style="width: 18%;">Supplier</th>
            <td style="width: 32%;">{{ $purchase->supplier?->name ?? '-' }}</td>
            <th style="width: 18%;">Phone</th>
            <td>{{ $purchase->supplier?->phone ?? '-' }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $purchase->supplier?->email ?? '-' }}</td>
            <th>Address</th>
            <td>{{ $purchase->supplier?->address ?? '-' }}</td>
        </tr>
    </table>

    <table>
        <thead>
        <tr>
            <th>Product</th>
            <th>SKU</th>
            <th class="num">Qty</th>
            <th class="num">Unit Cost</th>
            <th class="num">Total</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>{{ $purchase->product?->name ?? '-' }}</td>
            <td>{{ $purchase->product?->sku ?? '-' }}</td>
            <td class="num">{{ $purchase->qty }} {{ $purchase->product?->unit ?: 'pcs' }}</td>
            <td class="num">{{ number_format((int) $purchase->unit_price) }}</td>
            <td class="num">{{ number_format((int) $purchase->total_price) }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="4" class="num">Grand Total</td>
            <td class="num">{{ number_format((int) $purchase->total_price) }}</td>
        </tr>
        </tbody>
    </table>

    @if($purchase->notes)
        <p><strong>Notes:</strong> {{ $purchase->notes }}</p>
    @endif

    <div class="signoff">
        <div>Authorized by</div>
        <strong>Inventory Management System</strong>
    </div>
</body>
</html>
