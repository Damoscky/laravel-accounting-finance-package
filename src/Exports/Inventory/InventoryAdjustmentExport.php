<?php

namespace Damoscky\AccountingFinance\Exports\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class InventoryAdjustmentExport implements FromCollection, WithHeadings, WithMapping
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

        $oldValueLabel = $record->adjustment_type === 'Quantity Adjustment' ? $record->old_quantity : $record->old_value;
        $newValueLabel = $record->adjustment_type === 'Quantity Adjustment' ? $record->new_quantity : $record->new_value;

        return [
            $counter,
            isset($record->product) ? $record->product->productID : "N/A",
            isset($record->product) ? $record->product->product_name : "N/A",
            isset($record->product->category) ? $record->product->category->name : "N/A",
            isset($record->product->subcategory) ? $record->product->subcategory->name : "N/A",
            $record->adjustment_type ?? "N/A",
            $oldValueLabel ?? "N/A",
            $newValueLabel ?? "N/A",
            $record->reason ?? "N/A",
            Carbon::parse($record->created_at),
            $record->approval_status ?? "N/A",
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Product ID', 'Product Name', 'Category', 'Sub Category', 'Adjustment Type', 'Old Value', 'New Value', 'Reason', 'Date Requested', 'Approval Status');
    }
}

