@extends('layouts.reportapp')

@section('content')
    <div class="container-fluid">
        <h1>Persianas Trial Balance Report</h1>
        <h2>Persianas Retail Limited</h2>
        <h4>All figures in NGN</h4>

        <table class="table table-bordered" style="border: 1px solid black; font-size: 12px; text-align: left;">
            <thead style="border: 1px solid black;">
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Debit Amount</th>
                    <th>Credit Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['trialBalance'] as $entry)
                    <tr>
                        <td>{{ $entry['name'] }}</td>
                        <td>{{ $entry['category'] }}</td>
                        <td>
                            @if ($entry['debit_amount'] !== "")
                                N {{ number_format($entry['debit_amount'], 2) }}
                            @endif
                        </td>

                        <td>
                            @if ($entry['credit_amount'] !== "")
                                N {{ number_format($entry['credit_amount'], 2) }}
                            @endif
                        </td>

                      
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"></td>
                    <td>N {{ number_format($data['totalDebit'], 2) }}</td>
                    <td>N {{ number_format($data['totalCredit'], 2) }}</td>
                </tr>
                
                <tr>
                    <td colspan="4">Net Profit/Loss After Tax</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
