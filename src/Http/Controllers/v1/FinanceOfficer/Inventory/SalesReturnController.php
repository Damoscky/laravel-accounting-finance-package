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
use Damoscky\AccountingFinance\Exports\Inventory\SalesReturnReportExport;
use SbscPackage\Crm\Models\IncidenceGroup;
use SbscPackage\Inventory\Models\SalesReturn;
use SbscPackage\Inventory\Models\Waybill;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class SalesReturnController extends BaseController
{
    public function index(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.salesreturns')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(SalesReturn::class)) {

            try {
                $dateFilter = $request->date_filter;
                $searchParams = $request->search_param;
                $status = $request->status;
                $export = $request->export;
                $sortBy = $request->sort_by;
                $sectionID = $request->section_id;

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

                $record = SalesReturn::with(
                    [
                        'staff:id,firstname,lastname',
                        'order.salesInvoice'
                        // ,'salesReturnProducts'
                    ])
                    // ->where("section_id", $sectionID)
                    ->when($searchParams, function ($query) use ($searchParams) {
                        return $query->where('salesReturnID', 'LIKE', '%' . $searchParams . '%')
                        ->orWhereHas('order', function($query) use ($searchParams) {
                            return $query->where('orderNo', 'LIKE', '%' . $searchParams . '%');
                        });
                    })
                    ->when($sortBy, function ($query) use ($sortBy){
                        if($sortBy === "alphabetically") {
                            return $query->orderBy('salesReturnID', 'ASC');
                        }elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        }else{
                            return $query->orderBy('id', 'DESC');
                        }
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
                    // ->where("company", "packaging")
                    ->orderBy("created_at", "DESC");

                $record = $export ? $record->get() : $record->paginate(10);

                if($record->isEmpty()){
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                $record->each(function ($return) {
                    $return->delivery_date = "Not Available";
                    $return->total_items = $return->salesReturnProducts->sum("quantity") ?? 0;
                });

                if($export){
                    return Excel::download(new SalesReturnReportExport($record), 'salesreturnreportdata.xlsx');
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
        if(!auth()->user()->hasPermission('view.financeofficer.inventory.salesreturns')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        if (class_exists(SalesReturn::class) && class_exists(IncidenceGroup::class) ) {

            try {
                $record = SalesReturn::with(['staff:id,firstname,lastname', 'salesReturnFirstApproval:id,firstname,lastname', 'order.customer:id,institution_name', 'order.salesInvoice', 'salesReturnProducts.product:id,product_name,short_description'])
                    // ->where("company", "packaging")    
                    ->find($id);

                if(is_null($record)){
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                $orderID = $record->order->id;
                if (!class_exists(IncidenceGroup::class)) return JsonResponser::send(true, "Please install order management module.", null, 200);

                $group = IncidenceGroup::where("order_id", $orderID)->first();

                if ($group !== null && $group->incidence !== null) {
                    $no_of_incidence = $group->incidence->count();
                } else {
                    $no_of_incidence = 0;
                }

                $waybill = Waybill::where("order_id", $orderID)->first();
                if ($waybill !== null) {
                    $items = $waybill->waybillItem;
                
                    if ($items !== null) {
                        $deliveredProducts = $waybill->waybillItem->where("status", "Delivered")->sum("quantity");
                    } else {
                        $deliveredProducts = 0;
                    }
                } else {
                    $deliveredProducts = 0;
                }

                $record->total_delivered = $deliveredProducts;
                $record->no_of_incidence = $no_of_incidence;


                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } catch (\Throwable $th) {
                logger($th);
                return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
            }
        }else{
            return JsonResponser::send(true, "Please install Inventory & order management module.", null, 200);
        }
    }
}