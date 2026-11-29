<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Payroll;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use SbscPackage\Hrms\Models\PayrollGroup;
use SbscPackage\Hrms\Models\PayrollDetails;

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
                    ->selectRaw('month, SUM(amount) as total_amount')
                    ->groupBy('month');

                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
            }
            return JsonResponser::send(true, 'Please install HR Module.', [], 400);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function employeePayrollDetails(Request $request)
    {
        $searchParams = $request->search_param;
        $sortBy = $request->sort_by;

        try {

            if(class_exists(PayrollGroup::class)){

                $records = PayrollDetails::with('staff')->when($searchParams, function ($query) use ($searchParams) {
                    return $query->WhereHas('staff', function ($query) use ($searchParams) {
                            $query->where('firstname', 'LIKE', '%' . $searchParams . '%')
                                ->orWhere('lastname', 'LIKE', '%' . $searchParams . '%');
                        });
                    })->when($sortBy, function ($query) use ($sortBy){
                        if($sortBy === "alphabetically") {
                            return $query->orderBy('name', 'ASC');
                        }elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        }elseif ($sortBy === "new_to_old") {
                            return $query->orderBy('id', 'DESC');
                        }else{
                            return $query->orderBy('id', 'DESC');
                        }
                    })->paginate(10);

                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
            }
            return JsonResponser::send(true, 'Please install HR Module.', [], 400);

        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function singleEmployeePayrollDetails($id)
    {
    
        try {

            $record = PayrollDetails::with('staff')->where('id', $id)->first();

            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);

        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

}