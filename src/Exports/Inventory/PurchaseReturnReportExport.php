<?php

namespace Damoscky\AccountingFinance\Exports\Inventory;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class PurchaseReturnReportExport implements FromCollection, WithHeadings, WithMapping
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
        return [
            $record->id,
            $record->purchaseReturnID,
            $record->materialInsectionRequest->procurementRequest->details->vendorDetails->vendor->business_name ?? "N/A",
            $record->materialInsectionRequest->procurementRequest->details->vendorDetails->PO_number ?? "N/A",
            $record->order->created_at ?? "N/A",
            Carbon::parse($record->created_at) ?? "N/A",
            $record->reason_for_return ?? "N/A",
            $record->status ?? "N/A",
        ];
    }

    public function headings(): array
    {
        return array('ID', 'Purchase Return ID', 'Client Name', 'Order No', 'Order Date', 'Return Date', 'Reason', 'Status',);
    }
}
