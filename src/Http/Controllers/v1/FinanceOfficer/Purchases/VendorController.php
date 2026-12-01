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
use Damoscky\AccountingFinance\Exports\Purchases\PurchaseVendorReportExport;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class VendorController extends BaseController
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
            if (class_exists(Vendor::class)) {
                $records = Vendor::whereHas('procurementVendorPayment', function ($query) {
                    $query->where('request_type', '1');
                })->with('procurementDetailsVendor')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('business_name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('business_name', 'ASC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->withSum('procurementVendorPayment as openBills', DB::raw('amount - total_amount_paid'))
                // ->withSum('procurementVendorPayment as overdueBills', function ($query) {
                //     $query->where('due_date', '<', now());
                //     return DB::raw('sum(amount - total_amount_paid)');
                // })
                ->withSum('procurementVendorPayment as billsPaid', 'total_amount_paid');

                $records = $export ? $records->get() : $records->paginate(10);

                $records->each(function ($record) {
                    $record->over_due = 5000.00;
                });

                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);

                // if($export){
                //     $records = $records->get();
                //     return Excel::download(new PurchaseVendorReportExport($records), 'purchasevendorreportdata.xlsx');
                // }else{
                //     $records = $records->paginate(10);
                //     return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
                // }
            }else{
                return JsonResponser::send(true, "Please install Procurement management module.", null, 200);
            }
       } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
       }
    }

    public function allVendorsNotPaginated()
    {
       try {
            if (class_exists(Vendor::class)) {

                $records = Vendor::with('procurementDetailsVendor')->get();
                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);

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
                $record = Vendor::whereHas('procurementVendorPayment', function ($query) {
                    $query->where('request_type', '1');
                })
                ->with('company', 'contact', 'document', 'procurementVendorPayment.detailsVendor')
                ->withSum('financePaymentAdvice as paymentAdvice', DB::raw('value'))
                ->withCount('financePaymentAdvice as paymentAdviceIssued')
                ->withSum('purchaseInvoices as purchaseInvoiceTotalValue', DB::raw('invoice_amount'))
                ->withSum('purchaseInvoices as purchaseInvoiceOutstandingPayment', DB::raw('amount_due'))
                ->where('id', $id)
                ->first();
    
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