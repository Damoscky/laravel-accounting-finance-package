<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Purchases;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Exports\Inventory\InventoryAdjustmentExport;
use SbscPackage\Inventory\Models\InventoryAdjustment;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;
use SbscPackage\Finance\Responser\JsonResponser;

class VendorController extends BaseController
{

    public function index(Request $request)
    {
        $searchParam = $request->search_param;
        $budgetYearSearchParam = $request->budget_year;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $export = $request->export;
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

       try {
            if (class_exists(Vendor::class)) {
                $records = Vendor::whereHas('procurementVendorPayments', function ($query) {
                    $query->where('status', 'Pending');
                })
                ->select('vendors.id', 'vendors.business_name', 'vendors.created_at', DB::raw('SUM(procurement_vendor_payments.amount) as openbills'))
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('vendors.business_name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('vendors.created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('vendors.business_name', 'ASC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('vendors.id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('vendors.id', 'desc');
                })
                ->groupBy('vendors.id', 'vendors.business_name', 'vendors.created_at');

                if($export){
                    $records->get();
                    // return Excel::download(new SalesOrderReportExport($records), 'customersreportdata.xlsx');
                }else{
                    $records->paginate(10);
                    return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
                }

            }else{
                return JsonResponser::send(true, "Please install Procurement management module.", null, 200);
            }
       } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
       }
    }

    public function show($id)
    {
        try {
            if (class_exists(Vendor::class)) {
                $record = Vendor::with('company', 'contact', 'paymentInformation', 'document')->where('id', $id)->first();
                if(is_null($record)){
                    return JsonResponser::send(true, 'Record not found.', [], 400);
                }
                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }
}