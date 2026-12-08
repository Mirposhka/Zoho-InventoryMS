<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Categories Report</title>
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
<h2>Categories Report</h2>
<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Name</th>
    </tr>
    </thead>
    <tbody>
    @foreach($categories as $c)
        <tr>
            <td>{{ $c->id }}</td>
            <td>{{ $c->name }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
