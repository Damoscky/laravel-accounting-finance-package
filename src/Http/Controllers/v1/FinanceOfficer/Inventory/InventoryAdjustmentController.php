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
use Damoscky\AccountingFinance\Exports\Inventory\InventoryAdjustmentExport;
use SbscPackage\Inventory\Models\InventoryAdjustment;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class InventoryAdjustmentController extends BaseController
{

    public function index(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.adjustment')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(InventoryAdjustment::class)) {

            try {
                $dateFilter = $request->date_filter;
                $searchParams = $request->search_param;
                $alphabetically = $request->alphabetically;
                $dateOldToNew = $request->date_old_to_new;
                $dateNewToOld = $request->date_new_to_old;
                $export = $request->export;
                $adjustmentType = $request->type; //Quantity, Value, OpeningBalance
                $sortBy = $request->sort_by;
                $filterBy = $request->filter_by; //Pending, Approved, Declined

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

                if ($adjustmentType === "Quantity"){
                    $adjustmentTypeValue = "Quantity Adjustment";
                } elseif ($adjustmentType === "Value") {
                    $adjustmentTypeValue = "Value Adjustment";
                } elseif ($adjustmentType === "OpeningBalance") {
                    $adjustmentTypeValue = "Opening Balance Adjustment";
                } else {
                    $adjustmentTypeValue = false;
                }

                (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        
                $record =  InventoryAdjustment::with(['product.category', 'staff', 'department', "category"])
                    ->when($searchParams, function ($query) use ($searchParams) {
                        return $query->where('adjustmentID', 'LIKE', '%' . $searchParams . '%')
                        ->orWhereHas('product', function ($query) use ($searchParams) {
                            $query->where('product_name', 'LIKE', '%' . $searchParams . '%');
                        });
                    })
                    ->when($sortBy, function ($query) use ($sortBy){
                        if($sortBy === "alphabetically") {
                            return $query->orderBy('adjustmentID', 'ASC');
                        }elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        }else{
                            return $query->orderBy('id', 'DESC');
                        }
                    })
                    ->when($filterBy, function ($query) use ($filterBy){
                        if ($filterBy == "pending") {
                            return $query->where('approval_status', 'Pending');
                        }elseif ($filterBy == "approved") {
                            return $query->where('approval_status', 'Approved');
                        }
                        elseif ($filterBy == "declined") {
                            return $query->where('approval_status', 'Declined');
                        }
                    })
                    ->when($alphabetically, function ($query) {
                        return $query->orderBy('adjustmentID', 'DESC');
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
                    ->when($adjustmentTypeValue, function ($query) use ($adjustmentTypeValue) {
                        return $query->where('adjustment_type', $adjustmentTypeValue);
                    })
                    ->where("company", "packaging")
                    ->orderBy("created_at", "DESC")
                    ->paginate(10);

                    if($record->isEmpty()){
                        return JsonResponser::send(true, "Record not found.", null, 200);
                    }

                    if($export){
                        return Excel::download(new InventoryAdjustmentExport($record), 'inventoryadjustmentreportdata.xlsx');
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
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.adjustment')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(InventoryAdjustment::class)) {

            try {
                $record =  InventoryAdjustment::with(['product.category', 'product.subcategory', 'staff', 'department', "category", 'approvedBy'])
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