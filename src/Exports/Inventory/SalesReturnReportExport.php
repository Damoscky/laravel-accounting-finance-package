<?php

namespace Damoscky\AccountingFinance\Exports\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class SalesReturnReportExport implements FromCollection, WithHeadings, WithMapping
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
        return [
            $record->id,
            $record->packingListID,
            $record->order->customer->institution_name ?? "N/A",
            $record->order->orderNo ?? "N/A",
            Carbon::parse($record->created_at) ?? "N/A",
            $record->order->orderDate ?? "N/A",
            $record->orderDue ?? "N/A",
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Packing List ID', 'Client Name', 'Order Number', 'Date Generated', 'Order Date', 'Order Due');
    }
}
