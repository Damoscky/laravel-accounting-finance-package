<?php

namespace Damoscky\AccountingFinance\Exports\Report\Payroll;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class StaffRecordExport implements FromCollection, WithHeadings, WithMapping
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
        $position = $record->staff && $record->staff->employmentDetails && $record->staff->employmentDetails->designation ? $record->staff->employmentDetails->designation->name : "--";
        $department = $record->staff && $record->staff->employmentDetails && $record->staff->employmentDetails->department ? $record->staff->employmentDetails->department->name : "--";
        $dateJoined = $record->staff && $record->staff->employmentDetails ? Carbon::parse($record->staff->employmentDetails->employment_date) : "--";
        $employmentStatus = "--";
        $daysPresent = $record->days_present;
        $overtimeHours = $record->overtime_hours;
        $totalEarnings = $record->employee_gross_pay;
        $deductions = $record->total_deductions;
        $netPayment = $record->net_payment;

        return [
            $employeeName,
            $position,
            $department,
            $dateJoined,
            $employmentStatus,
            $daysPresent,
            $overtimeHours,
            $totalEarnings,
            $deductions,
            $netPayment
        ];
    }


    public function headings(): array
    {
        return array(
            'Employee Name', 'Position/Job Title', 'Department',
            'Date Of Joining', 'Employment Status', 'Days Present',
            'Overtime Hours', 'Total Earnings', 'Deductions', 'Net Pay'
        );
    }
}
