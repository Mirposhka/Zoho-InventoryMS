<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>SKU</th>
        <th>Name</th>
        <th>Category</th>
        <th>Price</th>
        <th>Quantity</th>
        <th>Unit</th>
        <th>Reorder Level</th>
        <th>Stock Value</th>
    </tr>
    </thead>
    <tbody>
    @foreach($products as $p)
        <tr>
            <td>{{ $p->id }}</td>
            <td>{{ $p->sku ?? '' }}</td>
            <td>{{ $p->name }}</td>
            <td>{{ $p->category?->name ?? '-' }}</td>
            <td>{{ $p->price }}</td>
            <td>{{ $p->qty }}</td>
            <td>{{ $p->unit ?: 'pcs' }}</td>
            <td>{{ $p->reorder_level ?? 5 }}</td>
            <td>{{ (int) $p->price * (int) $p->qty }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
