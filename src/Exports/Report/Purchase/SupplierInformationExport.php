<?php

namespace Damoscky\AccountingFinance\Exports\Report\Purchase;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class SupplierInformationExport implements FromCollection, WithHeadings, WithMapping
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
        $vendroName = $record->business_name;
        $vendorID = $record->vendorID;
        $contactPerson = $record->contact ? $record->contact->account_manager_name : "--";
        $emailAddress = $record->email;
        $phoneNumber = $record->contact ? $record->contact->phone_number : "--";
        $address = $record->company ? $record->company->address : "--";

        return [
            $vendroName,
            $vendorID,
            $contactPerson,
            $emailAddress,
            $phoneNumber,
            $address
        ];
    }


    public function headings(): array
    {
        return array(
            'Vendor Name', 'Vendor ID', 'Contact Person',
            'Email Address', 'Phone Number', 'Address'
        );
    }
}
