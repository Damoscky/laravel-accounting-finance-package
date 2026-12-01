<?php

namespace Damoscky\AccountingFinance\Exports\Banking;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Carbon;

class FinAccountTransfersReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected $allAccountTransfers;

    public function __construct($allAccountTransfers)
    {
        $this->allAccountTransfers = $allAccountTransfers;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {

        return $this->allAccountTransfers;
    }

    public function map($allAccountTransfers): array
    {
        return [
            $allAccountTransfers->id,
            $allAccountTransfers->transferID,
            $allAccountTransfers->transaction_date,
            $allAccountTransfers->amount,
            $allAccountTransfers->description,
            $allAccountTransfers->referenceID,
            $allAccountTransfers->fromAccount->name,
            $allAccountTransfers->toAccount->name,
            $allAccountTransfers->staff->firstname .' ' .$allAccountTransfers->staff->lastname,
            Carbon::parse($allAccountTransfers->created_at),
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Transfer ID', 'Transaction Date', 'Amount', 'Desscription', 'Reference ID', 'From Account', 'To Account', 'Staff Name', 'Created At');
    }
}
