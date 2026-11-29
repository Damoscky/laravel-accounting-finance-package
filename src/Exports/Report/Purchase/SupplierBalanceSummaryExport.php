<?php

namespace Damoscky\AccountingFinance\Exports\Report\Purchase;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class SupplierBalanceSummaryExport implements FromCollection, WithHeadings, WithMapping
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
        $id = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->vendorID : "--";
        $companyName = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->business_name : "--";
        $totalOutstanding = is_array($record->amount_to_be_paid) ? array_sum($record->amount_to_be_paid) : $record->amount_to_be_paid;
        $overDue = is_array($record->amount_due) ? array_sum($record->amount_due) : $record->amount_due;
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
