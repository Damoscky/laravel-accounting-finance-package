@extends('layouts.reportapp')

@section('content')
    <div class="container-fluid">
        <h1>Balance Sheet Report</h1>
        <h2>Persianas Retail Limited</h2>
        <h3>Run At Date: {{ $data['date']['startDateCY'] }} to {{ $data['date']['endDateCY'] }}</h3>
        <h4>All figures in NGN</h4>

        <table class="table table-bordered">
            <tbody>
                <tr>
                    <td>Account ID</td>
                    <td>{{ $data['accountNumber'] }}</td>
                </tr>
                <tr>
                    <td>Account Name</td>
                    <td>{{ $data['accountName'] }}</td>
                </tr>
                <tr>
                    <td>Account Type</td>
                    <td>{{ $data['accountType']['name'] }}</td>
                </tr>
                <tr>
                    <td>Account Category</td>
                    <td>{{ $data['accountCategory']['name'] }}</td>
                </tr>
                <tr>
                    <td>Account Sub-Category</td>
                    <td>{{ $data['accountSubCategory']['name'] }}</td>
                </tr>
                <tr>
                    <td>Opening Balance</td>
                    <td><div class="float-end">N {{ number_format($data['cYopeningBalance'], 2) }}</div></td>
                </tr>
                <tr>
                    <td>Closing Balance</td>
                    <td><div class="float-end">N {{ number_format($data['cYclosingBalance'], 2) }}</div></td>
                </tr>
                <tr>
                    <td>Movement</td>
                    <td><div class="float-end">N {{ number_format($data['cYmovement'], 2) }}</div></td>
                </tr>
                <tr>
                    <td>Total Entries</td>
                    <td>{{ count($data['entries']) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Description</th>
                    <th><div class="float-end">Debit</div></th>
                    <th><div class="float-end">Credit</div></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['entries'] as $entry)
                    <tr>
                        <td>{{ $entry['date'] }}</td>
                        <td>{{ $entry['reference'] }}</td>
                        <td>{{ $entry['description'] }}</td>
                        <td><div class="float-end">N {{ number_format($entry['debit_amount'], 2) }}</div></td>
                        <td><div class="float-end">N {{ number_format($entry['credit_amount'], 2) }}</div></td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3" class="text-right">Total</td>
                    <td><div class="float-end">N {{ number_format($data['totalDebit'], 2) }}</div></td>
                    <td><div class="float-end">N {{ number_format($data['totalCredit'], 2) }}</div></td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
