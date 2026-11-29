<?php

namespace Damoscky\AccountingFinance\Exports\Report\Payroll;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class PaymentSummaryExport implements FromCollection, WithHeadings, WithMapping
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
        return $record = $this->record;
    }

    public function map($record): array
    {
        $employeeName = $record->staff ? $record->staff->firstname . " " . $record->staff->firstname : "--";
        $department = $record->staff->employmentDetails->department ? $record->staff->employmentDetails->department->name : "--";
        $paymentDate = $record->payrollGroup ? Carbon::parse($record->payrollGroup->pay_date) : "--";
        $paymentID = $record->sort_code;
        $paymentAmount = $record->employee_gross_pay;
        $deductions = $record->total_deductions;
        $netPayment = $record->net_payment;

        return [
            $employeeName,
            $department,
            $paymentDate,
            $paymentID,
            $paymentAmount,
            $deductions,
            $netPayment
        ];
    }


    public function headings(): array
    {
        return array(
            'Employee Name', 'Department',
            'Payment Date', 'Payment ID', 'Payment Amount',
            'Deductions', 'Net Payment'
        );
    }
}
