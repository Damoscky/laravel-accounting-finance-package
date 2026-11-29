<?php

namespace Damoscky\AccountingFinance\Budget\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;

class BudgetReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected $records;

    public function __construct($records)
    {
        $this->records = $records;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {

        return $records = $this->records;
    }

    public function map($records): array
    {
        return [
            $records->cat_name,
            $records->id,
            $records->ProcurementBudgetRequests->sum('amount'),
            $records->ProcurementBudgetRequests[0]->date_opp,
            $records->description,
            $records->ProcurementBudgetRequests->sum('budget'),
            $records->ProcurementBudgetRequests->sum('variance'),
            Carbon::parse($records->created_at),
        ];
    }


    public function headings(): array
    {
        return [
            'Category Name',
            'Budget ID',
            'Item Name',
            'Amount',
            'Date Proposed Purchased',
            'Description',
            'Budget',
            'Variance',
            'Created At',
        ];
    }
}
