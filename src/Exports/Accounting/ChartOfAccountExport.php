<?php

namespace Damoscky\AccountingFinance\Exports\Accounting;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class ChartOfAccountExport implements FromCollection, WithHeadings, WithMapping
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
        static $counter = 0;
        $counter++;

        return [
            $counter,
            $record->account_number,
            $record->name,
            $record->accountCategory->name,
            $record->subCategory->name,
            $record->description ?? "N/A",
            $record->previous_year_balance ?? 0.00,
            $record->current_year_balance ?? 0.00,
            Carbon::parse($record->created_at),
        ];
    }

    public function headings(): array
    {
        return array(
            'ID', 
            'Account Number', 
            'Account Name', 
            'Account Category', 
            'Sub Category', 
            'Description', 
            'PY', 
            'CY', 
            'Created At'
        );
    }
}
