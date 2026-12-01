<?php

namespace Damoscky\AccountingFinance\Exports\Purchases;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class PurchaseVendorReportExport implements FromCollection, WithHeadings, WithMapping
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
            $record->business_name,
            $record->email,
            $record->vendorID,
            $record->status,
            Carbon::parse($record->created_at),
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Business Name', 'Email', 'vendorID', 'Status', 'Date Created');
    }
}
