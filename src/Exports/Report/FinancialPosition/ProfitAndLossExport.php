<?php

namespace Damoscky\AccountingFinance\Exports\Report\FinancialPosition;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class ProfitAndLossExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        $rows = collect([]);
        $cyYear = $this->data['data2']['startDate'] ?  $this->extractYear($this->data['data2']['startDate']) : null;
        $lqYear = $this->extractYear($this->data['data2']['startDateLQ']);
        $pyYear = $this->extractYear($this->data['data2']['startDatePY']);

        $rows->push(['Statement Of Profit And Loss Report']);
        $rows->push(['First Aluminium Of Nigeria (FAN)']);
        $rows->push(['Run At Date: ' .  $this->data['data2']['today']]);
        $rows->push(['', '', '', '', '']);

        $rows->push(['', '', '', 'CY', 'LQ', 'PY']);
        $rows->push(['', '', '', 'NGN', 'NGN', 'NGN']);


        $rows->push(['Sales', '', '', '', '', '']);

        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Total for Sales',
            '',
            '',
            number_format($this->data['data'][0]['totalSalesCY'], 2),
            number_format($this->data['data'][0]['totalSalesLQ'], 2),
            number_format($this->data['data'][0]['totalSalesPY'], 2),
        ]);


        // Add Cost of Sales section
        // Add a blank row

        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Total for Cost of Sales',
            '',
            '',
            number_format($this->data['data'][1]['totalCostOfSalesCY'], 2),
            number_format($this->data['data'][1]['totalCostOfSalesLQ'], 2),
            number_format($this->data['data'][1]['totalCostOfSalesPY'], 2),
        ]);


        // Add a blank row
        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Gross Profit',
            '',
            '',
            number_format($this->data['data'][2]['totalGrossProfitCY'], 2),
            number_format($this->data['data'][2]['totalGrossProfitLQ'], 2),
            number_format($this->data['data'][2]['totalGrossProfitPY'], 2),
        ]);

        //Other Income
        $rows->push(['', '', '', '', '', '',]);

        $rows->push([
            'Other Income',
            '',
            '',
            number_format($this->data['data'][3]['totalOtherIncomeCY'], 2),
            number_format($this->data['data'][3]['totalOtherIncomeLQ'], 2),
            number_format($this->data['data'][3]['totalOtherIncomePY'], 2),
        ]);

        //Expense
        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Expense',
            '',
            '',
            number_format($this->data['data'][4]['totalOperatinngExpenseCY'], 2),
            number_format($this->data['data'][4]['totalOperatingExpenseLQ'], 2),
            number_format($this->data['data'][4]['totalOperatingExpensePY'], 2),
        ]);

        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Operating Profit',
            '',
            '',
            number_format($this->data['data'][5]['totalOperatingProfitCY'], 2),
            number_format($this->data['data'][5]['totalOperatingProfitLQ'], 2),
            number_format($this->data['data'][5]['totalOperatingProfitPY'], 2),
        ]);


        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Net Profit Or Loss Before Tax',
            '',
            '',
            number_format($this->data['data'][6]['totalProfitOrLossBeforeTaxCY'], 2),
            number_format($this->data['data'][6]['totalProfitOrLossBeforeTaxLQ'], 2),
            number_format($this->data['data'][6]['totalProfitOrLossBeforeTaxPY'], 2),
        ]);


        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Income Tax',
            '',
            '',
            number_format($this->data['data'][7]['totalIncomeTaxExpenseCY'], 2),
            number_format($this->data['data'][7]['totalIncomeTaxExpenseLQ'], 2),
            number_format($this->data['data'][7]['totalIncomeTaxExpensePY'], 2),
        ]);



        $rows->push(['', '', '', '', '', '']);

        $rows->push([
            'Net Profit Or Loss After Tax',
            '',
            '',
            number_format($this->data['data'][8]['totalProfitOrLossAfterTaxCY'], 2),
            number_format($this->data['data'][8]['totalProfitOrLossAfterTaxLQ'], 2),
            number_format($this->data['data'][8]['totalProfitOrLossAfterTaxPY'], 2),
        ]);


        return $rows;
    }

    public function headings(): array
    {
        return [];
    }

    public function columnFormats(): array
    {
        return [];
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
            5 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            6 => [
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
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

                $sheet->mergeCells('A1:D1');
                $sheet->mergeCells('A2:D2');
                $sheet->mergeCells('A3:D3');

                // $event->sheet->getStyle('D7:E7')->applyFromArray([
                //     'alignment' => ['horizontal' => 'right'],
                // ]);


                $startRow = 7;
                $endRow = $sheet->getDelegate()->getHighestRow();

                $sheet->getStyle('D' . $startRow . ':E' . $endRow)
                    ->applyFromArray([
                        'alignment' => ['horizontal' => 'right'],
                    ]);

                // Apply number formatting
                $sheet->getStyle('D' . $startRow . ':E' . $endRow)
                    ->getNumberFormat()
                    ->setFormatCode('0.00');
            },
        ];
    }

    protected function extractYear($dateString)
    {
        $date = Carbon::createFromFormat('d/M/Y', $dateString);
        return $date->year;
    }
}
