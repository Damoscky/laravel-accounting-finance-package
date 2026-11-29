<?php

namespace Damoscky\AccountingFinance\Exports\Sales;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class ReportExport implements FromCollection, WithHeadings, WithMapping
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
            $record->productID,
            $record->product_name,
            isset($record->sector) ? $record->sector->name : "N/A",
            isset($record->category) ? $record->category->name : "N/A",
            isset($record->subcategory) ? $record->subcategory->name : "N/A",
            $record->product->unit_of_measurement,
            $record->product->weight,
            $record->product->location,
            $record->initial_quantity,
            $record->available_quantity,
            $record->initial_balance,
            $record->available_balance,
            $record->product->status,
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Product ID', 'Name', 'Sector', 'Category', 'Sub Category', 'Unit of Measurement', 'Weight', 'Location', 'Initial Quantity', 'Available Quantity', 'Opening Balance', 'Current Value', 'Status');
    }
}
