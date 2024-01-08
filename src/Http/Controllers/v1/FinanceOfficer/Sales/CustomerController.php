<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Sales;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SbscPackage\Finance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Crm\Models\Institution;
use SbscPackage\Finance\Exports\Sales\CustomerReportExport;
use SbscPackage\Finance\Models\Sales\FinReceipt;
use SbscPackage\Finance\Models\Sales\FinSalesInvoice;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;


class CustomerController extends BaseController
{
    //all customers
    public function allCustomers(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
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

        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Institution::orderBy('created_at')->value('created_at');
        $endDate = Carbon::parse($request->end_date);

        (!is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        try {
            if (class_exists(Institution::class)) {
                $record =  Institution::with(['lead', 'contacts', 'orders'])
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('institution_name', 'LIKE', '%' . $searchParam . '%')
                            ->orWhereHas("lead", function ($query) use ($searchParam) {
                                $query->where("firstname", 'LIKE', '%' . $searchParam . '%')
                                ->orWhere("lastname", 'LIKE', '%' . $searchParam . '%');
                            });
                    })
                    ->when($sortBy, function ($query) use ($sortBy){
                        if($sortBy === "alphabetically") {
                            return $query->orderBy('institution_name', 'ASC');
                        }elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        }else{
                            return $query->orderBy('id', 'DESC');
                        }
                    })
                    ->when($dateSearchParams, function($query) use($startDate, $endDate){
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })
                    ->orderBy("id", "desc");

                if($record->isEmpty()){
                    return JsonResponser::send(true, "Record(s) not found.", null, 200);
                }
                
                if($export){
                    $record->get();
                    return Excel::download(new CustomerReportExport($record), 'customersreportdata.xlsx');
                }else{
                    $record->paginate(10);
                }
        
                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } else {
                return JsonResponser::send(true, "Please install crm module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function singleCustomer(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $dateFilter = $request->date_filter;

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

        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Institution::orderBy('created_at')->value('created_at');
        $endDate = Carbon::parse($request->end_date);

        (!is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        try {
            if (class_exists(Institution::class)) {
                $record =  Institution::with(['lead', 'contacts', 'prospectiveProducts', 'staff', 'leadStatus', 'leadSource', 'leadStage', 'orders', '
                quotes'])->find($id);

                if(is_null($record)){
                    return JsonResponser::send(true, "Record(s) not found.", null, 200);
                }

                $invoiceTotalValue = FinSalesInvoice::when($dateSearchParams, function($query) use($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where("customer_id", $id)
                ->sum();
                
                $invoiceAmountPaid = FinSalesInvoice::when($dateSearchParams, function($query) use($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where("customer_id", $id)
                ->sum();

                $invoiceOutstandingAmount = FinSalesInvoice::when($dateSearchParams, function($query) use($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->where("customer_id", $id)
                ->sum();
                

                $receiptTotalValue = FinReceipt::when($dateSearchParams, function($query) use($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where("customer_id", $id)
                ->sum();

                $receiptIssued = FinReceipt::when($dateSearchParams, function($query) use($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where("customer_id", $id)
                ->count();



                if (class_exists(Order::class)) {
                    $salesOrderTotalValue = Order::
                        when($dateSearchParams, function($query) use($startDate, $endDate) {
                            return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                        })
                        ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                            return $query->where('created_at', '>=', $carbonDateFilter);
                        })
                        ->where("customer_id", $id)
                        ->sum("totalPrice");         
                } else {
                    $salesOrderTotalValue = "N/A";
                }

                if (class_exists(Order::class)) {
                    $salesOrderIssued = Order::
                    when($dateSearchParams, function($query) use($startDate, $endDate) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })
                    ->where("customer_id", $id)
                    ->count();         
                } else {
                    $salesOrderIssued = "N/A";
                }

                $data = [
                    'customer' => $record,

                    'invoiceTotalValue' => $invoiceTotalValue,
                    'invoiceAmountPaid' => $invoiceAmountPaid,
                    'invoiceOutstandingAmount' => $invoiceOutstandingAmount,

                    'receiptTotalValue' => $receiptTotalValue,
                    'receiptIssued' => $receiptIssued,

                    'salesOrderTotalValue' => $salesOrderTotalValue,
                    'salesOrderIssued' => $salesOrderIssued,
                ];
                
                
                return JsonResponser::send(false, 'Record(s) found successfully.', $data, 200);
            } else {
                return JsonResponser::send(true, "Please install crm module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }
}