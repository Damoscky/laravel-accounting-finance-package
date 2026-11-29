<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class SalesByCustomerExport implements FromCollection, WithHeadings, WithMapping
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
        $rows = [];
        $name = $record->customer ? $record->customer->institution_name : "--";
        $invoiceID = $record->sales_InvoiceId;
        $salesID = $record->salesOrder ? $record->salesOrder->orderNo : "--";
        $date = $record->salesOrder ? Carbon::parse($record->salesOrder->created_at)->toDateString() : "--";

        foreach ($record->salesOrder->orderDetails as $item) {
            $rows[] = [
                $name,
                $invoiceID,
                $salesID,
                $date,
                $item->product->product_name,
                $item->productQuantity,
                $item->pricePerUnit,
                $item->estimatedPrice
            ];
        }

        return $rows;
    }


    public function headings(): array
    {
        return array(
            'Name', 'Invoice ID', 'Sales ID',
            'Date', 'Item Details', 'Quantity Sold',
            'Unit Price', 'Total Amount',
        );
    }
}
