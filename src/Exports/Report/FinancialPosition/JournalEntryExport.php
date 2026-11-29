<?php

namespace Damoscky\AccountingFinance\Exports\Report\FinancialPosition;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class JournalEntryExport implements FromCollection, WithHeadings, WithMapping
{

    protected $record;
    protected $sn = 0; // Initialize the serial number counter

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
        $this->sn++; // Increment the serial number counter

        $SN = $this->sn;
        $tranNarration = $record->journalEntry ? $record->journalEntry->info : "--";
        $gLAccount = $record->type ? $record->type : "--";
        $debit = $record->debit_amount;
        $credit = $record->credit_amount;

        return [
            $SN,
            $tranNarration,
            $gLAccount,
            $debit,
            $credit
        ];
    }


    public function headings(): array
    {
        return array(
            'S/N', 'Transaction Narration', 'GL Account',
            'Debit', 'Credit'
        );
    }
}
