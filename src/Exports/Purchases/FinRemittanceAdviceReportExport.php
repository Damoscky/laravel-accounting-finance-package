<?php

namespace Damoscky\AccountingFinance\Exports\Purchases;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class FinRemittanceAdviceReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected $remittance;

    public function __construct($remittance)
    {
        $this->remittance = $remittance;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {

        return $remittance = $this->remittance;
    }

    public function map($remittance): array
    {
        return [
            $remittance->id,
            $remittance->staff->firstname .' ' .$remittance->staff->lastname,
            $remittance->vendor->registered_company_name,
            $remittance->remittanceAdviceID,
            Carbon::parse($remittance->issued_date),
            $remittance->comment,
            $remittance->value,
            $remittance->balance,
            $remittance->naira_equivalent,
            Carbon::parse($remittance->created_at),
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Staff Name', 'Vendor Name','Remittance Advice ID', 'Issued Date', 'Comment', 'Value', 'Balance', 'Naira Equivalent', 'Created At');
    }
}
