<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $purchaseOrder->purchaseOrderID }}</title>
</head>
<body>
    <h1>Purchase Order: # {{ $purchaseOrder->purchaseOrderID }} </h1>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Purchase Order ID</th>
                <th>Vendor Name</th>
                <th>Staff Name</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $purchaseOrder->id }}</td>
                <td>{{ $purchaseOrder->purchaseOrderID }}</td>
                <td>{{ isset($purchaseOrder->vendor->registered_company_name) ? $purchaseOrder->vendor->registered_company_name : "N/A" }}</td>
                <td>{{ isset($purchaseOrder->issuer->firstname) ? $purchaseOrder->issuer->firstname : "N/A" }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
