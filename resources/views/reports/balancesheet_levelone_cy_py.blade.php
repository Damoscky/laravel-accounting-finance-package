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
                <th>Account Type</th>
                <th><div class="float-end">CY</div></th>
                <th><div class="float-end">PY</div></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $accountType)
                <tr>
                    <td>{{ $accountType['name'] }}</td>
                    <td class="text-right"><div class="float-end">N {{ number_format($accountType['totalCyBalance'], 2) }}</div></td> <!-- CY BALANCE -->
                    <td class="text-right"><div class="float-end">N {{ number_format($accountType['totalPyBalance'], 2) }}</div></td> <!-- PY BALANCE -->
                </tr>
                @foreach ($accountType['accountCategories'] as $accountCategory)
                    <tr>
                        <td style="padding-left: 20px;">{{ $accountCategory['name'] }}</td>
                        <td class="text-right"><div class="float-end">N {{ number_format($accountCategory['totalCyBalance'], 2) }}</div></td> <!-- CY BALANCE -->
                        <td class="text-right"><div class="float-end">N {{ number_format($accountCategory['totalPyBalance'], 2) }}</div></td> <!-- PY BALANCE -->
                    </tr>
                    @foreach ($accountCategory['accountSubCategories'] as $accountSubCategory)
                        <tr>
                            <td style="padding-left: 40px;">{{ $accountSubCategory['name'] }}</td>
                            <td class="text-right"><div class="float-end">N {{ number_format($accountSubCategory['cyBalance'], 2) }}</div></td> <!-- CY BALANCE -->
                            <td class="text-right"><div class="float-end">N {{ number_format($accountSubCategory['pyBalance'], 2) }}</div></td> <!-- PY BALANCE -->
                        </tr>
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>
@endsection
