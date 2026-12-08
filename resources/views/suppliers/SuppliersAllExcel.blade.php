<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Address</th>
        <th>Email</th>
        <th>Phone</th>
    </tr>
    </thead>
    <tbody>
    @foreach($suppliers as $s)
        <tr>
            <td>{{ $s->id }}</td>
            <td>{{ $s->name }}</td>
            <td>{{ $s->address }}</td>
            <td>{{ $s->email }}</td>
            <td>{{ $s->phone }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
