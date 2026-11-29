<?php

namespace App\Http\Controllers\v2\Finance\Sales;

use Illuminate\Support\Facades\URL;
use Damoscky\AccountingFinance\Exports\Finance\InvoiceReportExport;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\ProfitCenterHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\SalesInvoiceBadDebtHelper;
use Damoscky\AccountingFinance\Helpers\SalesInvoiceBadDebtTwoHelper;
use Damoscky\AccountingFinance\Helpers\SalesInvoiceCreateHelper;
use Damoscky\AccountingFinance\Helpers\SalesInvoiceCreateTwoHelper;
use Damoscky\AccountingFinance\Helpers\SalesInvoicePaymentHelper;
use Damoscky\AccountingFinance\Helpers\SalesInvoicePaymentTwoHelper;
use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Illuminate\Routing\Controller as BaseController;
use Damoscky\AccountingFinance\Mail\Finance\InvoiceEmail;
use Damoscky\AccountingFinance\Models\Finance\Invoice;
use Damoscky\AccountingFinance\Models\Finance\InvoiceHistory;
use Damoscky\AccountingFinance\Models\Finance\InvoicePayment;
use Damoscky\AccountingFinance\Models\Finance\InvoiceProduct;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Mail\PaymentReminderEmail;
use Damoscky\AccountingFinance\Mail\SingleSalesInvoiceInformationEmail;
use Damoscky\AccountingFinance\Models\Finance\AccountEntrySettingsSalesInvoice;
use Damoscky\AccountingFinance\Models\Finance\Accounting\FinanceAccountEntry;
use Damoscky\AccountingFinance\Models\Finance\Accounting\FinanceJournalEntry;
use Damoscky\AccountingFinance\Models\Finance\Receipt;
use Damoscky\AccountingFinance\Models\Finance\ReceiptHistory;
use Damoscky\AccountingFinance\Models\Finance\SalesInvoiceAccountEntry;
use Damoscky\AccountingFinance\Models\Finance\Settings\FinanceInvoiceSettings;
use Damoscky\AccountingFinance\Models\Inventory\InventoryProduct;
use Damoscky\AccountingFinance\Models\Product;

class FinanceSalesInvoiceController extends BaseController
{

