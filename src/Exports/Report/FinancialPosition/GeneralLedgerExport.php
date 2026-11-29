<?php

namespace Damoscky\AccountingFinance\Exports\Report\FinancialPosition;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class GeneralLedgerExport implements FromCollection, WithHeadings, WithMapping
{
    protected $response;

    public function __construct($response)
    {
        $this->response = $response;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect($this->response['trialBalance']);
    }

    public function map($account): array
    {
        return [
            $account['date'],
            $account['description'],
            $account['reference_code'],
            $account['closingDebitBalance'],
            $account['closingCreditBalance'],
            $account['totalBalance'],
        ];
    }

    public function headings(): array
    {
        return [
            'Date',
            'Description',
            'Reference No',
            'Debit Amount',
            'Credit Amount',
            'Total Balance'
        ];
    }
}
