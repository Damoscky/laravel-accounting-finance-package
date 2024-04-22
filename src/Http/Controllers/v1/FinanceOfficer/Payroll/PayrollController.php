<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Payroll;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use SbscPackage\Finance\Helpers\FileUploadHelper;
use SbscPackage\Finance\Responser\JsonResponser;
use SbscPackage\Hrms\Models\PayrollGroup;

class PayrollController extends BaseController
{
    public function index(Request $request){

        $start_date = $request->start_date;
        $end_date = $request->end_date;
        $search_param = $request->search_param;
        $sort_by = $request->sort_by;
        $monthSearchParams = $request->month;

        try {
            if(class_exists(PayrollGroup::class)){
                $records = PayrollGroup::when($start_date, function ($query) use ($start_date, $end_date) {
                        return $query->whereBetween('created_at', [Carbon::parse($start_date), Carbon::parse($end_date)]);
                    })->when($monthSearchParams, function ($query) use ($monthSearchParams) {
                        return $query->where('month', $monthSearchParams);
                    })
                    ->when($sort_by, function ($query) use ($sort_by) {
                        if ($sort_by === "date_ascending") {
                            return $query->orderBy('pay_date', 'ASC');
                        } elseif ($sort_by === "date_descending") {
                            return $query->orderBy('pay_date', 'DESC');
                        } elseif ($sort_by === "amount_ascending") {
                            return $query->orderBy('amount', 'ASC');
                        } elseif ($sort_by === "amount_descending") {
                            return $query->orderBy('amount', 'DESC');
                        }
                    })
                    ->groupBy('month')
                    ->get();

                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

}