<?php

namespace Damoscky\AccountingFinance\Exports\Report\FinancialPosition;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class ProfitAndLossByLocationExport implements FromCollection, WithHeadings, WithMapping
{

    protected $data;
    protected $sn = 0; // Initialize the serial number counter

    public function __construct($data)
    {
        $this->data = $data;
    }


    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return $data = $this->data;
    }

    public function map($data): array
    {
        foreach ($data->accountEntries as $item) {
            $ID = $item->profitCenter ? $item->profitCenter->sectionID : "--";
            $profitCenter = $item->profitCenter ? $item->profitCenter->name : "--";
            $revenue = $data['totalRevenueCY'];
            $cogs = $data['totalCostOfSalesCY'];
            $grossProfit = $data['totalGrossProfitCY'];
            $operatingExpenses = $data['totalOperatingExpenseCY'];
            $operatingProfit = $data['totalOperatingProfitCY'];
            $nonOperatingIncomeOrExpenses = $data['totalRevenueCY'];
            $nerProfit = $data['totalRevenueCY'];
        }

        return [
            $ID,
            $profitCenter,
            $revenue,
            $cogs,
            $grossProfit,
            $operatingExpenses,
            $operatingProfit,
            $nonOperatingIncomeOrExpenses,
            $nerProfit
        ];
    }


    public function headings(): array
    {
        return array(
            'ID', 'Profit Center', 'Revenue',
            'COGS', 'Gross Profit', 'Operating Expenses',
            'Operating Profit', 'Non-Operating Income/Expenses', 'Net Profit'
        );
    }
}
