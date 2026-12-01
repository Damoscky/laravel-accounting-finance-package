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

class StatementOfFinancialPositionExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        $rows = collect([]);

        $cyYear = $this->data['startDate'] ? $this->extractYear($this->data['startDate']) : null;
        $lqYear = $this->data['lastQuarterStartDate'] ? $this->extractYear($this->data['lastQuarterStartDate']) : null;
        $pyYear = $this->data['previousStartDate'] ? $this->extractYear($this->data['previousStartDate']) : null;
        $endDate = $this->data['endDate'] ? $this->extractYear($this->data['endDate']) : null;

        $rows->push(['Statement Of Financial Position Report']);
        $rows->push(['First Aluminium Of Nigeria (FAN)']);
        if ($this->data['custom'] === false) {
            $rows->push(['Run At Date: ' .  $this->data['startDate'] . ' - ' . $this->data['endDate']]);
        } else {
            $rows->push(['Run At Date: ' .  $this->data['endDate']]);
        }

        $rows->push(['', '', '', '', '', '']);

        if ($this->data['custom'] === false) {
            $rows->push(['Account Type', 'Account Category', 'Account Subcategory', $this->data['startDate'] . ' - ' . $this->data['endDate'], $this->data['lastQuarterStartDate'] . ' - ' . $this->data['lastQuarterEndDate'], $this->data['previousStartDate'] . ' - ' . $this->data['previousEndDate']]);
            $rows->push(['', '', '', 'NGN', 'NGN', 'NGN']);
        } else {
            $rows->push(['Account Type', 'Account Category', 'Account Subcategory', $this->data['endDate'], null]);
            $rows->push(['', '', '', 'NGN', null]);
        }




        foreach ($this->data['balanceSheet'] as $item) {
            $type = $item['name'];
            $cyBalance = number_format($item['totalCyBalance'], 2);
            $lqBalance = $this->data['custom'] === false ? number_format($item['totalLqBalance'], 2) : null;
            $pyBalance = $this->data['custom'] === false ? number_format($item['totalPyBalance'], 2) : null;

            // Type row
            $rows->push([$type, '', '', $cyBalance, $lqBalance, $pyBalance]);

            if (isset($item['accountCategories'])) {
                foreach ($item['accountCategories'] as $category) {
                    $type = $item['name'];
                    $categoryName = $category['name'];
                    $cyCategoryBalance = number_format($category['totalCyBalance'], 2);
                    $lqCategoryBalance = $this->data['custom'] === false ? number_format($category['totalLqBalance'], 2) : null;
                    $pyCategoryBalance = $this->data['custom'] === false ? number_format($category['totalPyBalance'], 2) : null;

                    // Category row
                    $rows->push(['', $categoryName, '', $cyCategoryBalance, $lqCategoryBalance, $pyCategoryBalance]);

                    if (isset($category['accountSubCategories'])) {
                        foreach ($category['accountSubCategories'] as $subcategory) {
                            $cySubCategoryBalance = number_format($subcategory['cyBalance'], 2);
                            $lqSubCategoryBalance = $this->data['custom'] === false ? number_format($subcategory['lqBalance'], 2) : null;
                            $pySubCategoryBalance = $this->data['custom'] === false ? number_format($subcategory['pyBalance'], 2) : null;

                            // Subcategory row
                            $rows->push(['', '', $subcategory['name'], $cySubCategoryBalance, $lqSubCategoryBalance, $pySubCategoryBalance]);
                        }
                    }
                }
            }
        }
        if ($this->data['custom'] === false) {
            $rows->push(['Total Equity And Liabilities', '', '', number_format($this->data['equityLiabilityCyTotal'], 2), number_format($this->data['equityLiabilityPyTotal'], 2)]);
        } else {
            $rows->push(['Total Equity And Liabilities', '', '', number_format($this->data['equityLiabilityCyTotal'], 2), null]);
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
            5 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            6 => [
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D7' => '0.00',
            'E7' => '0.00',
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
