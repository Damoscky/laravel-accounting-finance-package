<?php

namespace Damoscky\AccountingFinance\Exports\InventoryAdjustmentApproval;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class PackagingExport implements FromCollection, WithHeadings, WithMapping
{

    protected $record;
    protected $sn = 0; // Initialize the serial number counter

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
        $ID = $record->adjustmentID;
        $date = Carbon::parse($record->created_at);
        $itemName = $record->product ? $record->product->product_name : "--";
        $adjustmentType = $record->adjustment_type;
        $quantity = $record->new_quantity;
        $dateRequested = Carbon::parse($record->created_at);
        $status = $record->approval_status;

        return [
            $ID,
            $date,
            $itemName,
            $adjustmentType,
            $quantity,
            $dateRequested,
            $status
        ];
    }


    public function headings(): array
    {
        return array(
            'ID', 'Date', 'Item Name', 'Adjustment Type',
            'Quantity', 'Date Requested', 'Status'
        );
    }
}
