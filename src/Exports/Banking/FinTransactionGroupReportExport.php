<?php

namespace Damoscky\AccountingFinance\Exports\Banking;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class FinTransactionGroupReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected $allFinanceTransactionsGroup;

    public function __construct($allFinanceTransactionsGroup)
    {
        $this->allFinanceTransactionsGroup = $allFinanceTransactionsGroup;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {

        return $allFinanceTransactionsGroup = $this->allFinanceTransactionsGroup;
    }

    public function map($allFinanceTransactionsGroup): array
    {
        return [
            $allFinanceTransactionsGroup->id,
            $allFinanceTransactionsGroup->name,
            $allFinanceTransactionsGroup->is_draft,
            $allFinanceTransactionsGroup->is_published,
            $allFinanceTransactionsGroup->financeAccountTransactions->revenue_total,
            $allFinanceTransactionsGroup->financeAccountTransactions->expense_total,
            $allFinanceTransactionsGroup->financeAccountTransactions->totalTransaction,
            Carbon::parse($allFinanceTransactionsGroup->created_at),
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Name', 'IS Draft', 'Is Published', 'Income', 'Expense', 'Total Transaction','Created At');
    }
}
