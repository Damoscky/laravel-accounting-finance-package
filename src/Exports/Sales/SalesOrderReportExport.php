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

class SalesOrderReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithEvents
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
        $rows->push(['Sales Order Report']);
        $rows->push(['FIRST ALUMINIUM NIGERIA PLC']);
        $rows->push(['', '', '', '', '', '', '', '']);
        // $rows->push(['Period: '.  $this->data['startDate'] .' to ' .$this->data['endDate']]);
        
        $rows->push(['Customer Name', 'Company Name', 'Email Address', 'Phone Number', 'Status']);

        if (isset($this->data)) {
            foreach ($this->data as $item) {
                $customer_name = $item['lead']->firstname . ' ' . $item['lead']->lastname;
                $company_name = $item['institution_name'];
                $email_address = $item['lead']->email;
                $phone_number = $item['lead']->phone_number;
                $status = $item['lead']->is_active == 1 ? "Active" : "Inactive";
                $created_at = Carbon::parse($item['created_at'])->toDateString();
               
    
            
                $rows->push([$customer_name, $company_name, $email_address, $phone_number, $status, $created_at]);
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
     

                $sheet->mergeCells('A1:E1');
                $sheet->mergeCells('A2:E2');
                $sheet->mergeCells('A3:E3');
                $sheet->mergeCells('A4:E4');

                // $startRow = 5;
                // $endRow = $sheet->getDelegate()->getHighestRow();
                
                // $sheet->getStyle('J' . $startRow . ':M' . $endRow)
                //     ->applyFromArray([
                //         'alignment' => ['horizontal' => 'right'],
                //     ]);

                // // Apply number formatting
                // $sheet->getStyle('J' . $startRow . ':M' . $endRow)
                //     ->getNumberFormat()
                //     ->setFormatCode('0.00');
                },
        ];
    }
}
