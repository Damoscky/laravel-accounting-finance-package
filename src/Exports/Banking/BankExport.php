<?php

namespace Damoscky\AccountingFinance\Exports\Banking;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class BankExport implements FromCollection, WithHeadings, WithMapping
{
    protected $records;

    public function __construct($records)
    {
        $this->records = $records;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {

        return $this->records;
    }

    public function map($records): array
    {
        static $counter = 0;
        $counter++;

        return [
            $counter,
            $records->account_number,
            $records->account_name,
            $records->bank_name,
            $records->currency,
            number_format($records->opening_balance, 2),
            Carbon::parse($records->opening_balance_date),
            Carbon::parse($records->created_at),
        ];
    }

    public function headings(): array
    {
        return array(
            'ID', 
            'Account Number', 
            'Account Name', 
            'Bank Name', 
            'Currency', 
            'Opening Balance', 
            'Opening Balance Date',
            'Created At'
        );
    }
}