    public function dashboardStats(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $today = Carbon::today();
            $sevenDaysAgo = Carbon::now()->subDays(7);
            $yesterdayStartDate = Carbon::yesterday()->startOfDay();
            $yesterdayEndDate = Carbon::yesterday()->endOfDay();

            $dateFilter = $request->date_filter;
            $is_recurring = false; // (int)$request->is_recurring;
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

            $allInvoice = Invoice::where("is_recurring", $is_recurring)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })->count();

            $invoiceCreatedByMe = Invoice::where("is_recurring", $is_recurring)->where('staff_id', $userId)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })->count();

            $invoiceCreatedByOthers = Invoice::where("is_recurring", $is_recurring)->where('staff_id', '!=', $userId)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })->count();     

            $invoiceEditedByMe = InvoicePayment::where('staff_id', $userId)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })->count();

            $invoiceEditedByOthers = InvoicePayment::where('staff_id', '!=', $userId)->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })->count();     



            $invoiceIssued = Invoice::where("is_recurring", $is_recurring)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $todayInvoice = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', Carbon::today())->count();
            $yesterdayInvoice = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();
            $differenceYesterdayAndTodayInvoice = $todayInvoice - $yesterdayInvoice;
            if($yesterdayInvoice != 0){
                $todayInvoicePercentageChange = ($differenceYesterdayAndTodayInvoice / $yesterdayInvoice) * 100;
            }else{
                if ($todayInvoice > 0) {
                    $todayInvoicePercentageChange = 100; 
                } elseif ($todayInvoice < 0) {
                    $todayInvoicePercentageChange = -100;
                } else {
                    $todayInvoicePercentageChange = 0;
                }
            }
            $todayInvoicePercentageChangeDecimalPlace = (float) $todayInvoicePercentageChange;
            // $todayInvoicePercentageChangeDecimalPlace = number_format((float)$todayInvoicePercentageChange, 1, '.', '');



            $invoiceTotalValue = Invoice::where("is_recurring", $is_recurring)->where('created_at', '>=', $carbonDateFilter)->sum('amount_billable');
            $todayInvoiceTotalValue = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', Carbon::today())->sum('amount_billable');
            $yesterdayInvoiceTotalValue = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_billable');
            $differenceYesterdayAndTodayInvoiceValue = $todayInvoiceTotalValue - $yesterdayInvoiceTotalValue;
            if($yesterdayInvoiceTotalValue != 0){
                $todayInvoiceValuePercentageChange = ($differenceYesterdayAndTodayInvoiceValue / $yesterdayInvoiceTotalValue) * 100;
            }else{
                if ($todayInvoiceTotalValue > 0) {
                    $todayInvoiceValuePercentageChange = 100; 
                } elseif ($todayInvoiceTotalValue < 0) {
                    $todayInvoiceValuePercentageChange = -100;
                } else {
                    $todayInvoiceValuePercentageChange = 0;
                }
            }
            $todayInvoiceValuePercentageChangeDecimalPlace = (float) $todayInvoiceValuePercentageChange;
            // $todayInvoiceValuePercentageChangeDecimalPlace = number_format((float)$todayInvoiceValuePercentageChange, 1, '.', '');



            $amountOutstanding = Invoice::where("is_recurring", $is_recurring)->where('created_at', '>=', $carbonDateFilter)->sum('amount_due');
            $todayAmountOutstanding = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', Carbon::today())->sum('amount_due');
            $yesterdayAmountOutstanding = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_due');
            $differenceYesterdayAndTodayAmountOutstanding = $todayAmountOutstanding - $yesterdayAmountOutstanding;

            if($yesterdayAmountOutstanding != 0){
                $todayAmountOutstandingPercentageChange = ($differenceYesterdayAndTodayAmountOutstanding / $yesterdayAmountOutstanding) * 100;
            }else{
                if ($todayAmountOutstanding > 0) {
                    $todayAmountOutstandingPercentageChange = 100; 
                } elseif ($todayAmountOutstanding < 0) {
                    $todayAmountOutstandingPercentageChange = -100;
                } else {
                    $todayAmountOutstandingPercentageChange = 0;
                }
            }
            $todayAmountOutstandingPercentageChangeDecimalPlace = (float) $todayAmountOutstandingPercentageChange;
            // $todayAmountOutstandingPercentageChangeDecimalPlace = number_format((float)$todayAmountOutstandingPercentageChange, 1, '.', '');



            $amountPaid = Invoice::where("is_recurring", $is_recurring)->where('created_at', '>=', $carbonDateFilter)->sum('amount_paid');
            $todayAmountPaid = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', Carbon::today())->sum('amount_paid');
            $yesterdayAmountPaid = Invoice::where("is_recurring", $is_recurring)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_paid');
            $differenceYesterdayAndTodayAmountPaid = $todayAmountPaid - $yesterdayAmountPaid;

            if($yesterdayAmountPaid != 0){
                $todayAmountPaidPercentageChange = ($differenceYesterdayAndTodayAmountPaid / $yesterdayAmountPaid) * 100;
            }else{
                if ($todayAmountPaid > 0) {
                    $todayAmountPaidPercentageChange = 100; 
                } elseif ($todayAmountPaid < 0) {
                    $todayAmountPaidPercentageChange = -100;
                } else {
                    $todayAmountPaidPercentageChange = 0;
                }
            }
            $todayAmountPaidPercentageChangeDecimalPlace = (float) $todayAmountPaidPercentageChange;
            // $todayAmountPaidPercentageChangeDecimalPlace = number_format((float)$todayAmountPaidPercentageChange, 1, '.', '');


            $data = [
                'allInvoice' => $allInvoice,
                'invoiceCreatedByMe' => $invoiceCreatedByMe,
                'invoiceCreatedByOthers' => $invoiceCreatedByOthers,
                'invoiceEditedByMe' => $invoiceEditedByMe,
                'invoiceEditedByOthers' => $invoiceEditedByOthers,
                
                'invoiceIssued' => $invoiceIssued,
                'todayInvoicePercentageChangeDecimalPlace' => $todayInvoicePercentageChangeDecimalPlace,

                'invoiceTotalValue' => number_format((float)$invoiceTotalValue, 2, '.', ''),
                'todayInvoiceValuePercentageChangeDecimalPlace' => $todayInvoiceValuePercentageChangeDecimalPlace,

                'amountOutstanding' => number_format((float)$amountOutstanding, 2, '.', ''),
                'todayAmountOutstandingPercentageChangeDecimalPlace' => $todayAmountOutstandingPercentageChangeDecimalPlace,
                
                'amountPaid' => number_format((float)$amountPaid, 2, '.', ''),
                'todayAmountPaidPercentageChangeDecimalPlace' => $todayAmountPaidPercentageChangeDecimalPlace,
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allInvoices(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $dateFilter = $request->date_filter;
        $alphabetically = $request->alphabetically;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;
        $is_recurring = (int)$request->is_recurring;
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
            $invoice = Invoice::with(['customer', 'staff', 'invoiceProducts', 'invoicePayment', 'profitCenter'])
                ->where("is_recurring", $is_recurring)
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($alphabetically, function($query) {
                    return $query->orderBy('invoiceID', 'asc');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($amountDueAscending, function ($query) {
                    return $query->orderBy('amount_due', 'ASC');
                })
                ->when($amountDueDescending, function ($query) {
                    return $query->orderBy('amount_due', 'DESC');
                })
                ->when($dateDueAscending, function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })
                ->when($dateDueDescending, function ($query) {
                    return $query->orderBy('due_date', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('created_at', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('created_at', 'desc');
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
                ->orderBy('id', 'DESC')
                ->paginate(10);

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allInvoicesByMe(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $dateFilter = $request->date_filter;
        $is_recurring= (int)$request->is_recurring;
        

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
            $invoice = Invoice::where('staff_id', $userId)
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])
                ->where("is_recurring", $is_recurring)
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($amountDueAscending, function ($query) {
                    return $query->orderBy('amount_due', 'ASC');
                })
                ->when($amountDueDescending, function ($query) {
                    return $query->orderBy('amount_due', 'DESC');
                })
                ->when($dateDueAscending, function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })
                ->when($dateDueDescending, function ($query) {
                    return $query->orderBy('due_date', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->orderBy('created_at', 'DESC')
                ->paginate(10);

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allInvoicesByOthers(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $dateFilter = $request->date_filter;
        $is_recurring= (int)$request->is_recurring;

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
            $invoice = Invoice::where('staff_id', '!=', $userId)->orderBy('id', 'DESC')
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])
                ->where("is_recurring", $is_recurring)
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($amountDueAscending, function ($query) {
                    return $query->orderBy('amount_due', 'ASC');
                })
                ->when($amountDueDescending, function ($query) {
                    return $query->orderBy('amount_due', 'DESC');
                })
                ->when($dateDueAscending, function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })
                ->when($dateDueDescending, function ($query) {
                    return $query->orderBy('due_date', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->paginate(10);

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', [], 500);
        }
    }

    public function allInvoicesByCustomerIDPaginated(Request $request, $id)
    {   
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }     

        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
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

        try {
            $invoice = Invoice::where('customer_id', $id)
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'profitCenter'])
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($amountDueAscending, function ($query) {
                    return $query->orderBy('amount_due', 'ASC');
                })
                ->when($amountDueDescending, function ($query) {
                    return $query->orderBy('amount_due', 'DESC');
                })
                ->when($dateDueAscending, function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })
                ->when($dateDueDescending, function ($query) {
                    return $query->orderBy('due_date', 'DESC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->orderBy('created_at', 'DESC')
                ->paginate(10);

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allInvoicesByCustomerIDNotPaginated(Request $request, $id)
    {  
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }      

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $invoice = Invoice::where('customer_id', $id)
                ->get();

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function exportInvoices(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;
        $is_recurring= (int)$request->is_recurring;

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
            $invoice = Invoice::with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])->orderBy('id', 'DESC')
            ->where("is_recurring", $is_recurring)
            ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($amountDueAscending, function ($query) {
                    return $query->orderBy('amount_due', 'ASC');
                })
                ->when($amountDueDescending, function ($query) {
                    return $query->orderBy('amount_due', 'DESC');
                })
                ->when($dateDueAscending, function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })
                ->when($dateDueDescending, function ($query) {
                    return $query->orderBy('due_date', 'DESC');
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

            if ($invoice->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }
            return Excel::download(new InvoiceReportExport($invoice), 'invoicereportdata.xlsx');

            return JsonResponser::send(false, $invoice->count() . ' Invoice(s) Available', $invoice);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    

    public function createInvoice(Request $request)
    {    
        if(!auth()->user()->hasPermission('create.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            // $customer = User::findOrFail($request->customer_id);
            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $salesAccountID = $request->sales_account_id;

            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            }else{
                $signatureUrl = null;
            }

            if ($file = $request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "Invoice");
            }else{
                $fileUrl = null;
            }

            
            $invoiceID = UniqueIDHelper::generateConfiguredInvoiceID();               //$this->generateInvoiceID();
            $invoice = Invoice::create([
                'customer_id' => $request->customer_id,
                'invoiceID' => $invoiceID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'account_id' => $request->sales_account_id,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'currency_amount' =>  $this->productsCostOfGoodsTotal($request->products),      //$request->currency_amount,
                'transaction_value' => $this->productsCostOfGoodsTotal($request->products), //$request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'link' => 'inv_'.now().'.pdf',
                'staff_id' => $userId,
            ]);
            
            $subTotal = 0;
            foreach ($request->products as $product) {
                $inventoryInfo = InventoryProduct::where("id", $product['product_id'])->first();

                if(!$inventoryInfo) {
                    return JsonResponser::send(true, "Product(s) not found.", null, 200);
                }

                $inventoryPrice = $inventoryInfo->retail_price;
                $inventoryCostPerProduct = $inventoryInfo->cost_unit;

                if($product['quantity'] > $inventoryInfo->available_quantity){
                    return JsonResponser::send(true, "Quantity of item greater than available quantity with name - " .$inventoryInfo->product_name ." and Inventory ID - " .$inventoryInfo->id, null, 200);
                }

                //Discounted Amount and Vat already inclusive in Product Price
                $discountAmount = 0.00;
                $vat =  0.00;

        
				$invoiceProduct = InvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $invoice->id,
                    'unit_price' => $inventoryPrice,
                    'discount_amount' => $discountAmount,
                    'quantity' => $product['quantity'],
                    'vat' => $vat,
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100),
                    'staff_id' => $userId,
				]);

                // $data = [
                //     'product_id' => $product['product_id'],
                //     'quantity' => $product['quantity'],
                //     'in_stock' => $inventoryInfo->available_quantity > $product['quantity'],
                //     'quantity_purchased' => intval($inventoryInfo->quantity_purchased + $product['quantity']),
                //     "available_quantity" => $inventoryInfo->available_quantity - $product['quantity']
                // ];

                // UpdateInventoryInFinanceInvoiceJob::dispatch($data);
                    
                //update subTotal
                
                
                $subTotal += (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100);
			}


            $amount_billable = $subTotal + $request->shipping_charge;
          
            $invoice->update([
                'amount_billable' => $amount_billable,
                'amount_due' => $amount_billable,
            ]);

            $invoiceHistory = InvoiceHistory::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $invoice->id,
                'invoiceID' => $invoiceID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'current_amount' => $this->productsCostOfGoodsTotal($request->products), //$request->current_amount,
                'transaction_value' => $this->productsCostOfGoodsTotal($request->products), //$request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $userId,
            ]);


            /***
             * Account Entries
             */
             
            if ($request->share_status === "Sent") {
                // $createSalesEntries = SalesInvoiceCreateHelper::createSalesInvoiceAccountEntries($request->transaction_value, $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $invoice->id);
                $createSalesEntries = SalesInvoiceCreateTwoHelper::createSalesInvoiceAccountEntries($this->productsCostOfGoodsTotal($request->products), $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $invoice->id, $salesAccountID, $request->shipping_charge);
                if ($createSalesEntries !== null) {
                    return JsonResponser::send(true, $createSalesEntries, null, 200);
                }
            }

            // $staffInfo = Employee::findOrFail($userId);
            // $emails = collect($request->email)->pluck('address')->toArray();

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
            // ];

            // // Send email to multiple recipients
            // Mail::to($emails)->send(new InvoiceEmail($maildata));
            // // var_dump( Mail:: failures());

            $currentUserInstance = auth()->user();
            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoice->id,
                'action_type' => "Models\Finance\Invoice",
                'log_name' => "Invoice created successfully",
                'description' => "Invoice created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Invoice created successfully', $invoice, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal Server error', $th->getMessage(), 500);
        }
    }
    
    
    protected function productsCostOfGoodsTotal($products)
    {
        $totalCost = 0.00;

        foreach ($products as $productSelected) {
            $product = InventoryProduct::find($productSelected["product_id"]);
            
            if ($product) {
                $unitCost = !empty($product->cost_unit) ? $product->cost_unit : 0.00;
                $totalCost += $unitCost * $productSelected["quantity"];
            }
        }

        return $totalCost;
    }


    public function show($id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            
            $record = Invoice::with(['customer', 'staff', 'invoiceProducts', 'invoicePayment', 'profitCenter', 'salesInvoiceAccountEntry'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('edit.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $record = Invoice::find($id);

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $salesAccountID = $request->sales_account_id;


            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            }else{
                $signatureUrl = $record->signature;
            }

            if ($file = $request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "Invoice");
            }else{
                $fileUrl = $record->file;
            }

            //check if Invoice already has a payment received. If true, return you cannot update this invoice
            $checkRelationship = Invoice::has('invoicePayment')->where("id", $id)->first();
            if($checkRelationship || $record->share_status == "Sent"){
                return JsonResponser::send(true, 'You cannot edit this Invoice. Payment has been recorded or it has been sent to the customer involved', null, 200);
            }

            $checkForJERecord = SalesInvoiceAccountEntry::where("invoice_id", $id)->first();
            if(!is_null($checkForJERecord)){
                $journalEntry = FinanceJournalEntry::find($checkForJERecord->journal_entry_id);

                //delete account entries
                optional($journalEntry->accountEntries())->delete();
                
                //delete profit center transaction
                optional($journalEntry->profitCenterTransaction())->delete();
                
                //Delete sales invoice account entry
                optional($journalEntry->salesInvoiceEntries())->delete();

                 //delete journal entry
                 optional($journalEntry)->delete();
            }
                optional($record->invoiceProducts())->delete();
            


            $record->update([
                'customer_id' => $record->customer_id,
                'invoiceID' => $record->invoiceID,
                'issued_date' => $request->issued_date ?? $record->issued_date,
                "due_date" => $request->due_date ?? $record->due_date,
                'description' => $request->description ?? $record->description,
                'email' => $request->email,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => isset($request->is_recurring) ? 1 : 0,
                'reoccurring_option' => isset($request->is_recurring) ? $request->reoccurring_option : $record->reoccurring_option,
                'reoccurring_figure' => isset($request->is_recurring) ? $request->reoccurring_figure : $record->reoccurring_figure,
                'reoccurring_start_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
                'reoccurring_due_date' => isset($request->is_recurring) ? $request->reoccurring_due_date : $record->reoccurring_due_date,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'staff_id' => $userId,
            ]);

            //return all products initially taken from inventory back to inventory
            // $lastInvoiceProducts = InvoiceProduct::where("invoice_id", $record->id)->get();
            // foreach($lastInvoiceProducts as $product){
            //     $inventoryInfo = InventoryProduct::where("id", $product['inventory_id'])->first();

            //     if(!$inventoryInfo) {
            //         return JsonResponser::send(true, "Product(s) not found.", null, 200);
            //     }

            //     $return_product_data = [
            //         'product_id' => $product['inventory_id'],
            //         'quantity' => $product['quantity'],
            //         'in_stock' => 1,
            //         'quantity_purchased' => intval($inventoryInfo->quantity_purchased - $product['quantity']),
            //         "available_quantity" => $inventoryInfo->available_quantity + $product['quantity']
            //     ];

            //     ReturnInventoryInFinanceInvoiceJob::dispatch($return_product_data);
            // }

            // //delete all previous occurence of the products for that particular invoice
            // foreach($lastInvoiceProducts as $product){
            //     $record->delete();
            // }

            //upate the new products
            $subTotal = 0;
            foreach ($request->products as $product) {
                $inventoryInfo = InventoryProduct::where("id", $product['product_id'])->first();

                if(!$inventoryInfo) {
                    return JsonResponser::send(true, "Product(s) not found.", null, 200);
                }

                $inventoryPrice = $inventoryInfo->retail_price;
                $inventoryCostPerProduct = $inventoryInfo->cost_unit;

                if($product['quantity'] > $inventoryInfo->available_quantity){
                    return JsonResponser::send(true, "Quantity of item greater than available quantity with name - " .$inventoryInfo->product_name ." and Inventory ID - " .$inventoryInfo->id, null, 200);
                }


                //Discount Amount and VAT already inclusive
                $discountAmount = 0.00;
                $vat = 0.00;

				$invoiceProduct = InvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $record->id,
                    'discount_amount' => $discountAmount,
                    'unit_price' => $inventoryPrice,
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100),
                    'quantity' => $product['quantity'],
                    'vat' => $vat,
                    'staff_id' => $userId,
				]);

                $data = [
                    'product_id' => $product['product_id'],
                    'quantity' => $product['quantity'],
                    'in_stock' => $inventoryInfo->available_quantity > $product['quantity'],
                    'quantity_purchased' => intval($inventoryInfo->quantity_purchased + $product['quantity']),
                    "available_quantity" => $inventoryInfo->available_quantity - $product['quantity']
                ];

                // UpdateInventoryInFinanceInvoiceJob::dispatch($data);
                    
                //update subTotal
                $subTotal += (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100);

            };

            $amount_billable = $subTotal + $request->shipping_charge;
          
            $record->update([
                'amount_billable' => $amount_billable,
                'amount_due' => $amount_billable,
            ]);


            $invoiceHistory = InvoiceHistory::create([
                'customer_id' => $record->customer_id,
                'invoiceID' => $record->invoiceID,
                'invoice_id' => $record->id,
                'issued_date' => $request->issued_date ?? $record->issued_date,
                "due_date" => $request->due_date ?? $record->due_date,
                'description' => $request->description ?? $record->description,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'currency_amount' => $request->currency_amount,
                'transaction_value' => $this->productsCostOfGoodsTotal($request->products), //$request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => isset($request->is_recurring) ? 1 : 0,
                'reoccurring_option' => isset($request->is_recurring) ? $request->reoccurring_option : $record->reoccurring_option,
                'reoccurring_figure' => isset($request->is_recurring) ? $request->reoccurring_figure : $record->reoccurring_figure,
                'reoccurring_start_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
                'reoccurring_due_date' => isset($request->is_recurring) ? $request->reoccurring_due_date : $record->reoccurring_due_date,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $userId,
            ]);


            /***
             * Account Entries
             */
            if ($request->share_status === "Sent") {
                // $createSalesEntries = SalesInvoiceCreateHelper::createSalesInvoiceAccountEntries($request->transaction_value, $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $invoice->id);
                $createSalesEntries = SalesInvoiceCreateTwoHelper::createSalesInvoiceAccountEntries($this->productsCostOfGoodsTotal($request->products), $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $record->id, $salesAccountID, $request->shipping_charge);
                if ($createSalesEntries !== null) {
                    return JsonResponser::send(true, $createSalesEntries, null, 200);
                }
            }
        
            // $staffInfo = Employee::findOrFail($userId);
            // $emails = collect($request->email)->pluck('address')->toArray();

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
            // ];

            // // Send email to multiple recipients
            // Mail::to($emails)->send(new InvoiceEmail($maildata));
            // // var_dump( Mail:: failures());

            $currentUserInstance = auth()->user();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\Finance\Invoice",
                'log_name' => "Invoice updated Successfully",
                'description' => "Invoice updated successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Invoice updated successfully', $record, 201);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal Server error', $th->getMessage(), 500);
        }
    }

    public function destroy($id)
    {
        if(!auth()->user()->hasPermission('delete.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = Invoice::find($id);
            if (!$record) {
                return JsonResponser::send(true, 'Invoice not found', null, 200);
            }

            //check if Invoice already has a payment received. If true, return you cannot update this invoice
            $checkRelationship = Invoice::has('invoicePayment')->where("id", $id)->first();
            if($checkRelationship || $record->share_status == "Sent"){
                return JsonResponser::send(true, 'You cannot delete this Invoice. Payment has been recorded or it has been sent to the customer involved', null, 200);
            }

            $checkForJERecord = SalesInvoiceAccountEntry::where("invoice_id", $id)->first();
            if(!is_null($checkForJERecord)){
                $journalEntry = FinanceJournalEntry::find($checkForJERecord->journal_entry_id);

                //delete account entries
                $journalEntry->accountEntries()->delete();
                
                //delete profit center transaction
                $journalEntry->profitCenterTransaction()->delete();
                
                //Delete sales invoice account entry
                $journalEntry->salesInvoiceEntries()->delete();

                 //delete journal entry
                 $journalEntry->delete();
            }

            $currentUserInstance = auth()->user();

            DB::beginTransaction();

            $dataToLog = [
                'causer_id' => auth()->user()->id,
                'action_id' => $record->id,
                'action_type' => "Models\Finance\Invoice",
                'log_name' => "Invoice deleted Successfully",
                'description' => "Invoice deleted Successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);

            $record->delete();
            DB::commit();
            return JsonResponser::send(false, 'Invoice deleted successfully', null);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error!', [], 500);
        }
    }


    public function createPaymentReceived(Request $request)
    {
        if(!auth()->user()->hasPermission('create.financeofficer.sales.invoice')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validatePaymentReceived($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, 'Validation Error', $validate->errors(), 422);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

      
        /**
         * amount billable = amount due + amount paid
         * 20000 = 5000 + 15000
         * amount billable doesnt change on the invoice itself for record purpose. Used amount due to get subsequent amount billable on InvoicePayment table
         * It only changes on the Invoice Payment
         */

        try {
            DB::beginTransaction();

            //user can select bank/cash account
            $accountId = $request->account_id;
            $profitCenterId = $request->profit_center_id;

            if ($file = $request->proof_of_payment != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->proof_of_payment, "Invoice");
            }else{
                $fileUrl = null;
            }

            //get initial invoice
            $getInitialInvoice = Invoice::where("id", $request->invoice_id)->first();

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
            
          
            if($request->amount_to_record > $amountToBill){
                return JsonResponser::send(true, "You cannot record amount above the amount due.", null, 200);
            }
            $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $request->amount_to_record;
            // $amountPaid = $getInitialInvoice->amount_paid == 0.00  && $lastInvoicePaymentForInvoiceID->amount_paid == null ? $request->amount_to_record : $lastInvoicePaymentForInvoiceID->amount_paid;
            $currentAmountDue = $amountToBill - $request->amount_to_record;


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


            $receiptID = UniqueIDHelper::generateConfiguredReceiptID();       //$this->generateReceiptID();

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
                $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($request->amount_to_record, $profitCenterId, $getInitialInvoice->id, $accountId);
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
                'log_name' => "Payment created Successfully",
                'description' => "Payment created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Payment created successfully', $invoicePayment, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    public function dashboardTransactionHistoryStats(Request $request, $id)
    {
        try {
            $dateFilter = $request->date_filter;
            $is_recurring= (int)$request->is_recurring;
 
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

            $allInvoiceTransaction = InvoicePayment::where("invoice_id", $id)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceTransactionCreatedByMe = InvoicePayment::where("invoice_id", $id)->where('staff_id', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceTransactionCreatedByOthers = InvoicePayment::where("invoice_id", $id)->where('staff_id', '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count(); 



            $data = [
                'allInvoiceTransaction' => $allInvoiceTransaction,
                'invoiceTransactionCreatedByMe' => $invoiceTransactionCreatedByMe,
                'invoiceTransactionCreatedByOthers' => $invoiceTransactionCreatedByOthers,
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }
    /**
     * This endpoint is to view a user's transaction history by the invoice id
     * 
     * @param  string   $invoice_id, This is to view Invoice Payment by the Invoice Id.
     * @return  array   Retuns all history of transactions
     */
    public function allInvoiceTransactionsByInvoiceID(Request $request, $invoice_id)
    {

        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $dateFilter = $request->date_filter;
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
            $record = InvoicePayment::with(['customer', 'invoice', 'staff'])
                            ->where('invoice_id', $invoice_id)
                            ->orderBy("created_at","DESC")
                                ->whereHas('customer', function($query) use ($searchParam) {
                                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                                })
                                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                                    return $query->where('created_at', '>=', $carbonDateFilter);
                                })
                                ->when($amountDueAscending, function ($query) {
                                        $query->orderBy('amount_due', 'ASC');
                                })
                                ->when($amountDueDescending, function ($query) {
                                    return $query->orderBy('amount_due', 'DESC');
                                })
                                ->when($dateDueAscending, function ($query) {
                                    return $query->orderBy('due_date', 'ASC');
                                })
                                ->when($dateDueDescending, function ($query) {
                                    return $query->orderBy('due_date', 'DESC');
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


            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    
    public function singleInvoiceTransactionByID($id)
    {
        try {
            $record = InvoicePayment::with(['customer', 'invoice', 'staff'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allInvoiceHistoryByInvoiceID($invoice_id)
    {
        try {
            
            $record = InvoiceHistory::with(['customer', 'invoice', 'staff'])
                    ->where('invoice_id', $invoice_id)
                    ->orderBy("created_at","DESC")
                    ->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function singleInvoiceHistoryByID($id)
    {
        try {
            
            $record = InvoiceHistory::with(['customer', 'invoice', 'staff'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    //write off invoice
    public function recordBadDebt(Request $request)
    {
        $validate = $this->validateBadDebt($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, 'Validation Error', $validate->errors(), 422);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $accountId = $request->account_id;

        try {
            DB::beginTransaction();

            $getInitialInvoice = Invoice::where("id", $request->invoice_id)->first();

            if (!$getInitialInvoice) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }
            $lastInvoicePaymentForInvoiceID = InvoicePayment::where("invoice_id", $getInitialInvoice->id)->latest()->first();

            $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable;
            $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $request->amount_to_record;
            $currentAmountDue = $amountToBill - $request->amount_to_record;

            $today = Carbon::now();

            $invoicePayment = InvoicePayment::create([
                'customer_id' => $lastInvoicePaymentForInvoiceID->customer_id ?? $getInitialInvoice->customer_id,
                'invoice_id' => $lastInvoicePaymentForInvoiceID->invoice_id ?? $getInitialInvoice->id,
                'bank_id' => null,
                'account_id' => $request->account_id ?? null, // user to select bad debt expense account
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                'amount_paid' => $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => "Bad Debt",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                'reason' => $request->reason,
                'staff_id' => $userId,
            ]);

            $getInitialInvoice->update([
                'amount_paid' => $getInitialInvoice->amount_paid, //amount paid did not change cause it is a bad debt hence not using amount_to_record
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
            ]);

            $createBadDebtEntries = SalesInvoiceBadDebtTwoHelper::createSalesInvoiceAccountEntries($request->amount_to_record, null, $getInitialInvoice->id,  $accountId);
            if ($createBadDebtEntries !== null) {
                return JsonResponser::send(true, $createBadDebtEntries, null, 200);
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



            /***
             * NOTICE!!! 
             * Should record Receipt History
             */

            $currentUserInstance = auth()->user();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoicePayment->id,
                'action_type' => "Models\Finance\InvoicePayment",
                'log_name' => "Bad debt recorded successfully",
                'description' => "Bad debt recorded successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bad debt recorded successfully', $invoicePayment, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal Server error', $th->getMessage(), 500);
        }
    }


    public function lastInvoiceTransactionByInvoiceID($invoice_id)
    {
        try {
            
            $record = InvoicePayment::with(['customer', 'invoice', 'staff'])->where('invoice_id', $invoice_id)->latest()->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function downloadAllInvoiceInfo(Request $request)
    {
        $invoices = Invoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->get();

        $pdf = PDF::loadView('invoice.all_invoice', ['invoices' => $invoices]);

        $filename = 'invoice.pdf';

        return $pdf->download($filename);
    }

    public function downloadAllInvoiceInfoByType(Request $request)
    {
        $is_recurring= (int)$request->is_recurring;

        $invoices = Invoice::where("is_recurring", $is_recurring)->with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->get();

        $pdf = PDF::loadView('invoice.all_invoice', ['invoices' => $invoices]);

        $filename = 'invoice.pdf';

        return $pdf->download($filename);
    }


    public function downloadSingleInvoiceInfo($invoice_id)
    {
        $invoice = Invoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }
        
        $salesInvoiceSettings = FinanceInvoiceSettings::first();
        
        if($salesInvoiceSettings->template == 1 || is_null($salesInvoiceSettings)){
            //Default
            $pdf = PDF::loadView('invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        }elseif ($salesInvoiceSettings->template == 2){
            //Classic
            $pdf = PDF::loadView('invoice.single_invoice2', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        }else{
            //Modern
            $pdf = PDF::loadView('invoice.single_invoice3', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        }
    }

    public function previewSingleInvoiceInfo($invoice_id)
    {
        $invoice = Invoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $salesInvoiceSettings = FinanceInvoiceSettings::first();
        
        if($salesInvoiceSettings->template == 1 || is_null($salesInvoiceSettings)){
            //Default
            $pdf = PDF::loadView('invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
               ->header('Content-Disposition', 'inline; filename="invoice.pdf"');

        }elseif ($salesInvoiceSettings->template == 2){
            //Classic
            $pdf = PDF::loadView('invoice.single_invoice2', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="invoice.pdf"');

        }else{
            //Modern
            $pdf = PDF::loadView('invoice.single_invoice3', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        }
        
    }

    public function generateShareableLink($invoice_id)
    {
        $invoice = Invoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        // Generate the PDF using the dynamic content
        $pdf = PDF::loadView('invoice.single_invoice', ['invoice' => $invoice]);

        // $filePath = storage_path('app/public/assets/invoice.pdf');
        // $pdf->save($filePath);

        // return response()->download($filePath);

        return $pdfContent = $pdf->stream();
        // $randomNo = hexdec(bin2hex(openssl_random_pseudo_bytes(4)));


        $filename = 'inv_'.now().'.pdf';

        // $look = $pdf->download($filename);

        // $expiration = now()->addDays(7);

        // // $url = Storage::disk('invoicelink')->temporaryUrl($filename, $expiration);
        // // $signedURL = URL::signed($url);

        // $fileUrl = config('app.url') . '/assets/invoicelink/' . $filename;
        Storage::disk('invoicelink')->put($filename, $pdfContent);  

        return $invoiceLink = Storage::url('invoices/' . $filename);
    }


    public function sendPaymentReminderSingle(Request $request, $invoice_id)
    {
        $invoice = Invoice::where('id', $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        return $invoice->customer->email;
        $reminderEmail = [
            'email' => $invoice->customer->email,
            'email_body' => $request->email_body,
            'name' => $invoice->customer->firstname,
            'subject' => "Payment Reminder!",
        ];

        Mail::to($invoice->customer->email)->send(new PaymentReminderEmail($reminderEmail));
        return JsonResponser::send(false, 'Email sent to Customer successfully!', null, 200);
    }

    public function sendInvoiceInformation(Request $request, $invoice_id)
    {
        $invoice = Invoice::where('id', $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        $emails = collect($request->emails)->pluck('address')->toArray();


        $attachment = $request->attachment;
        $attachmentName = 'invoice.pdf';

        // Send email to multiple recipients
        Mail::to($emails)->send(new SingleSalesInvoiceInformationEmail($invoice, $attachment, $attachmentName));
        // var_dump( Mail:: failures());

        return JsonResponser::send(false, 'Email sent successfully!', null, 200);
    }

    public function getMultipleInvoiceInfo(Request $request)
    {
        try{
            $multipleIDs = $request->invoice_ids;

            $record = Invoice::whereIn('id', $multipleIDs)
                    ->selectRaw('SUM(amount_billable) as amount_billable, SUM(amount_paid) as amount_paid')->get();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            $noOfInvoices = count($multipleIDs);

            $data = [
                'record' => $record,
                'noOfInvoices' => $noOfInvoices,
                'multipleIDs' => $multipleIDs
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getPaidInvoiceByCustomerID($id)
    {
        try{
            $record = Invoice::where("payment_status", "Paid")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function getUnpaidInvoiceByCustomerID($id)
    {
        try{
            $record = Invoice::where("payment_status", "Unpaid")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getPartialPaymentInvoiceByCustomerID($id)
    {
        try{
            $record = Invoice::where("payment_status", "Partial Payment")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getBadDebtInvoiceByCustomerID($id)
    {
        try{
            $record = Invoice::where("payment_status", "Bad Debt")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function getStatusOverdueByCustomerID($id)
    {
        try{
            $record = Invoice::where("status", "Overdue")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getStatusNotOverDueByCustomerID($id)
    {
        try{
            $record = Invoice::where("status", "Not Overdue")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }




    /**
     * Validations and Helpers
     */
    private function validationRules(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'customer_id' => 'nullable|exists:users,id',
                'issued_date' => 'required|date',
                'due_date' => 'required|date',
                'description' => 'required|string',
                'email' => 'required',
                'file' => 'nullable|string',
                'signature' => 'nullable|string',
                'billing_address' => 'nullable|string',
                'shipping_address' => 'nullable|string',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventory_products,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
            ];
        }else{
            $rules =  [
                'customer_id' => 'required|exists:users,id',
                'issued_date' => 'required|date',
                'due_date' => 'required|date',
                'description' => 'required|string',
                'email' => 'required',
                'file' => 'nullable|string',
                'signature' => 'nullable|string',
                'billing_address' => 'nullable|string',
                'shipping_address' => 'nullable|string',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventory_products,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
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
            // 'bank_id' => 'required|exists:finance_chart_of_accounts,id', //only bank and cash account available to be selected
            'account_id' => 'required|exists:finance_chart_of_accounts,id', //only bank and cash account available to be selected // second leg of transaction is customer accont (trade receivable)
            'payment_method' => 'required',
            'amount_to_record' => 'required|numeric|min:0',
            'transactionID' => 'required',
            'paymentID' => 'required',
            'proof_of_payment' => 'nullable',
        ];

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }


    /**
     * Validate Bad Debt
     */
    private function validateBadDebt(Request $request)
    {
        $rules = [
            'customer_id' => 'required|exists:users,id',
            'account_id' => 'required|exists:finance_chart_of_accounts,id', //only bad debt expense available to be selected // second leg of transaction is customer accont (trade receivable)
            'invoice_id' => 'required|exists:invoices,id',
            'amount_to_record' => 'required|numeric|min:0',
            'reason' => 'required|string',
        ];

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }



    /**
     * Validate all requests while creating invoice
     */

    public function validateCreateInvoiceBasicInfo(Request $request)
    {
        try {
            $validateRules = $this->validateCreateInvoiceBasicRequest($request);
            if ($validateRules->fails()) {
                return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
            }
            return JsonResponser::send(false, "Invoice basic details validated successfully", $request, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    private function validateCreateInvoiceBasicRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'customer_id' => 'nullable|exists:users,id',
                'profit_center_id' => 'required|exists:profit_centers,id',
                'issued_date' => 'required|date',
                'due_date' => 'required|date',
                'description' => 'required|string',
                'billing_address' => 'required|string',
                'shipping_address' => 'required|string',
                'naira_equivalent' => 'required',
                'currency_amount' => 'required',
                'transaction_value' => 'required',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventory_products,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
            ];
        }else{
            $rules =  [
                'customer_id' => 'required|exists:users,id',
                'profit_center_id' => 'required|exists:profit_centers,id',
                'issued_date' => 'required|date',
                'due_date' => 'required|date',
                'description' => 'required|string',
                'billing_address' => 'required|string',
                'shipping_address' => 'required|string',
                'naira_equivalent' => 'required',
                'currency_amount' => 'required',
                'transaction_value' => 'required',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventory_products,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }


    /**
     * Validate Email, Signature and File
     */
    public function validateCreateInvoiceOtherInfo(Request $request)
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
}
