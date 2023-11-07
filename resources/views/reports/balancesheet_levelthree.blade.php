@extends('layouts.reportapp')

@section('content')
    <div class="container-fluid">
        <h1>Balance Sheet Report</h1>
        <h2>Persianas Retail Limited</h2>
        <h4>All figures in NGN</h4>

        <br><br>

        <div>
            <strong>Start Date:</strong> {{ $data['date']['start_date'] }}<br>
            <strong>End Date:</strong> {{ $data['date']['end_date'] }}<br>
            <strong>Account Type:</strong> {{ $data['accountType']['name'] }}<br>
            <strong>Account Category:</strong> {{ $data['accountCategory']['name'] }}<br>
            <strong>Account Sub Category:</strong> {{ $data['accountSubCategory']['name'] }}<br>
            <strong>Account:</strong> {{ $data['accountName'] }}<br>
            <strong>Opening Balance:</strong>N 
            @if (!empty($data['openingBalance']))
                {{ number_format($data['openingBalance'], 2) }}
            @else
                0.00
            @endif
            <br>
            <strong>Closing Balance:</strong>N 
            @if (!empty($data['closingBalance']))
                {{ number_format($data['closingBalance'], 2) }}
            @else
                0.00
            @endif
            <br>
            <strong>Movement:</strong>N 
            @if (!empty($data['movement']))
                {{ number_format($data['movement'], 2) }}
            @else
                0.00
            @endif
        </div>
    </div>
@endsection
