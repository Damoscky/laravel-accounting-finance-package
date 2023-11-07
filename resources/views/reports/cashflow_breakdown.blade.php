<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cashflow Statement</title>
</head>
<body>
    <h1>Persianas Cash Flow Statement</h1>
    <h2>FY ended {{ $data['endDate'] }}</h2>
    <h3>All figures in NGN</h3>

    <div>
        <p>Account Name: {{ $data['account']->name }}</p>
        <p>Account Number: {{ $data['account']->account_number }}</p>
        <p>Total Balance: {{ $data['account']->totalBalance }}</p>
    </div>

    <table style="border: 1px solid black; font-size: 12px; text-align: left;">
        <thead style="border: 1px solid black;">
            <tr>
                <th><p>S/N</p></th>
                <th>Date</th>
                <th>Debit</th>
                <th>Credit</th>
            </tr>
        </thead>
        <tbody style="border: 1px solid black;">
            @php
                $serialNumber = 1;
                $totalDebit = 0;
                $totalCredit = 0;
            @endphp
            @foreach($data['account']->accountEntries as $entry)
                <tr>
                    <td>{{ $serialNumber++ }}</td>
                    <td>{{ $entry->date }}</td>
                    <td style="border: 1px solid black;">
                        @if ($entry->debit_amount !== null)
                            {{ $entry->debit_amount }}
                            @php
                                $totalDebit += $entry->debit_amount;
                            @endphp
                        @endif
                    </td>
                    <td style="border: 1px solid black;">
                        @if ($entry->credit_amount !== null)
                            {{ $entry->credit_amount }}
                            @php
                                $totalCredit += $entry->credit_amount;
                            @endphp
                        @endif
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2" style="border: 1px solid black;"><strong>Subtotal</strong></td>
                <td style="border: 1px solid black;"><strong>{{ $totalDebit }}</strong></td>
                <td style="border: 1px solid black;"><strong>{{ $totalCredit }}</strong></td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black;"><strong>Net Total</strong></td>
                <td style="border: 1px solid black;"><strong>{{ $totalCredit - $totalDebit }}</strong></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
