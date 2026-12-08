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
            <td>{{ $m->qty_change }}</td>
            <td>{{ $m->qty_before }}</td>
            <td>{{ $m->qty_after }}</td>
            <td>{{ $m->reason ?: '-' }}</td>
            <td>{{ $m->user?->name ?? 'System' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
