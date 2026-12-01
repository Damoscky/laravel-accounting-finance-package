<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class CustomerBalanceSummaryExport implements FromCollection, WithHeadings, WithMapping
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
        return $record = $this->record;
    }

    public function map($record): array
    {
        $id = $record->sales_InvoiceId;
        $companyName = $record->customer ? $record->customer->institution_name : "--";
        $totalOutstanding = $record->total_outstanding;
        $overDue = $record->amount_due;
        $dueDate = "--";

        return [
            $id,
            $companyName,
            $totalOutstanding,
            $overDue,
            $dueDate
        ];
    }

    public function headings(): array
    {
        return array(
            'ID', 'Customer Name',
            'Total Outstanding', 'Overdue Amount',
            'Due Date'
        );
    }
}
