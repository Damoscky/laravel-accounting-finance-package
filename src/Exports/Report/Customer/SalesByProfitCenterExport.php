<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class SalesByProfitCenterExport implements FromCollection, WithHeadings, WithMapping
{
    protected $record;

    public function __construct($record)
    {
        $this->record = $record;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect($this->record);
    }

    public function map($record): array
    {
        // Extract relevant data for each profit center
        return [
            $record[0]['profit_center_name'],
            $record[0]['profit_center_id'],
            $this->getValueByKey($record, 'sales'),
            $this->getValueByKey($record, 'cost-of-sales'),
            $this->getValueByKey($record, 'gross-profit'),
            $this->calculateGrossProfitMargin($record),
            $this->getValueByKey($record, 'operating-expenses'),
            $this->getValueByKey($record, 'profit-loss-before-tax')
        ];
    }

    private function getValueByKey($record, $key)
    {
        foreach ($record as $item) {
            if ($item['key'] === $key) {
                return $item['total'];
            }
        }
        return 0;
    }

    private function calculateGrossProfitMargin($record)
    {
        $revenue = $this->getValueByKey($record, 'sales');
        $grossProfit = $this->getValueByKey($record, 'gross-profit');
        return $revenue != 0 ? round(($grossProfit / $revenue) * 100, 2) . '%' : '0%';
    }

    public function headings(): array
    {
        return [
            'Profit Center Name',
            'Profit Center ID',
            'Total Sales Revenue',
            'Cost of Goods Sold',
            'Gross Profit',
            'Gross Profit Margin',
            'Operating Expense',
            'Net Profit'
        ];
    }
}
