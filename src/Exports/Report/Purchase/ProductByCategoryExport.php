<?php

namespace Damoscky\AccountingFinance\Exports\Report\Purchase;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class ProductByCategoryExport implements FromCollection, WithHeadings, WithMapping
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
        $productCategory = $record->category;
        $productName = $record->product_name;
        $productID = $record->ecommerceproduct ? $record->ecommerceproduct->product_code : "--";
        $qtyPurchased = $record->quantity_ordered;
        $unitPrice = $record->unit_price;
        $totlaAmountPurchased = $record->ecommerceorder ? $record->ecommerceorder->total_price : "--";

        return [
            $productCategory,
            $productName,
            $productID,
            $qtyPurchased,
            $unitPrice,
            $totlaAmountPurchased
        ];
    }


    public function headings(): array
    {
        return array(
            'Product Category', 'Product Name', 'Product ID', 'Quantity Purchased',
            'Unit Price', 'Total Purchase Amount'
        );
    }
}
