<?php

namespace Damoscky\AccountingFinance\Exports\Report\Purchase;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class VendorLedgerExport implements FromCollection, WithHeadings, WithMapping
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
        $vendorName = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->business_name : "--";
        $vendorID = $record->paymentAdvice->vendor ? $record->paymentAdvice->vendor->vendorID : "--";
        $id = $record->paymentAdvice ? $record->paymentAdvice->remittance_adviceId : "--";
        $dateIssued = $record->paymentAdvice ? Carbon::parse($record->paymentAdvice->issued_date) : "--";
        $dueDate = "--";
        $invoiceAmount = $record->invoice_amount;
        $paymentDate = "--";

        return [
            $vendorName,
            $vendorID,
            $id,
            $dateIssued,
            $dueDate,
            $invoiceAmount,
            $paymentDate
        ];
    }


    public function headings(): array
    {
        return array(
            'Vendor Name', 'Vendor ID', 'ID', 'Date Issued', 'Due Date',
            'Invoice Amount', 'Payment Date'
        );
    }
}
