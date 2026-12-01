<?php

namespace Damoscky\AccountingFinance\Exports\Report\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class InventoryActivityExport implements FromCollection, WithHeadings, WithMapping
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
        $date =Carbon::parse($record->created_at);
        $description = "--";
        $closingMethod = "--";
        $cost = $record->cost_price;

        return [
            $date,
            $description,
            $closingMethod,
            $cost
        ];
    }


    public function headings(): array
    {
        return array(
            'Date', 'Description', 'Closing Method',
            'Cost'
        );
    }
}
