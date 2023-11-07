@extends('layouts.reportapp')

@section('content')
    <div class="container-fluid">
        <h1>Profit & Loss Report</h1>
        <h2>Persianas Retail Limited</h2>
        <h4>All figures in NGN</h4>

        {{-- Display sales data --}}
        <h3>{{ $data['today'] }}</h3>
        
        <table class="table table-bordered">
            <thead>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td><div class="float-end">PY</div></td>
                    <td><div class="float-end">CY</div></td>
                </tr>
            </thead>
            <tbody>
                <br>
                @if (!empty($data['totalSalesCY']))
                    <h3>Sales</h3>
                   @foreach ($data['totalSalesCY'] as $itemCY)
                        @php
                            $itemPY = array_first($data['totalSalesPY'], function ($value) use ($itemCY) {
                                return $value['id'] === $itemCY['id'];
                            });
                        @endphp
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;{{ $itemCY['name'] }}</td>
                            <td></td>
                            <td></td>
                            <td><div class="float-end">N {{ number_format($itemPY['total_sales'], 2) }}</div></td>
                            <td><div class="float-end">N {{ number_format($itemCY['total_sales'], 2) }}</div></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>Total for Sales</td>
                        <td></td>
                        <td></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForSalesPY'], 2) }}</div></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForSalesCY'], 2) }}</div></td>
                    </tr>
        
                @endif
                
                
                @if (!empty($data['totalCostOfSalesCY']))
                    <h3>Cost of Sales</h3>
                   @foreach ($data['totalCostOfSalesCY'] as $itemCY)
                        @php
                            $itemPY = array_first($data['totalCostOfSalesPY'], function ($value) use ($itemCY) {
                                return $value['id'] === $itemCY['id'];
                            });
                        @endphp
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;{{ $itemCY['name'] }}</td>
                            <td></td>
                            <td></td>
                            <td><div class="float-end">N {{ number_format($itemPY['total_cost_of_sales'], 2) }}</div></td>
                            <td><div class="float-end">N {{ number_format($itemCY['total_cost_of_sales'], 2) }}</div></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>Total for Sales</td>
                        <td></td>
                        <td></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForCostOfSalesPY'], 2) }}</div></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForCostOfSalesCY'], 2) }}</div></td>
                    </tr>
        
                @endif
                
                <tr>
                    <td>Gross Profit</td>
                    <td></td>
                    <td></td>
                    <td><div class="float-end">N {{ number_format($data['grossProfitPY'], 2) }}</div></td>
                    <td><div class="float-end">N {{ number_format($data['grossProfitCY'], 2) }}</div></td>
                </tr>
                
                
                
                
                @if (!empty($data['otherIncomeCY']))
                    <h3>Other Income</h3>
                   @foreach ($data['otherIncomeCY'] as $itemCY)
                        @php
                            $itemPY = array_first($data['otherIncomePY'], function ($value) use ($itemCY) {
                                return $value['id'] === $itemCY['id'];
                            });
                        @endphp
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;{{ $itemCY['name'] }}</td>
                            <td></td>
                            <td></td>
                            <td><div class="float-end">N {{ number_format($itemPY['total_other_income'], 2) }}</div></td>
                            <td><div class="float-end">N {{ number_format($itemCY['total_other_income'], 2) }}</div></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>Total for Other Income</td>
                        <td></td>
                        <td></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForOtherIncomePY'], 2) }}</div></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForOtherIncomeCY'], 2) }}</div></td>
                    </tr>
        
                @endif
                
                
                @if (!empty($data['totalOperatingExpenseCY']))
                    <h3>Total for Expense</h3>
                   @foreach ($data['totalOperatingExpenseCY'] as $itemCY)
                        @php
                            $itemPY = array_first($data['totalOperatingExpensePY'], function ($value) use ($itemCY) {
                                return $value['id'] === $itemCY['id'];
                            });
                        @endphp
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;{{ $itemCY['name'] }}</td>
                            <td></td>
                            <td></td>
                            <td><div class="float-end">N {{ number_format($itemPY['total_operating_expenses'], 2) }}</div></td>
                            <td><div class="float-end">N {{ number_format($itemCY['total_operating_expenses'], 2) }}</div></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>Total for Expense</td>
                        <td></td>
                        <td></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForOperatingExpensePY'], 2) }}</div></td>
                        <td><div class="float-end">N {{ number_format($data['totalSumForOperatingExpenseCY'], 2) }}</div></td>
                    </tr>
        
                @endif
                
                <tr>
                    <td>Net Profit Or Loss Before Tax</td>
                    <td></td>
                    <td></td>
                    <td><div class="float-end">N {{ number_format($data['netProfitBeforeTaxPY'], 2) }}</div></td>
                    <td><div class="float-end">N {{ number_format($data['netProfitBeforeTaxCY'], 2) }}</div></td>
                </tr>
                
                <tr>
                    <td>Income Tax</td>
                    <td></td>
                    <td></td>
                    <td><div class="float-end">N {{ number_format($data['totalSumForIncomeTaxExpensePY'], 2) }}</div></td>
                    <td><div class="float-end">N {{ number_format($data['totalSumForIncomeTaxExpenseCY'], 2) }}</div></td>
                </tr>
                
                <tr>
                    <td>Net Profit Or Loss After Tax</td>
                    <td></td>
                    <td></td>
                    <td><div class="float-end">N {{ number_format($data['netProfitOrLossPY'], 2) }}</div></td>
                    <td><div class="float-end">N {{ number_format($data['netProfitOrLossCY'], 2) }}</div></td>
                </tr>
            
            </tbody>
        </table>
    </div>
@endsection
