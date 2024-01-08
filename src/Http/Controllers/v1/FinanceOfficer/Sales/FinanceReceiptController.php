<?php

namespace App\Http\Controllers\v2\Finance\Sales;

use App\Exports\Finance\ReceiptReportExport;
use App\Helpers\FileUploadHelper;
use App\Helpers\ProcessAuditLog;
use App\Helpers\SalesInvoicePaymentTwoHelper;
use App\Helpers\UniqueIDHelper;
use App\Helpers\UserMgtHelper;
use App\Http\Controllers\Controller;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoicePayment;
use App\Models\Finance\Receipt;
use App\Models\Finance\ReceiptHistory;
use App\Models\Finance\ReceiptInvoice;
use App\Models\Finance\ReceiptList;
use App\Models\Finance\ReceiptListInvoice;
use App\Models\Finance\Settings\FinanceReceiptSettings;
use App\Models\User;
use App\Responser\JsonResponser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class FinanceReceiptController extends Controller
{
    //All Receipts Paginated
    public function allReceiptsPaginated()
    {
        try {
            $record = Receipt::paginate(10);

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
 
     //All Receipts Not Paginated
    public function allReceiptsNotPaginated()
    {
        try {
            $record = Receipt::get();

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function dashboardStats(Request $request)
    {
        try {
            $today = Carbon::today();
            $sevenDaysAgo = Carbon::now()->subDays(7);
            $yesterdayStartDate = Carbon::yesterday()->startOfDay();
            $yesterdayEndDate = Carbon::yesterday()->endOfDay();

            $dateFilter = $request->date_filter;
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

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

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $allReceipt = Receipt::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $allReceiptList = ReceiptList::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $receiptCreatedByMe = Receipt::where('staff_id', $userId)
                            ->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $receiptCreatedByOthers = Receipt::where('staff_id', '!=', $userId)
                            ->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();     
            
            // $receiptEditedByMe = ReceiptInvoice::where('staff_id', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            // $receiptEditedByOthers = ReceiptInvoice::where('staff_id', '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count();     

            $receiptIssued = Receipt::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $receiptListIssued = ReceiptList::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $todayReceipt = Receipt::whereDate('created_at', $today)->count();
            $yesterdayReceipt = Receipt::whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();
            $differenceYesterdayAndTodayReceipt = $todayReceipt - $yesterdayReceipt;
            
            if($yesterdayReceipt != 0){
                $todayReceiptPercentageChange = ($differenceYesterdayAndTodayReceipt / $yesterdayReceipt) * 100;
            }else{
                if ($todayReceipt > 0) {
                    $todayReceiptPercentageChange = 100; 
                } elseif ($todayReceipt < 0) {
                    $todayReceiptPercentageChange = -100;
                } else {
                    $todayReceiptPercentageChange = 0;
                }
            }
            $todayReceiptPercentageChangeDecimalPlace = number_format((float)$todayReceiptPercentageChange, 1, '.', '');


            $receiptTotalValue = Receipt::when($dateSearchParams, function($query) use($request) {
                                    $startDate = Carbon::parse($request->start_date);
                                    $endDate = Carbon::parse($request->end_date);
                                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                                })
                                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                    return $query->where('created_at', '>=', $carbonDateFilter);
                                })->sum('value');

            $todayReceiptTotalValue = Receipt::whereDate('created_at', Carbon::today())->sum('value');
            $yesterdayReceiptTotalValue = Receipt::whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('value');
            $differenceYesterdayAndTodayReceiptValue = $todayReceiptTotalValue - $yesterdayReceiptTotalValue;
            
            if($yesterdayReceiptTotalValue != 0){
                $todayReceiptValuePercentageChange = ($differenceYesterdayAndTodayReceiptValue / $yesterdayReceiptTotalValue) * 100;
            }else{
                if ($todayReceiptTotalValue > 0) {
                    $todayReceiptValuePercentageChange = 100; 
                } elseif ($todayReceiptTotalValue < 0) {
                    $todayReceiptValuePercentageChange = -100;
                } else {
                    $todayReceiptValuePercentageChange = 0;
                }
            }
            $todayReceiptValuePercentageChangeDecimalPlace = number_format((float)$todayReceiptValuePercentageChange, 1, '.', '');
         
            $invoiceValue = 0;


            $data = [
                'allReceipt' => $allReceipt,
                'receiptCreatedByMe' => $receiptCreatedByMe,
                'receiptCreatedByOthers' => $receiptCreatedByOthers,
                // 'receiptEditedByMe' => $receiptEditedByMe,
                // 'receiptEditedByOthers' => $receiptEditedByOthers,
                
                'receiptIssued' => $receiptIssued,
                'todayReceiptPercentageChangeDecimalPlace' => $todayReceiptPercentageChangeDecimalPlace,

                'receiptTotalValue' => $receiptTotalValue,
                'todayReceiptValuePercentageChangeDecimalPlace' => $todayReceiptValuePercentageChangeDecimalPlace,
                'invoiceValue' => $invoiceValue,
                'allReceiptList' => $allReceiptList,
                'receiptListIssued' => $receiptListIssued,
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allReceipts(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $valueAscending = $request->value_ascending;
        $valueDescending = $request->value_descending;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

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

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $receipt = Receipt::with(['customer', 'staff', 'invoices', 'receiptHistory', 'account'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($valueAscending, function ($query) {
                        $query->orderBy('value', 'ASC');
                })
                ->when($valueDescending, function ($query) {
                    return $query->orderBy('value', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->when($created_by_me, function ($query) use ($userId) {
                    return $query->where('staff_id', $userId);
                })
                ->when($created_by_others, function ($query) use ($userId) {
                    return $query->where('staff_id', '!=', $userId);
                })
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->orderBy("created_at", "DESC")
                ->paginate(10);

            if ($receipt->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            if ($export) {
                return Excel::download(new ReceiptReportExport($receipt), 'receiptreportdata.xlsx');
            }

            return JsonResponser::send(false, $receipt->count() . ' Receipt(s) Available', $receipt);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }
    
    public function allReceiptList(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $valueAscending = $request->value_ascending;
        $valueDescending = $request->value_descending;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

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

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $receipt = ReceiptList::
                whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($valueAscending, function ($query) {
                        $query->orderBy('total_billable', 'ASC');
                })
                ->when($valueDescending, function ($query) {
                    return $query->orderBy('total_billable', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->when($created_by_me, function ($query) use ($userId) {
                    return $query->where('staff_id', $userId);
                })
                ->when($created_by_others, function ($query) use ($userId) {
                    return $query->where('staff_id', '!=', $userId);
                })
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->orderBy("created_at", "DESC")
                ->paginate(10);

            if ($receipt->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            if ($export) {
                return Excel::download(new ReceiptReportExport($receipt), 'receiptreportdata.xlsx');
            }

            return JsonResponser::send(false, $receipt->count() . ' Receipt(s) Available', $receipt);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function exportReceipts(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $valueAscending = $request->value_ascending;
        $valueDescending = $request->value_descending;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;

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

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $receipt = Receipt::with(['customer', 'staff', 'invoices', 'receiptHistory'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($valueAscending, function ($query) {
                        $query->orderBy('value', 'ASC');
                })
                ->when($valueDescending, function ($query) {
                    return $query->orderBy('value', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->when($created_by_me, function ($query) use ($userId) {
                    return $query->where('staff_id', $userId);
                })
                ->when($created_by_others, function ($query) use ($userId) {
                    return $query->where('staff_id', '!=', $userId);
                })
                ->paginate(10);

            if ($receipt->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return Excel::download(new ReceiptReportExport($receipt), 'receiptreportdata.xlsx');

            return JsonResponser::send(false, $receipt->count() . ' Receipt(s) Available', $receipt);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allReceiptsByMe(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $valueAscending = $request->value_ascending;
        $valueDescending = $request->value_descending;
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

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $receipt = Receipt::where('staff_id', $userId)->orderBy('id', 'DESC')
                ->with(['customer', 'staff', 'receiptHistory', 'invoices'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($valueAscending, function ($query) {
                    return $query->orderBy('value', 'ASC');
                })
                ->when($valueDescending, function ($query) {
                    return $query->orderBy('value', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->paginate(10);

            if ($receipt->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return JsonResponser::send(false, $receipt->count() . ' Receipt(s) Available', $receipt);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allReceiptsByOthers(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $valueAscending = $request->value_ascending;
        $valueDescending = $request->value_desscending;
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

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $receipt = Receipt::where('staff_id', '!=', $userId)->orderBy('id', 'DESC')
                ->with(['customer', 'staff', 'receiptHistory', 'invoices'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($valueAscending, function ($query) {
                    return $query->orderBy('value', 'ASC');
                })
                ->when($valueDescending, function ($query) {
                    return $query->orderBy('value', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->paginate(10);

            if ($receipt->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return JsonResponser::send(false, $receipt->count() . ' Receipt(s) Available', $receipt);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }


    /**
     * Create Receipt
     */
    public function createReceipt(Request $request)
    {
        try {
            DB::beginTransaction();

            $customer = User::findOrFail($request->customer_id);
            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $profitCenterId = $request->profit_center_id;
            $accountId = $request->account_id;
            $receiptID = UniqueIDHelper::generateConfiguredReceiptID();       //$this->generateReceiptID();

            if ($file = $request->proof_of_payment != null) {
                $fileUrl = FileUploadHelper::multipleStringFileUpload($request->proof_of_payment, "Invoice");
            }else{
                $fileUrl = null;
            }

            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            }else{
                $signatureUrl = null;
            }


            if ($request->request_type === "Single")
            {
                $invoices = Invoice::where("id", $request->invoice[0]['invoice_id'])->first();
                if(is_null($invoices)){
                    return JsonResponser::send(true, "Record not found.", null, 400);
                }

                $total_billable = $invoices->amount_billable;
                $total_due = $invoices->amount_due;
                $total_paid = $invoices->amount_paid;


                $receipt = ReceiptList::create([
                    'customer_id' => $request->customer_id,
                    'receiptID' => $receiptID,
                    'emails' => $request->emails,
                    "total_billable" => $total_billable,
                    'total_paid' => $total_paid,
                    'total_due' => $total_due,
                    'status' => $request->status,
                    'staff_id' => $userId,
                ]);
    
               
                $receiptListInvoice = ReceiptListInvoice::create([
                    'receipt_list_id' => $receipt->id,
                    'invoice_id' => $invoices->id,
                ]);
                
            }elseif($request->request_type === "Multiple"){
                $invoiceIds = [];
            
                $invoices = $request->invoice;
                foreach ($invoices as $invoice) {
                    $invoiceIds[] = $invoice['invoice_id'];
                }

                $invoices = Invoice::whereIn("id", $invoiceIds)->get();
                if($invoices->isEmpty()){
                    return JsonResponser::send(true, "Record not found.", null, 400);
                }

                $total_billable = $invoices->sum("amount_billable");
                $total_due = $invoices->sum("amount_due");
                $total_paid = $invoices->sum("amount_paid");


                $receipt = ReceiptList::create([
                    'customer_id' => $request->customer_id,
                    'receiptID' => $receiptID,
                    'emails' => $request->emails,
                    "total_billable" => $total_billable,
                    'total_paid' => $total_paid,
                    'total_due' => $total_due,
                    'status' => $request->status,
                    'staff_id' => $userId,
                ]);
    
                foreach ($invoices as $key => $invoice) {
                    $receiptListInvoice = ReceiptListInvoice::create([
                        'receipt_list_id' => $receipt->id,
                        'invoice_id' => $invoice['id'],
                    ]);
                }
            }
            else{
                $receipt = Receipt::create([
                    'customer_id' => $request->customer_id,
                    // 'store_id' => $request->store_id, //receipt not tied to store
                    // 'invoice_id' => $getInitialInvoice->id,
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    "due_date" => $request->due_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $request->value,
                    'balance' => $request->value,
                    'proof_of_payment' => $fileUrl,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    'file' => $fileUrl,
                    'signature' => $signatureUrl,
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,

                    //bank id, payment method, transactionID and paymentID needed for advance payment
                    'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : null,
                    'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : null,
                    'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                    'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                    'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                    'staff_id' => $userId,
                ]);
            
                $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($request->value, $profitCenterId, null, $request->account_id);
                if ($createPaymentEntries !== null) {
                    return JsonResponser::send(true, $createPaymentEntries, null, 200);
                }
            }


            //If Advance Payment, invoice is null
            if($request->request_type === "Advance Payment"){
                $receiptHistory = ReceiptHistory::create([
                    'customer_id' => $request->customer_id,
                    // 'store_id' => $request->store_id, //receipt not tied to store
                    'receipt_id' => $receipt->id,
                    'invoice_id' => null,
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    "due_date" => $request->due_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $request->value,
                    'balance' => $request->value,
                    'proof_of_payment' => $request->proof_of_payment,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    'file' => $fileUrl,
                    'signature' => $signatureUrl,
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,

                    'bank_id' => $request->bank_id ?? null,
                    'account_id' => $request->account_id ?? null,
                    'staff_id' => $userId,
                ]);
            }

        
            $currentUserInstance = UserMgtHelper::userInstance();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $receipt->id,
                'action_type' => "Models\Finance\Receipt",
                'log_name' => "Receipt created Successfully",
                'description' => "Receipt created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Receipt created successfully', $receipt, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }


    /**
     * Create Receipt (UPDATED)
     */
    public function createReceiptNew(Request $request) // (UPDATED)
    {
        try {
            DB::beginTransaction();

            $customer = User::findOrFail($request->customer_id);
            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $profitCenterId = $request->profit_center_id;
            $accountId = $request->account_id;
            $receiptID = UniqueIDHelper::generateConfiguredReceiptID();       //$this->generateReceiptID();

            if ($file = $request->proof_of_payment != null) {
                $fileUrl = FileUploadHelper::multipleStringFileUpload($request->proof_of_payment, "Invoice");
            }else{
                $fileUrl = null;
            }

            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            }else{
                $signatureUrl = null;
            }


            if($request->request_type === "Invoice"){
                $totalAmountToBePaid = 0.0;

                $invoiceIds = [];
            
                $invoicesPayload = $request->invoice;
                foreach ($invoicesPayload as $invoice) {
                    $invoiceIds[] = $invoice['invoice_id'];
                    $totalAmountToBePaid += (float)$invoice["amount_to_record"];
                }

                $invoices = Invoice::whereIn("id", $invoiceIds)->get();
                if($invoices->isEmpty()){
                    return JsonResponser::send(true, "Record not found.", null, 400);
                }


                $receiptID = UniqueIDHelper::generateConfiguredReceiptID();       //$this->generateReceiptID();

                //Generate receipt for that payment
                //In record payment feature, invoice id is tied to the receipt
                $receipt = Receipt::create([
                    'customer_id' => $request->customer_id,
                    // 'store_id' => $request->store_id, //invoice not tied to store
                    // 'invoice_id' => $getInitialInvoice->id, 
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $totalAmountToBePaid,
                    'balance' => 0.00, 
                    'proof_of_payment' => $fileUrl,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    'file' => $fileUrl,
                    'signature' => $userInstance->signature ?? 'signature',
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,

                    //bank id, payment method, transactionID and paymentID needed for advance payment
                    'bank_id' => $request->bank_id ?? null,
                    'account_id' => $request->account_id,
                    'payment_method' => $request->payment_method ?? null,
                    'transactionID' => $request->transactionID ?? null,
                    'paymentID' => $request->paymentID ?? null,
                    'draft_status' => "Sent",
                    'staff_id' => $userId,
                ]);


                $receiptHistory = ReceiptHistory::create([
                    'customer_id' => $request->customer_id,
                    'receipt_id' => $receipt->id,
                    // 'store_id' => $request->store_id, //invoice not tied to store
                    // 'invoice_id' => $getInitialInvoice->id,
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    "due_date" => $request->due_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $totalAmountToBePaid,
                    'balance' => 0.00, //balance is current amount due
                    'proof_of_payment' => $request->proof_of_payment,
                    'file' => $fileUrl,
                    'signature' => $userInstance->signature ?? 'signature',
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,
                    'draft_status' => "Sent",

                    //bank id, payment method, transactionID and paymentID needed for advance payment
                    'bank_id' => $request->bank_id ?? null,
                    'account_id' => $request->account_id,
                    'payment_method' => $request->payment_method ?? null,
                    'transactionID' => $request->transactionID ?? null,
                    'paymentID' => $request->paymentID ?? null,
                    'staff_id' => $userId,
                ]);


                foreach ($invoicesPayload as $key => $invoice) {
                    $getInitialInvoice = Invoice::where("id", $invoice['invoice_id'])->first();

                    if (!$getInitialInvoice) {
                        return JsonResponser::send(true, "Record not found.", null, 200);
                    }
        
                    if($getInitialInvoice->share_status == "Draft"){
                        return JsonResponser::send(true, "You cannot record payment for a draft invoice.", null, 200);
                    }

                    //get the last payment that has been made on the invoice
                    $lastInvoicePaymentForInvoiceID = InvoicePayment::where("invoice_id", $getInitialInvoice->id)->latest()->first();

                    //fetch amount due from last payment, if none, use the amount billable on the initial invoice
                    $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable;
                    
                
                    if($invoice['amount_to_record'] > $amountToBill){
                        return JsonResponser::send(true, "You cannot record amount above the amount due.", null, 200);
                    }

                    $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $invoice['amount_to_record'];
                    // $amountPaid = $getInitialInvoice->amount_paid == 0.00  && $lastInvoicePaymentForInvoiceID->amount_paid == null ? $request->amount_to_record : $lastInvoicePaymentForInvoiceID->amount_paid;
                    $currentAmountDue = $amountToBill - $invoice['amount_to_record'];


                    $today = Carbon::now();

                    /**
                     * Create Invoice Payment
                     * Update Main Invoice
                     * Create a receipt
                     */
                    $invoicePayment = InvoicePayment::create([
                        'customer_id' => $request->customer_id,
                        'invoice_id' => $getInitialInvoice->id,
                        'bank_id' => $request->bank_id,
                        'account_id' => $request->account_id,
                        'payment_method' => $request->payment_method,
                        'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                        'amount_paid' => $invoice['amount_to_record'],
                        'amount_due' => $currentAmountDue,
                        'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                        'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                        'transactionID' => $request->transactionID,
                        'paymentID' => $request->paymentID,
                        'proof_of_payment' => $fileUrl,
                        'staff_id' => $userId,
                    ]);

                
                    $getInitialInvoice->update([
                        'amount_paid' => $getInitialInvoice->amount_paid + $invoice['amount_to_record'],
                        'amount_due' => $currentAmountDue,
                        'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                        'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                    ]);
            
                    //Profit Center Helper Depending on Persianas Logic
                    $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($invoice['amount_to_record'], $profitCenterId, $getInitialInvoice->id, $accountId);
                    if ($createPaymentEntries !== null) {
                        return JsonResponser::send(true, $createPaymentEntries, null, 200);
                    }

                    $receiptInvoice = ReceiptInvoice::create([
                        'receipt_id' => $receipt->id,
                        'invoice_id' => $invoice['invoice_id'],
                        'staff_id' => $userId
                    ]);

                }
            }else{
                $receipt = Receipt::create([
                    'customer_id' => $request->customer_id,
                    // 'store_id' => $request->store_id, //receipt not tied to store
                    // 'invoice_id' => $getInitialInvoice->id,
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    "due_date" => $request->due_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $request->value,
                    'balance' => $request->value,
                    'proof_of_payment' => $fileUrl,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    'file' => $fileUrl,
                    'signature' => $signatureUrl,
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,

                    //bank id, payment method, transactionID and paymentID needed for advance payment
                    'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : null,
                    'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : null,
                    'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                    'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                    'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                    'staff_id' => $userId,
                ]);
            
                $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($request->value, $profitCenterId, null, $request->account_id);
                if ($createPaymentEntries !== null) {
                    return JsonResponser::send(true, $createPaymentEntries, null, 200);
                }

                $receiptHistory = ReceiptHistory::create([
                    'customer_id' => $request->customer_id,
                    // 'store_id' => $request->store_id, //receipt not tied to store
                    'receipt_id' => $receipt->id,
                    'invoice_id' => null,
                    'receiptID' => $receiptID,
                    'issued_date' => $request->issued_date,
                    "due_date" => $request->due_date,
                    'description' => $request->description,
                    'email' => $request->email,
                    'value' => $request->value,
                    'balance' => $request->value,
                    'proof_of_payment' => $request->proof_of_payment,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    'file' => $fileUrl,
                    'signature' => $signatureUrl,
                    'billing_address' => $request->billing_address,
                    'shipping_address' => $request->shipping_address,

                    'bank_id' => $request->bank_id ?? null,
                    'account_id' => $request->account_id ?? null,
                    'staff_id' => $userId,
                ]);
            }

        
            $currentUserInstance = UserMgtHelper::userInstance();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $receipt->id,
                'action_type' => "Models\Finance\Receipt",
                'log_name' => "Receipt created Successfully",
                'description' => "Receipt created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Receipt created successfully', $receipt, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function show($id)
    {
        try {
            
            $record = Receipt::with(['customer', 'staff', 'receiptHistory', 'store', 'invoices'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function showList($id)
    {
        try {
            $record = ReceiptList::where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
    
    public function previewReceiptList($receipt_list_id)
    {
        try {
            $record = ReceiptList::where('id', $receipt_list_id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            $pdf = Pdf::loadView('receipt.receipt', ['record' => $record])->stream();


            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="receipt.pdf"');

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function previewReceipt($receipt_id)
    {
        try {
            $record = Receipt::where('id', $receipt_id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            $settings = FinanceReceiptSettings::first();
        
            if($settings->template == 1 || is_null($settings)){
                //Default
                $pdf = PDF::loadView('receipt.receipt', ['invoice' => $record, 'settings' => $settings])->stream();

                return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="receipt.pdf"');

            }elseif ($settings->template == 2){
                //Classic
                $pdf = PDF::loadView('receipt.receipt2', ['invoice' => $record, 'settings' => $settings])->stream();

                return $pdf->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="receipt.pdf"');

            }else{
                //Modern
                $pdf = PDF::loadView('receipt.receipt3', ['invoice' => $record, 'settings' => $settings])->stream();

                return $pdf->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="receipt.pdf"');
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function downloadReceiptList($receipt_list_id)
    {
        $record = ReceiptList::where('id', $receipt_list_id)->first();

        if (!$record) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $pdf = Pdf::loadView('receipt.receipt', ['record' => $record]);

        $filename = 'receipt.pdf';

        return $pdf->download($filename);
    }

    public function downloadReceipt($receipt_id)
    {
        $record = ReceiptList::where('id', $receipt_id)->first();

        if (!$record) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $settings = FinanceReceiptSettings::first();
        
        if($settings->template == 1 || is_null($settings)){
            //Default
            $pdf = PDF::loadView('receipt.receipt', ['receipt' => $record, 'settings' => $settings]);
            $filename = 'receipt.pdf';
            return $pdf->download($filename);
        }elseif ($settings->template == 2){
            //Classic
            $pdf = PDF::loadView('receipt.receipt2', ['receipt' => $record, 'settings' => $settings]);
            $filename = 'receipt.pdf';
            return $pdf->download($filename);
        }else{
            //Modern
            $pdf = PDF::loadView('receipt.receipt3', ['receipt' => $record, 'settings' => $settings]);
            $filename = 'receipt.pdf';
            return $pdf->download($filename);
        }
    }


    public function unallocatedInvoiceReceipt($id)
    {
        try {
            $unallocatedReceipts = Receipt::where("balance", '>', 0)->where("customer_id", $id)->get();
            $unallocatedInvoices = Invoice::where("amount_due", '>', 0)->where("customer_id", $id)->get();  
            $unallocatedReceiptsCount = Receipt::where("balance", '>', 0)->where("customer_id", $id)->count();
            $unallocatedInvoicesCount = Invoice::where("amount_due", '>', 0)->where("customer_id", $id)->count();
            $unallocatedReceiptsSum = Receipt::where("balance", '>', 0)->where("customer_id", $id)->sum('balance');
            $unallocatedInvoicesSum = Invoice::where("amount_due", '>', 0)->where("customer_id", $id)->sum('amount_due');

            $data = [
                'unallocatedInvoicesCount' =>  $unallocatedInvoicesCount,
                'unallocatedReceiptsCount' =>  $unallocatedReceiptsCount,
                'unallocatedInvoicesSum' =>  $unallocatedInvoicesSum,
                'unallocatedReceiptsSum' =>  $unallocatedReceiptsSum,
                'unallocatedInvoices' =>  $unallocatedInvoices,
                'unallocatedReceipts' =>  $unallocatedReceipts
            ];

            return JsonResponser::send(false, "Record(s) found successfully", $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function receiptInvoiceAllocation(Request $request, $id)
    {
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;
        
        try {
            //id is customer id

            //invoices to pay
            $amountToPay = $request->json('invoicesToPay');
            $totalAmountToPayJson = 0;
            foreach ($amountToPay as $key => $item) {
                $totalAmountToPayJson += $item['amount'];
            }
            $totalAmountToPay = $totalAmountToPayJson;
            
            //receipts to reduce
            $amountToReduce = $request->json('amountsToReduce');
            $totalAmountToReduceJson = 0;
            foreach ($amountToReduce as $key => $item) {
                $totalAmountToReduceJson += $item['amount'];
            }
            $totalAmountToReduce = $totalAmountToReduceJson;


            // Verify that the total amounts match
            if ($totalAmountToPay !== $totalAmountToReduce) {
                return JsonResponser::send(true, 'Account addition and subtraction not balanced', null, 200);
            }
            
            // Retrieve unallocated invoices and receipts
            $unallocatedInvoices = Invoice::where('amount_due', '>', 0)
                ->where('customer_id', $id)
                ->get();
            
            $unallocatedReceipts = Receipt::where('balance', '>', 0)
                ->where('customer_id', $id)
                ->get();
            
            foreach ($amountToPay as $inv) {
                // Retrieve the invoice associated with this payment
                $invoice = Invoice::find($inv['id']);
                
                if (!$invoice) {
                    continue; // Skip this payment if the associated invoice is not found
                }
    
                $lastPayment = InvoicePayment::where('invoice_id', $invoice->id)
                    ->orderBy('created_at', 'desc')
                    ->first();
            
                $amountToBill = $lastPayment ? $lastPayment->amount_due : $invoice->amount_due;
            
                // Calculate the amount to be paid for this invoice
                $invoiceEntry = current(array_filter($amountToPay, function ($invoice_entered) use ($invoice) {
                    return $invoice_entered['id'] == $invoice->id;
                }));
                
                // If a payment entry is found, get the 'amount' field; otherwise, use 0
                $amountToBePaidEntry = $invoiceEntry ? $invoiceEntry['amount'] : 0;
                
                $amountToBePaidEntry = min($amountToBePaidEntry, $amountToBill);
                
                $currentAmountDue = max(0.00, $amountToBill - $amountToBePaidEntry); // Ensure it's not negative
                // $currentAmountDue = $amountToBill - $amountToBePaidEntry;
            
                // Update the invoice's fields
                $invoice->amount_paid += $amountToBePaidEntry;
                $invoice->amount_due = $currentAmountDue;
                
                
                if ($invoice->amount_due <= 0.00) {
                    $invoice->payment_status = 'Paid' ?? 'Partial Payment';
                }
            
                $invoice->save();
                
                $today = Carbon::now();
            
                // Create a record in the InvoicePayment table
                InvoicePayment::create([
                    'customer_id' => $invoice->customer_id,
                    'invoice_id' => $invoice->id,
                    'bank_id' => $request->bank_id ?? null,
                    'payment_method' => $request->payment_method ?? null,
                    'amount_billable' => $lastPayment->amount_due ?? $invoice->amount_billable,
                    'amount_paid' => $amountToBePaidEntry,
                    'amount_due' => $currentAmountDue,
                    'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                    'status' => ($invoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                    'transactionID' => $request->transactionID ?? null,
                    'paymentID' => $request->paymentID ?? null,
                    'proof_of_payment' => $fileUrl ?? null,
                    'staff_id' => $userId,
                ]);
            
                // Update the total amount to pay
                $totalAmountToPay -= $amountToBePaidEntry;
            
                // If there's nothing more to pay, break the loop
                if ($totalAmountToPay === 0) {
                    break;
                }
            }
            
            
            foreach ($amountToReduce as $rpt) {
                $receipt = Receipt::find($rpt['id']);
                
                if (!$receipt) {
                    continue;
                }
                
                $receiptEntry = current(array_filter($amountToReduce, function ($receipt_entered) use ($receipt) {
                    return $receipt_entered['id'] == $receipt->id;
                }));
                
                // If a reduction entry is found, get the 'amount' field; otherwise, use 0
                $amountToReduceEntry = $receiptEntry ? $receiptEntry['amount'] : 0;
                
                $amountToReduceEntry = min($amountToReduceEntry, $receipt->balance);
                
                $currentBalance = max(0.00, $receipt->balance - $amountToReduceEntry); // Ensure it's not negative
                // $currentBalance = $receipt->balance - $amountToReduceEntry;
        
                // Update the receipt's balance
                $receipt->balance = $currentBalance;
                $receipt->save();
        
                // Update the total amount to reduce
                $totalAmountToReduce -= $amountToReduceEntry;
        
                // If there's nothing more to reduce, break the loop
                if ($totalAmountToReduce === 0) {
                    break;
                }
            }
            
            
            $remainingInvoiceAmounts = [];
            foreach ($amountToPay as $invoice) {
                $remainingInvoiceAmounts[$invoice['id']] = $invoice['amount'];
            }
            
            $associations = [];
            
            foreach ($amountToReduce as $receipt) {
                $receiptAmount = $receipt['amount'];
                foreach ($remainingInvoiceAmounts as $invoiceId => $remainingAmount) {
                    if ($receiptAmount > 0) {
                        if ($receiptAmount >= $remainingAmount) {
                            $associations[] = [
                                'invoice_id' => $invoiceId,
                                'receipt_id' => $receipt['id'],
                                'amount' => $remainingAmount,
                                'staff_id' => $userId,
                            ];
                            $receiptAmount -= $remainingAmount;
                            $remainingInvoiceAmounts[$invoiceId] = 0;
                        } else {
                            $associations[] = [
                                'invoice_id' => $invoiceId,
                                'receipt_id' => $receipt['id'],
                                'amount' => $receiptAmount,
                                'staff_id' => $userId,
                            ];
                            $remainingInvoiceAmounts[$invoiceId] -= $receiptAmount;
                            break;
                        }
                    }
                }
            }
            
            // Insert associations into the ReceiptInvoice table
            foreach ($associations as $association) {
                ReceiptInvoice::create($association);
            }
            
            
            return JsonResponser::send(false, 'Receipt Invoice Allocation successful', null, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
        
    }



    public function createPaymentReceived(Request $request)
    {
        $validate = $this->validatePaymentReceived($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, 'Validation Error', $validate->errors(), 422);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            if ($file = $request->proof_of_payment != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($file, "Invoice");
            }else{
                $fileUrl = null;
            }

            $getInitialInvoice = Invoice::findOrFail($request->invoice_id);
            $lastInvoicePaymentForInvoiceID = InvoicePayment::where("invoice_id", $getInitialInvoice->id)->latest()->first();

            $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable;
            $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $request->amount_to_record;
            // $amountPaid = $getInitialInvoice->amount_paid == 0.00  && $lastInvoicePaymentForInvoiceID->amount_paid == null ? $request->amount_to_record : $lastInvoicePaymentForInvoiceID->amount_paid;
            $currentAmountDue = $amountToBill - $request->amount_to_record;


            $today = Carbon::now();

            $invoicePayment = InvoicePayment::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $getInitialInvoice->id,
                'bank_id' => $request->bank_id,
                'payment_method' => $request->payment_method,
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                'amount_paid' => $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                'transactionID' => $request->transactionID,
                'paymentID' => $request->paymentID,
                'proof_of_payment' => $fileUrl,
                'staff_id' => $userId,
            ]);

           
            $getInitialInvoice->update([
                'amount_paid' => $getInitialInvoice->amount_paid + $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
            ]);




            $receiptID = UniqueIDHelper::generateConfiguredReceiptID(); 

            //Generate receipt for that payment
            //In record payment feature, invoice id is tied to the receipt
            $receipt = Receipt::create([
                'customer_id' => $request->customer_id,
                // 'store_id' => $request->store_id, //invoice not tied to store
                'invoice_id' => $getInitialInvoice->id, 
                'receiptID' => $receiptID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'value' => $request->amount_to_record,
                'balance' => $currentAmountDue, //balance is current amount due
                'proof_of_payment' => $fileUrl,
                // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $userInstance->signature ?? 'signature',
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,

                //bank id, payment method, transactionID and paymentID needed for advance payment
                'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : null,
                'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : null,
                'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                'staff_id' => $userId,
            ]);


            $receipt = ReceiptHistory::create([
                'customer_id' => $request->customer_id,
                'receipt_id' => $receipt->id,
                // 'store_id' => $request->store_id, //invoice not tied to store
                'invoice_id' => $getInitialInvoice->id,
                'receiptID' => $receiptID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'value' => $request->amount_to_record,
                'balance' => $currentAmountDue, //balance is current amount due
                'proof_of_payment' => $request->proof_of_payment,
                // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $userInstance->signature ?? 'signature',
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,

                //bank id, payment method, transactionID and paymentID needed for advance payment
                'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : null,
                'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : null,
                'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                'staff_id' => $userId,
            ]);

       
            if($request->is_published == 1){
                //Profit Center Helper Depending on Persianas Logic
                $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($request->amount_to_record, $request->profit_center_id, $getInitialInvoice->id, $request->bank_id);
                if ($createPaymentEntries !== null) {
                    return JsonResponser::send(true, $createPaymentEntries, null, 200);
                }
            }
        


            

           

            // $staffInfo = Employee::where('id', $userId)->first();
            // $emails = $request->email;

            // $maildata = [
            //     'signature' => $staffInfo->signature,
            //     'customer_id' => $request->customer_id,
            //     'invoiceID' => $invoiceID,
            //     'issued_date' => $request->issued_date,
            //     "due_date" => $request->due_date,
            //     'description' => $request->description,
            //     'sub_total' => $request->sub_total,
            //     'shipping_charge' => (!isset($request->shipping_charge)) ? 0 : $request->shipping_charge,
            //     'amount_billable' => $amount_billable,
            //     'amount_paid' => $request->amount_paid,
            //     'amount_due' => $amount_due,
            // ];

            // Mail::to($emails->email)->send(new InvoiceEmail($maildata));
            // var_dump( Mail:: failures());

            $currentUserInstance = UserMgtHelper::userInstance();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoicePayment->id,
                'action_type' => "Models\Finance\InvoicePayment",
                'log_name' => "Invoice created Successfully",
                'description' => "Invoice created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Invoice created successfully', $invoicePayment, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
            // return JsonResponser::send(true, 'Internal Server error', [], 500);
        }
    }


    /**
     * Validate all requests while creating receipt
     */

    public function validateCreateReceiptBasicInfo(Request $request)
    {
        try {
            $validateRules = $this->validateCreateReceiptBasicRequest($request);
            if ($validateRules->fails()) {
                return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
            }
            return JsonResponser::send(false, "Receipt basic details validated successfully", $request, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    private function validateCreateReceiptBasicRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
            'customer_id' => 'required|exists:users,id',
            'store_id' => 'required|exists:stores,id',
            'receipt_type' => 'required|string',
            'issued_date' => 'required|date',
            'comment' => 'nullable|string',
            'value' => 'required|string',
            'billing_address' => 'nullable|string',
            'proof_of_payment' => 'nullable|string',
            'signature' => 'required|string',
            'shipping_address' => 'nullable|string',
            'invoice' => 'nullable|array',
            'invoice.*.invoice_id' => 'nullable|exists:invoices,id',
            ];
        }else{
            $rules =  [
                'customer_id' => 'required|exists:users,id',
                'store_id' => 'required|exists:stores,id',
                'receipt_type' => 'required|string',
                'issued_date' => 'required|date',
                'comment' => 'required|string',
                'value' => 'required|string',
                'proof_of_payment' => 'nullable|string',
                'signature' => 'required|string',
                'billing_address' => 'nullable|string',
                'shipping_address' => 'nullable|string',
                'invoice' => 'nullable|array',
                'invoice.*.invoice_id' => 'nullable|exists:invoices,id',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }


    /**
     * Validate Email, Signature and File
    */
    public function validateCreateReceiptOtherInfo(Request $request)
    {
        try {
            $validateRules = $this->validateCreateInvoiceOtherInfoRequest($request);
            if ($validateRules->fails()) {
                return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
            }
            return JsonResponser::send(false, "Invoice email, file and signature validated successfully", $request, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    private function validateCreateInvoiceOtherInfoRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'email' => 'required',
                'file' => 'nullable|string',
                'signature' => 'nullable|string',
            ];
        }else{
            $rules =  [
                'email' => 'required',
                'file' => 'nullable|string',
                'signature' => 'nullable|string',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }
     
    private function validatePaymentReceived(Request $request)
    {
        $rules = [
            'customer_id' => 'required|exists:users,id',
            'invoice_id' => 'required|exists:invoices,id',
            'bank_id' => 'required|exists:finance_chart_of_accounts,id',
            'payment_method' => 'required',
            'amount_to_record' => 'required|numeric|min:0',
            'transactionID' => 'required',
            'paymentID' => 'required',
            'proof_of_payment' => 'nullable',
        ];

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }
}
