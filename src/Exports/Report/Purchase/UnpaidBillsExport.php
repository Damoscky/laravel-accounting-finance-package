<?php

namespace Damoscky\AccountingFinance\Exports\Report\Purchase;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class UnpaidBillsExport implements FromCollection, WithHeadings, WithMapping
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
        $dateIssued = $record->paymentAdvice ? Carbon::parse($record->paymentAdvice->issued_date) : "--";
        $id = $record->paymentAdvice ? $record->paymentAdvice->remittance_adviceId : "--";
        $salesOrderID = "--";
        $customerName = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->business_name : "--";
        $vendorID = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->vendorID : "--";
        $invoiceAmount = $record->invoice_amount;
        $dueDate = "--";
        $amountPaid = $record->paymentAdvice ? $record->paymentAdvice->value : "--";
        $amountDue = $record->amount_due;

        return [
            $dateIssued,
            $id,
            $salesOrderID,
            $customerName,
            $vendorID,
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
            'Customer Name', 'Vendor ID', 'Invoice Amount',
            'Due Date', 'Amount Paid', 'Amount Due'
        );
    }
}
