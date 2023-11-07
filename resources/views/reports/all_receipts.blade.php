<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $receipt->receiptID }}</title>
</head>
<body>
    <h1>{{ $receipt->receiptID }}</h1>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>receipt ID</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipts as $receipt)
            <tr>
                <td>{{ $receipt->id }}</td>
                <td>{{ $receipt->receiptID }}</td>
                <td>{{ isset($receipt->customer->firstname) ? $receipt->customer->firstname : "N/A" }}</td>
                <td>{{ isset($receipt->staff->firstname) ? $receipt->staff->firstname : "N/A" }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>