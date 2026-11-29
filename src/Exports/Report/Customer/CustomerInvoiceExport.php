<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class CustomerInvoiceExport implements FromCollection, WithHeadings, WithMapping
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
        $salesOrderID = $record->salesOrder ? $record->salesOrder->orderNo : "--";
        $customerName = $record->customer ? $record->customer->institution_name : "--";
        $invoiceAmount = $record->total_amount;
        $dueDate = Carbon::parse($record->due_date);
        $amountPaid = $record->amount_paid;
        $amountDue = $record->amount_due;

        return [
            $dateIssued,
            $id,
            $salesOrderID,
            $customerName,
            $invoiceAmount,
            $dueDate,
            $amountPaid,
            $amountDue
        ];
    }


    public function headings(): array
    {
        return array(
            'Date Issued', 'ID', 'Sales Order ID',
            'Customer Name', 'Invoice Amount',
            'Due Date', 'Amount Paid', 'Amount Due'
        );
    }
}
