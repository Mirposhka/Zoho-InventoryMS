<table>
    <thead>
    <tr>
        <th>Reference</th>
        <th>Date</th>
        <th>Product</th>
        <th>Supplier</th>
        <th>Quantity</th>
        <th>Unit Cost</th>
        <th>Total</th>
        <th>Notes</th>
    </tr>
    </thead>
    <tbody>
    @foreach($purchases as $p)
        <tr>
            <td>{{ $p->reference_no ?: 'PO-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT) }}</td>
            <td>{{ $p->date }}</td>
            <td>{{ $p->product?->name ?? '-' }}</td>
            <td>{{ $p->supplier?->name ?? '-' }}</td>
            <td>{{ $p->qty }}</td>
            <td>{{ $p->unit_price }}</td>
            <td>{{ $p->total_price }}</td>
            <td>{{ $p->notes ?? '' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
