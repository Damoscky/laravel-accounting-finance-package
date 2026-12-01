<?php

namespace Damoscky\AccountingFinance\Exports\Report\FinancialPosition;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class TrialBalanceExport implements FromCollection, WithHeadings, WithMapping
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
            $account['reference_code'],
            $account['description'],
            $account['type'],
            $account['closingDebitBalance'],
            $account['closingCreditBalance']
        ];
    }

    public function headings(): array
    {
        return [
            'Code',
            'Description',
            'Account Type',
            'Debit Balance',
            'Credit Balance'
        ];
    }
}
