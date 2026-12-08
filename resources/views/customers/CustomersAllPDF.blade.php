<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customers Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        thead th { background-color: #0f766e; color: #ffffff; font-weight: bold; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
    </style>
</head>
<body>
<h2>Customers Report</h2>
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
</body>
</html>
