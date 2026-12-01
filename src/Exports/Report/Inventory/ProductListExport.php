<?php

namespace Damoscky\AccountingFinance\Exports\Report\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class ProductListExport implements FromCollection, WithHeadings, WithMapping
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
        $productName = $record->product_name;
        $productID = $record->productID;
        $unitPrice = $record->cost_price;
        $availableStock = $record->available_quantity;
        $minimumStockLevel = $record->reorder_level;
        $reorderQuantity = "--";

        return [
            $productName,
            $productID,
            $unitPrice,
            $availableStock,
            $minimumStockLevel,
            $reorderQuantity
        ];
    }


    public function headings(): array
    {
        return array(
            'Product Name', 'Product ID', 'Unit Price',
            'Available Stock', 'Minimum Stock Level', 'Reorder Quantity',
        );
    }
}
