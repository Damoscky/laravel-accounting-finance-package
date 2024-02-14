<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Transfer</title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <h1>Stock Transfer</h1>
    <table>
        <thead>
            <tr>
                <th>Transfer ID</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>From</th>
                <th>To</th>
                <th>Cost</th>
                <th>Date Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
                <tr>
                    <td>{{ $item->transferID }}</td>
                    <td>{{ $item->product->product_name ?? "N/A" }}</td>
                    <td>{{ $item->quantity ?? "N/A" }}</td>
                    <td>{{ $item->fromDepartment->name ?? "N/A" }}</td>
                    <td>{{ $item->toDepartment->name ?? "N/A" }}</td>
                    <td>{{ $item->cost ?? "N/A" }}</td>
                    <td>{{ $item->created_at ?? "N/A" }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>