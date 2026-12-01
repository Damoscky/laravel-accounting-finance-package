<?php

namespace Damoscky\AccountingFinance\Exports\Report\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class ProductListCodeExport implements FromCollection, WithHeadings, WithMapping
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
        $code =$record->product_code;
        $description = "--";
        $category = $record->category ? $record->category->name : "--";
        $closingMethod = "--";

        return [
            $code,
            $description,
            $category,
            $closingMethod
        ];
    }


    public function headings(): array
    {
        return array(
            'Code', 'Description',  'Category', 
            'Closing Method',
        );
    }
}
