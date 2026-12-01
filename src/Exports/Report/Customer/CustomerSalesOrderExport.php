<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class CustomerSalesOrderExport implements FromCollection, WithHeadings, WithMapping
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
        $orderID = $record->orderNo;
        $customerName = $record->customer ? $record->customer->institution_name : "--";
        $dateCreate = Carbon::parse($record->orderDate);
        $dueDate = Carbon::parse($record->orderDue);
        $amount = $record->totalPrice;
        $status = $record->status;

        return [
            $orderID,
            $customerName,
            $dateCreate,
            $dueDate,
            $amount,
            $status
        ];
    }


    public function headings(): array
    {
        return array(
            'Sales Order ID', 'Customer Name',
            'Date Created', 'Due Date',
            'Sales Order Amount', 'Status'
        );
    }
}
