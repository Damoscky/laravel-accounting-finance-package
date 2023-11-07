@extends('layouts.reportapp')

@section('content')
    <div class="container-fluid">
        <h1>Balance Sheet Report</h1>
        <h2>Persianas Retail Limited</h2>
        <h3>Run At Date:{{ $runAt }}</h3>
        <h4>All figures in NGN</h4>

        <table class="table table-bordered">
            <tbody>
                @foreach ($data as $accountType)
                    <tr>
                        <td colspan="2">{{ $accountType['name'] }}</td>
                    </tr>
                    @foreach ($accountType['accountCategories'] as $accountCategory)
                        <tr class="bg-light">
                            <td>{{ $accountCategory['name'] }}</td>
                            <td class="text-right"><div class="float-end">N {{ number_format($accountCategory['totalBalance'], 2) }}</div></td>
                        </tr>
                        @foreach ($accountCategory['accounts'] as $account)
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;{{ $account['name'] }}</td>
                                <td class="text-right"><div class="float-end">N {{ number_format($account['totalBalance'], 2) }}</div></td>
                            </tr>
                        @endforeach
                    @endforeach
                    <tr class="bg-secondary text-light">
                        <td>Total {{ $accountType['name'] }}</td>
                        <td class="text-right"><div class="float-end">N {{ number_format($accountType['totalBalance'], 2) }}</div></td>
                    </tr>
                    <tr>
                        <td colspan="2">&nbsp;</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection