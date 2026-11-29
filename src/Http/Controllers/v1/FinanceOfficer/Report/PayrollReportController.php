<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Report\Payroll\PaymentSummaryExport;
use Damoscky\AccountingFinance\Exports\Report\Payroll\StaffRecordExport;
use SbscPackage\Hrms\Models\PayrollDetails;
class PayrollReportController extends BaseController
{
    // Payment Summary Report
    public function paymentSummary(Request $request)
    {
        try {

            $department = $request->departmentID;
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
            if (class_exists("\SbscPackage\Hrms\Models\PayrollDetails")) {
                $record = PayrollDetails::whereRelation('staff.employmentDetails', 'department_id', $department)
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->whereRelation('staff', 'firstname', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('staff', 'lastname', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('staff.employmentDetails.department', 'name', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    })->with('staff.employmentDetails');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new PaymentSummaryExport($record), 'paymentsummaryreport.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }
            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Staff Record Report
    public function staffRecord(Request $request)
    {
        try {

            $sort_by = $request->sort_by;
            $search_param = $request->search_param;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Hrms\Models\PayrollDetails")) {
                $record = PayrollDetails::when($search_param, function ($query) use ($search_param) {
                    return $query->whereRelation('staff', 'firstname', 'LIKE', '%' . $search_param)
                        ->orWhereRelation('staff', 'lastname', 'LIKE', '%' . $search_param)
                        ->orWhereRelation('staff.employmentDetails.department', 'name', 'LIKE', '%' . $search_param)
                        ->orWhereRelation('staff.employmentDetails.designation', 'name', 'LIKE', '%' . $search_param);
                })->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })->when($sort_by === "date_ascending", function ($query) {
                    return $query->orderBy('created_at', 'ASC');
                })->when($sort_by === "date_descending", function ($query) {
                    return $query->orderBy('created_at', 'DESC');
                })->with('staff.employmentDetails');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new StaffRecordExport($record), 'staffrecord.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}
