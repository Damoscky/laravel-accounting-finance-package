<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cashflow Statement</title>
</head>
<body>
    <h1>Persianas Cash Flow Statement</h1>
    <h2>FY ended {{$data['endDate']}}</h2>
    <h3>All figures in NGN</h3>

    <table style="border:1px solid black;font-size:12px;text-align: left;">
        <thead style="border:1px solid black;">
            <tr>
                <th><p>S/N</p></th>
                <th><p>Account</p></th>
                <th></th>
                <th><p>Balance</p></th>
            </tr>
        </thead>
        <tbody style="border:1px solid black;">
            <tr>
                <td><p>1</p></td>
                @foreach($data['incomeAccounts'] as $incomeAccount)
                <tr>
                    <td>{{ $incomeAccount->name }}</td>
                    <td>{{ $incomeAccount->account_number }}</td>
                    <td>{{ $incomeAccount->totalBalance }}</td>
                </tr>
                @endforeach
            </tr>
            <tr>
                <td><p>2</p></td>
                @foreach($data['expenseAccounts'] as $account)
                <tr>
                    <td>{{ $account->name }}</td>
                    <td>{{ $account->account_number }}</td>
                    <td>{{ $account->totalBalance }}</td>
                </tr>
                @endforeach
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th></th>
                <th>{{$data['netCashFlow']}}</th>
            </tr>
        </tbody>
    </table>
</body>
</html>