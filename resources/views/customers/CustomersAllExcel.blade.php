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
    @foreach($customers as $c)
        <tr>
            <td>{{ $c->id }}</td>
            <td>{{ $c->name }}</td>
            <td>{{ $c->address }}</td>
            <td>{{ $c->email }}</td>
            <td>{{ $c->phone }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
