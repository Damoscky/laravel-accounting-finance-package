<?php

namespace Damoscky\AccountingFinance\Exports\Template;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
// use 
class FinanceTransactionTemplate implements FromCollection, WithHeadings
{
    use Exportable;
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect([
            [
                'transaction_date' => '20/03/2023',
                'main_account_id' => '40010001',
                'to_account_id' => '40010001',
                'profit_center_id' => '1',
                'transactionID' => 'trx-1311080',
                'referenceID' => 'Ref-123456789',
                'description' => 'transaction description',
                'amount' => '100000',
                'type' => 'Credit',
                'mode_of_payment' => 'Transfer',
            ]
        ]);
    }

    public function headings(): array
    {
        return array('Transaction Date', 'Main Account Number', 'Account Number', 'Profit Center ID', 'Trnsaction ID', 'Reference ID', 'Description', 'Amount', 'Type', 'Mode of Payment');
    }
}
