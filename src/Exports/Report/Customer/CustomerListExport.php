<?php

namespace Damoscky\AccountingFinance\Exports\Report\Customer;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class CustomerListExport implements FromCollection, WithHeadings, WithMapping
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
        $name = $record->userCustomer ? $record->userCustomer->firstname . " " . $record->userCustomer->lastname : "--";
        $companyName = $record->institution_name;
        $email = $record->email;
        $phone = $record->company_phone_no;
        $status = $record->is_active == 1 ? "Active" : "Inactive";

        return [
            $name,
            $companyName,
            $email,
            $phone,
            $status
        ];
    }


    public function headings(): array
    {
        return array(
            'Customer Name', 'Company Name',
            'Email Address', 'Phone Number',
            'Status'
        );
    }
}
