<?php

namespace Damoscky\AccountingFinance\Exports\Sales;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithEvents;

class SalesInvoiceReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $rows = collect([]);
        $rows->push(['Sales Invoice Report']);
        $rows->push(['FIRST ALUMINIUM NIGERIA PLC']);
        $rows->push(['', '', '', '', '', '', '', '']);
        // $rows->push(['Period: '.  $this->data['startDate'] .' to ' .$this->data['endDate']]);
        
        $rows->push(['Name', 'Invoice ID', 'Issued Date', 'Due Date', 'Share Status', 'Amount Billable', 'Amoount Paid', 'Amount Due', 'Created At']);

        if (isset($this->data)) {
            foreach ($this->data as $item) {
                $customer_name = $item['customer']->firstname . ' ' . $item['customer']->lastname;
                $invoiceID = $item['sales_InvoiceId'];
                $issued_date =  Carbon::parse($item['issued_date'])->toDateString();
                $due_date =  Carbon::parse($item['due_date'])->toDateString(); 
                $amount_billable = $item['sub_total'];
                $share_status = $item['status'];
                $amount_paid = $item['amount_paid'];
                $amount_due = $item['amount_due'];
                $created_at = Carbon::parse($item['created_at'])->toDateString();
               
    
            
                $rows->push([$customer_name, $invoiceID, $issued_date, $due_date, $share_status, $amount_billable, $amount_paid, $amount_due, $created_at]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 16],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            3 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            4 => ['font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            // 5 => ['font' => ['bold' => true],
            //     'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            // ],
        ];
    }
    
    public function columnFormats(): array
    {
        return [
           
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;

                // Disable text wrapping for all cells
                $cellRange = $sheet->calculateWorksheetDimension();
                $sheet->getDelegate()->getStyle($cellRange)->getAlignment()->setWrapText(false);

                // Automatically adjust column widths to fit the content
                $sheet->getDelegate()->calculateColumnWidths();

                // Manually set column widths based on content
                $sheet->getColumnDimension('A')->setAutoSize(true);
                $sheet->getColumnDimension('B')->setAutoSize(true);
                $sheet->getColumnDimension('C')->setAutoSize(true); 
                $sheet->getColumnDimension('D')->setAutoSize(true);
                $sheet->getColumnDimension('E')->setAutoSize(true);
                $sheet->getColumnDimension('F')->setAutoSize(true);
                $sheet->getColumnDimension('G')->setAutoSize(true);
                $sheet->getColumnDimension('H')->setAutoSize(true);
                $sheet->getColumnDimension('I')->setAutoSize(true);
     

                $sheet->mergeCells('A1:I1');
                $sheet->mergeCells('A2:I2');
                $sheet->mergeCells('A3:I3');
                $sheet->mergeCells('A4:I4');

                $startRow = 5;
                $endRow = $sheet->getDelegate()->getHighestRow();
                
                $sheet->getStyle('F' . $startRow . ':H' . $endRow)
                    ->applyFromArray([
                        'alignment' => ['horizontal' => 'right'],
                    ]);

                // // Apply number formatting
                $sheet->getStyle('F' . $startRow . ':H' . $endRow)
                    ->getNumberFormat()
                    ->setFormatCode('0.00');
                },
        ];
    }
}
