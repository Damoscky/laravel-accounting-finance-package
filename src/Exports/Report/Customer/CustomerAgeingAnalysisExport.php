<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class CustomerAgeingAnalysisExport implements FromCollection, WithHeadings, WithMapping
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
        $dateIssued = Carbon::parse($record->issued_date);
        $id = $record->sales_InvoiceId;
        $customerName = $record->customer ? $record->customer->institution_name : "--";
        $amountPaid = $record->amount_paid;
        $dueDate = Carbon::parse($record->due_date);
        $amountDue = $record->amount_due;
        $ageingDay = $record->ageing_days;

        return [
            $dateIssued,
            $id,
            $customerName,
            $amountPaid,
            $dueDate,
            $amountDue,
            $ageingDay
        ];
    }


    public function headings(): array
    {
        return array(
            'Date Issued', 'ID', 'Customer Name', 'Amount Paid',
            'Due Date', 'Amount Due', 'Ageing Day'
        );
    }
}
