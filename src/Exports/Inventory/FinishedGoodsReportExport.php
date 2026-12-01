<?php

namespace Damoscky\AccountingFinance\Exports\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class FinishedGoodsReportExport implements FromCollection, WithHeadings, WithMapping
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
        return $this->record;
    }

    public function map($record): array
    {
        static $counter;
        $counter ++;

        return [
            $counter,
            isset($record->product) ? $record->product->productID : "N/A",
            isset($record->product) ? $record->product->product_name : "N/A",
            isset($record->order) ? $record->order->orderNo : "N/A",
            $record->status,
            Carbon::parse($record->created_at),
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Product ID', 'Name', 'Order Number', 'Status', 'Date Created');
    }
}
