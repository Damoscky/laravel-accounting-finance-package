<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Exports\Inventory\PurchaseReturnReportExport;
use SbscPackage\Inventory\Models\PurchaseReturn;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class PurchaseReturnController extends BaseController
{

    public function index(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.purchasereturns')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(PurchaseReturn::class)) {

            try {
                $dateFilter = $request->date_filter;
                $searchParams = $request->search_param;
                $alphabetically = $request->alphabetically;
                $dateOldToNew = $request->date_old_to_new;
                $dateNewToOld = $request->date_new_to_old;
                $status = $request->status;
                $export = $request->export;
                $sortBy = $request->sort_by;

                if ($dateFilter === "1day") {
                    $carbonDateFilter = Carbon::now()->subdays(1);
                } elseif ($dateFilter == "7days") {
                    $carbonDateFilter = Carbon::now()->subdays(7);
                } elseif ($dateFilter == "30days") {
                    $carbonDateFilter = Carbon::now()->subdays(30);
                } elseif ($dateFilter == "3months") {
                    $carbonDateFilter = Carbon::now()->subMonth(3);
                } elseif ($dateFilter == "12months") {
                    $carbonDateFilter = Carbon::now()->subMonth(12);
                } else {
                    $carbonDateFilter = false;
                }

                (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

                $record =  PurchaseReturn::with(['staff', 'action_staff', 'order', 'purchaseReturnProducts'])
                    ->when($searchParams, function ($query) use ($searchParams) {
                        return $query->where('purchaseReturnID', 'LIKE', '%' . $searchParams . '%')
                        ->orWhereHas('order', function($query) use ($searchParams) {
                            return $query->where('PO_number', 'LIKE', '%' . $searchParams . '%');
                        });
                    })
                    ->when($sortBy, function ($query) use ($sortBy){
                        if($sortBy === "alphabetically") {
                            return $query->orderBy('purchaseReturnID', 'ASC');
                        }elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        }else{
                            return $query->orderBy('id', 'DESC');
                        }
                    })
                    ->when($alphabetically, function ($query) {
                        return $query->orderBy('purchaseReturnID', 'DESC');
                    })
                    ->when($dateOldToNew, function ($query) {
                        return $query->orderBy('id', 'ASC');
                    })
                    ->when($dateNewToOld, function ($query) {
                        return $query->orderBy('id', 'DESC');
                    })
                    ->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })
                    ->when($status, function ($query) use ($status) {
                        return $query->where('status', $status);
                    })
                    ->where("company", "packaging")
                    ->orderBy("created_at", "DESC")
                    ->paginate(10);

                    if($record->isEmpty()){
                        return JsonResponser::send(true, "Record not found.", null, 200);
                    }

                    if($export){
                        return Excel::download(new PurchaseReturnReportExport($record), 'purchasereturnreportdata.xlsx');
                    }
        
                    return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);  
            } catch (\Throwable $th) {
                logger($th);
                return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
            }
        }else{
            return JsonResponser::send(true, "Please install Inventory module.", null, 200);
        }
    }

    public function show($id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.purchasereturns')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(PurchaseReturn::class)) {

            try {
                $record =  PurchaseReturn::with(['staff', 'order', 'order.vendor.contact', 'action_staff', 'purchaseReturnProducts'])
                ->where("company", "packaging")    
                ->find($id);

                if(is_null($record)){
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } catch (\Throwable $th) {
                logger($th);
                return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
            }
        }else{
            return JsonResponser::send(true, "Please install Inventory module.", null, 200);
        }
    }

}