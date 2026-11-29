<?php

namespace Damoscky\AccountingFinance\Exports\Accounting;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class JournalEntryExport implements FromCollection, WithHeadings, WithMapping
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
        static $counter = 0;
        $counter++;

        return [
            $counter,
            $record->company->name,
            $record->journalEntrySettings->is_reoccuring == 1 ? "Yes" : "No",
            $record->journalEntrySettings->reoccurring_option,
            $record->journalEntrySettings->reoccurring_figure,
            $record->journalEntrySettings->reoccurring_period,
            Carbon::parse($record->journalEntrySettings->reoccurring_start_date),
            Carbon::parse($record->journalEntrySettings->reoccurring_schedule_date),
            Carbon::parse($record->journalEntrySettings->reoccurring_due_date),
            $record->journalEntrySettings->is_draft == 1 ? "Yes" : "No",
            $record->journalEntrySettings->is_published == 1 ? "Yes" : "No",
            Carbon::parse($record->created_at),
        ];
    }

    public function headings(): array
    {
        return array(
            'ID', 
            'Company', 
            'Reoccurring',
            'Reoccurring Option',
            'Reoccurring Figure',
            'Reoccurring Period',
            'Reoccurring Start Date',
            'Reoccurring Schedule Date',
            'Reoccurring Due Date',
            'Draft',
            'Published',
            'Created At'
        );
    }
}
