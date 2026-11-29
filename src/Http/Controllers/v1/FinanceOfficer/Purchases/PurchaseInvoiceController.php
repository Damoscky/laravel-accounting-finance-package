<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;
use SbscPackage\Procurement\Models\Officer\ProcurementDetailsVendor;
use Damoscky\AccountingFinance\Exports\Purchases\PurchaseVendorReportExport;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class PurchaseInvoiceController extends BaseController
{

    public function index(Request $request)
    {
        $searchParam = $request->search_param;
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
            if (class_exists(ProcurementDetailsVendor::class)) {
                $records = ProcurementDetailsVendor::when($searchParam, function ($query) use ($searchParam) {
                    return $query->whereHas('vendor', function($query) use ($searchParam) {
                        return $query->where('business_name', 'LIKE', '%' . $searchParam . '%');
                    });
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->whereHas('vendor', function($query){
                        return $query->orderBy('business_name', 'ASC');
                    });
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->where('vendor_contract_status', RequestStatusInterface::PO_ISSUED);

                if($export){
                    $records = $records->get();
                }else{
                    $records = $records->paginate(10);
                    return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
                }
            }else{
                return JsonResponser::send(true, "Please install Procurement Management Module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function show($id)
    {
        try {
            if (class_exists(ProcurementDetailsVendor::class)) {
                $record = ProcurementDetailsVendor::with('request')->where('id', $id)->first();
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