@extends('layouts.reportapp')

@section('content')
<div class="container-fluid">
    <h1>Balance Sheet Report</h1>
    <h2>Persianas Retail Limited</h2>
    <h3>Run At Date: {{ $runAt }}</h3>
    <h4>All figures in NGN</h4>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Account SubCategory</th>
                <th><div class="float-end">CY</div></th>
                <th><div class="float-end">PY</div></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $accountSubCategory)
                <tr>
                    <td>{{ $accountSubCategory['name'] }}</td>
                    <td class="text-right"><div class="float-end">N {{ number_format($accountSubCategory['totalCyBalance'], 2) }}</div></td>
                    <td class="text-right"><div class="float-end">N {{ number_format($accountSubCategory['totalPyBalance'], 2) }}</div></td>
                </tr>
                @foreach ($accountSubCategory['accounts'] as $account)
                    <tr>
                        <td style="padding-left: 20px;">{{ $account['name'] }}</td>
                        <td class="text-right"><div class="float-end">N {{ number_format($account['totalCyBalance'], 2) }}</div></td>
                        <td class="text-right"><div class="float-end">N {{ number_format($account['totalPyBalance'], 2) }}</div></td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>
@endsection
