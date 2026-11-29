<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales;

use App\Exports\Finance\InvoiceReportExport;
use App\Helpers\FileUploadHelper;
use App\Helpers\ProcessAuditLog;
use App\Helpers\SalesInvoiceBadDebtHelper;
use App\Helpers\SalesInvoiceBadDebtTwoHelper;
use App\Helpers\SalesInvoiceCreateHelper;
use App\Helpers\SalesInvoiceCreateTwoHelper;
use App\Helpers\SalesInvoicePaymentTwoHelper;
use App\Helpers\UniqueIDHelper;
use App\Helpers\UserMgtHelper;
use App\Http\Controllers\Controller;
use App\Jobs\UpdateInventoryInFinanceInvoiceJob;
use App\Mail\Finance\InvoiceEmail;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceHistory;
use App\Models\Finance\InvoicePayment;
use App\Models\Finance\InvoiceProduct;
use App\Models\HRMS\Employee;
use App\Models\Inventory;
use App\Models\User;
use App\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use App\Mail\PaymentReminderEmail;
use App\Models\Finance\Receipt;
use App\Models\Finance\ReceiptHistory;
use App\Models\Finance\SalesInvoiceAccountEntry;
use App\Models\Inventory\InventoryProduct;

class FinanceReoccurringSalesInvoiceController extends BaseController
{
    //Sales Index Stats
    public function dashboardStats(Request $request)
    {
        try {
            $today = Carbon::today();
            $sevenDaysAgo = Carbon::now()->subDays(7);
            $yesterdayStartDate = Carbon::yesterday()->startOfDay();
            $yesterdayEndDate = Carbon::yesterday()->endOfDay();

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
 
            $allInvoice = Invoice::where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceCreatedByMe = Invoice::where('staff_id', $userId)->where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceCreatedByOthers = Invoice::where('staff_id', '!=', $userId)->where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->count();     
            $invoiceEditedByMe = InvoicePayment::where('staff_id', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceEditedByOthers = InvoicePayment::where('staff_id', '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count();     

            $invoiceIssued = Invoice::where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->count();
            $todayInvoice = Invoice::where("is_recurring", true)->whereDate('created_at', Carbon::today())->count();
            $yesterdayInvoice = Invoice::where("is_recurring", true)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();
            $differenceYesterdayAndTodayInvoice = $todayInvoice - $yesterdayInvoice;
            if($yesterdayInvoice != 0){
                $todayInvoicePercentageChange = ($differenceYesterdayAndTodayInvoice / $yesterdayInvoice) * 100;
                $todayInvoicePercentageChangeDecimalPlace = number_format((float)$todayInvoicePercentageChange, 1, '.', '');
            }else{
                $todayInvoicePercentageChangeDecimalPlace = $differenceYesterdayAndTodayInvoice * 100;
            }


            $invoiceTotalValue = Invoice::where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->sum('amount_billable');
            $todayInvoiceTotalValue = Invoice::where("is_recurring", true)->whereDate('created_at', Carbon::today())->sum('amount_billable');
            $yesterdayInvoiceTotalValue = Invoice::where("is_recurring", true)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_billable');
            $differenceYesterdayAndTodayInvoiceValue = $todayInvoiceTotalValue - $yesterdayInvoiceTotalValue;
            if($yesterdayInvoiceTotalValue != 0){
                $todayInvoiceValuePercentageChange = ($differenceYesterdayAndTodayInvoiceValue / $yesterdayInvoice) * 100;
                $todayInvoiceValuePercentageChangeDecimalPlace = number_format((float)$todayInvoiceValuePercentageChange, 1, '.', '');
            }else{
                $todayInvoiceValuePercentageChangeDecimalPlace = $differenceYesterdayAndTodayInvoiceValue * 100;
            }


            $amountOutstanding = Invoice::where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->sum('amount_due');
            $todayAmountOutstanding = Invoice::where("is_recurring", true)->whereDate('created_at', Carbon::today())->sum('amount_due');
            $yesterdayAmountOutstanding = Invoice::where("is_recurring", true)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_due');
            $differenceYesterdayAndTodayAmountOutstanding = $todayAmountOutstanding - $yesterdayAmountOutstanding;
            if($yesterdayAmountOutstanding != 0){
                $todayAmountOutstandingPercentageChange = ($differenceYesterdayAndTodayAmountOutstanding / $yesterdayAmountOutstanding) * 100;
                $todayAmountOutstandingPercentageChangeDecimalPlace = number_format((float)$todayAmountOutstandingPercentageChange, 1, '.', '');
            }else{
                $todayAmountOutstandingPercentageChangeDecimalPlace = $differenceYesterdayAndTodayAmountOutstanding * 100;
            }

            $amountPaid = Invoice::where("is_recurring", true)->where('created_at', '>=', $carbonDateFilter)->sum('amount_paid');
            $todayAmountPaid = Invoice::where("is_recurring", true)->whereDate('created_at', Carbon::today())->sum('amount_paid');
            $yesterdayAmountPaid = Invoice::where("is_recurring", true)->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->sum('amount_paid');
            $differenceYesterdayAndTodayAmountPaid = $todayAmountPaid - $yesterdayAmountPaid;
            if($yesterdayAmountPaid != 0){
                $todayAmountPaidPercentageChange = ($differenceYesterdayAndTodayAmountPaid / $yesterdayAmountPaid) * 100;
                $todayAmountPaidPercentageChangeDecimalPlace = number_format((float)$todayAmountPaidPercentageChange, 1, '.', '');
            }else{
                $todayAmountPaidPercentageChangeDecimalPlace = $differenceYesterdayAndTodayAmountPaid * 100;
            }
   


            $data = [
                'allInvoice' => $allInvoice,
                'invoiceCreatedByMe' => $invoiceCreatedByMe,
                'invoiceCreatedByOthers' => $invoiceCreatedByOthers,
                'invoiceEditedByMe' => $invoiceEditedByMe,
                'invoiceEditedByOthers' => $invoiceEditedByOthers,
                
                'invoiceIssued' => $invoiceIssued,
                'todayInvoicePercentageChangeDecimalPlace' => $todayInvoicePercentageChangeDecimalPlace,

                'invoiceTotalValue' => $invoiceTotalValue,
                'todayInvoiceValuePercentageChangeDecimalPlace' => $todayInvoiceValuePercentageChangeDecimalPlace,

                'amountOutstanding' => $amountOutstanding,
                'todayAmountOutstandingPercentageChangeDecimalPlace' => $todayAmountOutstandingPercentageChangeDecimalPlace,
                
                'amountPaid' => $amountPaid,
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
            $invoice = Invoice::where("is_recurring", true)->with(['customer', 'staff', 'invoiceProducts', 'invoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])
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
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->orderBy("created_at", "DESC")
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
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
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
            $invoice = Invoice::where("is_recurring", true)->where('staff_id', $userId)->where("is_recurring", true)->orderBy('id', 'DESC')
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                // ->when($amountDueAscending, function ($query) {
                //     return $query->orderBy('amount_due', 'ASC');
                // })
                // ->when($amountDueDescending, function ($query) {
                //     return $query->orderBy('amount_due', 'DESC');
                // })
                // ->when($dateDueAscending, function ($query) {
                //     return $query->orderBy('due_date', 'ASC');
                // })
                // ->when($dateDueDescending, function ($query) {
                //     return $query->orderBy('due_date', 'DESC');
                // })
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
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function allInvoicesByOthers(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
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
            $invoice = Invoice::where("is_recurring", true)->where('staff_id', '!=', $userId)->where("is_recurring", true)->orderBy('id', 'DESC')
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff'])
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
            $invoice = Invoice::where("is_recurring", true)->where("is_recurring", true)->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])->orderBy('id', 'DESC')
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
    
    public function createReoccurringInvoice(Request $request)
    {
        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            if ($file = $request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($file, "Invoice");
            }else{
                $fileUrl = null;
            }

            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($file, "Signatures");
            }else{
                $signatureUrl = null;
            }

            $salesAccountID = $request->sales_account_id;

            $invoiceID = UniqueIDHelper::generateConfiguredInvoiceID();   //$this->generateInvoiceID();            

            $invoice = Invoice::create([
                'customer_id' => $request->customer_id,
                'invoiceID' => $invoiceID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'account_id' => $request->sales_account_id,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'current_amount' => $request->current_amount,
                'transaction_value' => $request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => 1,
                'reoccurring_option' => $request->reoccurring_option,
                'reoccurring_figure' => $request->reoccurring_figure,
                'reoccurring_start_date' => $request->reoccurring_start_date,
                'reoccurring_schedule_date' => $request->reoccurring_start_date,
                'reoccurring_due_date' => $request->reoccurring_due_date,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $userId,
            ]);

            $subTotal = 0;
            foreach ($request->products as $product) {
                $inventoryInfo = InventoryProduct::where("id", $product['product_id'])->first();

                if(!$inventoryInfo) {
                    return JsonResponser::send(true, "Product(s) not found.", null, 200);
                }

                $inventoryPrice = $inventoryInfo->amount;

                if($product['quantity'] > $inventoryInfo->available_quantity){
                    return JsonResponser::send(true, "Quantity of item greater than available quantity with name - " .$inventoryInfo->product_name ." and Inventory ID - " .$inventoryInfo->id, null, 200);
                }

                if($product['discount_amount'] === null)
                {
                    $product['discount_amount'] = 0;
                }

				$invoiceProduct = InvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $invoice->id,
                    'unit_price' => $inventoryPrice,
                    'discount_amount' => $product['discount_amount'],
                    'quantity' => $product['quantity'],
                    'vat' => $product['vat'],
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $product['discount_amount']) + (($inventoryPrice * $product['quantity']) * $product['vat'] / 100),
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
                $subTotal += (($inventoryPrice * $product['quantity']) - $product['discount_amount']) + (($inventoryPrice * $product['quantity']) * $product['vat'] / 100);
			}

            $amount_billable = $subTotal + $request->shipping_charge;
          
            $invoice->update([
                'amount_billable' => $amount_billable,
                'amount_due' => $amount_billable,
            ]);


            $invoiceHistory = InvoiceHistory::create([
                'customer_id' => $request->customer_id,
                'invoiceID' => $invoiceID,
                'invoice_id' => $invoice->id,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'current_amount' => $request->current_amount,
                'transaction_value' => $this->productsCostOfGoodsTotal($request->products),
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => 1,
                'reoccurring_option' => $request->reoccurring_option,
                'reoccurring_figure' => $request->reoccurring_figure,
                'reoccurring_start_date' => $request->reoccurring_start_date,
                'reoccurring_schedule_date' => $request->reoccurring_start_date,
                'reoccurring_due_date' => $request->reoccurring_due_date,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $userId,
            ]);

        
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

            $currentUserInstance = auth()->user();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoice->id,
                'action_type' => "Models\Finance\Invoice",
                'log_name' => "Reoccurring Invoice created Successfully",
                'description' => "Reoccurring Invoice created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Reoccurring Invoice created successfully', $invoice, 201);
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
        try {
            
            $record = Invoice::where("is_recurring", true)->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'invoicePaymentWriteOff', 'profitCenter'])->where('id', $id)->first();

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
        $record = Invoice::find($id);

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            if ($file = $request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($file, "Invoice");
            }else{
                $fileUrl = $record->file;
            }

            if ($file = $request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($file, "Signatures");
            }else{
                $signatureUrl = $record->signature;
            }

            $salesAccountID = $request->sales_account_id;

            //check if Invoice already has a payment received. If true, return you cannot update this invoice
            $checkRelationship = Invoice::has('invoicePayment')->where("id", $id)->first();
            if($checkRelationship || $record->share_status == "Sent"){
                return JsonResponser::send(true, 'You cannot edit this Invoice. Payment has been recorded or it has been sent to the customer involved', null, 200);
            }

            $checkForJERecord = SalesInvoiceAccountEntry::where("invoice_id", $id)->first();
            if(!is_null($checkForJERecord)){
                //delete account entries
                $checkForJERecord->journalEntry()->accountEntries()->delete();
                
                //delete profit center transaction
                $checkForJERecord->journalEntry()->profitCenterTransaction()->delete();

                //delete journal entry
                $checkForJERecord->journalEntry()->delete();

                 //Delete sales invoice account entry
                 $checkForJERecord->delete();
            }

            $record->update([
                'customer_id' => $record->customer_id,
                'invoiceID' => $record->invoiceID,
                'issued_date' => $request->issued_date ?? $record->issued_date,
                "due_date" => $request->due_date ?? $record->due_date,
                'description' => $request->description ?? $record->description,
                'shipping_charge' => $request->shipping_charge,
                'email' => $request->email,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => isset($request->is_recurring) ? 1 : 0,
                'reoccurring_option' => isset($request->is_recurring) ? $request->reoccurring_option : $record->reoccurring_option,
                'reoccurring_figure' => isset($request->is_recurring) ? $request->reoccurring_figure : $record->reoccurring_figure,
                'reoccurring_start_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
                'reoccurring_schedule_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
                'reoccurring_due_date' => isset($request->is_recurring) ? $request->reoccurring_due_date : $record->reoccurring_due_date,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'staff_id' => $userId,
            ]);

            $subTotal = 0;
            foreach ($request->products as $product) {
                $inventoryInfo = InventoryProduct::where("id", $product['product_id'])->first();

                if(!$inventoryInfo) {
                    return JsonResponser::send(true, "Product(s) not found.", null, 200);
                }

                $inventoryPrice = $inventoryInfo->new_price;

                if($product['quantity'] > $inventoryInfo->available_quantity){
                    return JsonResponser::send(true, "Quantity of item greater than available quantity with name - " .$inventoryInfo->product_name ." and Inventory ID - " .$inventoryInfo->id, null, 200);
                }

                if($product['discount_amount'] === null)
                {
                    $product['discount_amount'] = 0;
                }

				$invoiceProduct = InvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $record->id,
                    'unit_price' => $inventoryPrice,
                    'discount_amount' => $product['discount_amount'],
                    'quantity' => $product['quantity'],
                    'vat' => $product['vat'],
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $product['discount_amount']) + (($inventoryPrice * $product['quantity']) * $product['vat'] / 100),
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
                $subTotal += (($inventoryPrice * $product['quantity']) - $product['discount_amount']) + (($inventoryPrice * $product['quantity']) * $product['vat'] / 100);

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
                'current_amount' => $request->current_amount,
                'transaction_value' => $request->transaction_value,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'is_recurring' => isset($request->is_recurring) ? 1 : 0,
                'reoccurring_option' => isset($request->is_recurring) ? $request->reoccurring_option : $record->reoccurring_option,
                'reoccurring_figure' => isset($request->is_recurring) ? $request->reoccurring_figure : $record->reoccurring_figure,
                'reoccurring_start_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
                'reoccurring_schedule_date' => isset($request->is_recurring) ? $request->reoccurring_start_date : $record->reoccurring_start_date,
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
                $createSalesEntries = SalesInvoiceCreateTwoHelper::createSalesInvoiceAccountEntries($request->transaction_value, $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $id, $salesAccountID, $request->shipping_charge);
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
        try {
            $record = Invoice::find($id);
            if (!$record) {
                return JsonResponser::send(true, 'Invoice not found', null, 200);
            }

            $currentUserInstance = auth()->user();

            //check if Invoice already has a payment received. If true, return you cannot update this invoice
            $checkRelationship = Invoice::has('invoicePayment')->where("id", $id)->first();
            if($checkRelationship || $record->share_status == "Sent"){
                return JsonResponser::send(true, 'You cannot edit this Invoice. Payment has been recorded or it has been sent to the customer involved', null, 200);
            }

            $checkForJERecord = SalesInvoiceAccountEntry::where("invoice_id", $id)->first();
            if(!is_null($checkForJERecord)){
                //delete account entries
                $checkForJERecord->journalEntry()->accountEntries()->delete();
                
                //delete profit center transaction
                $checkForJERecord->journalEntry()->profitCenterTransaction()->delete();

                //delete journal entry
                $checkForJERecord->journalEntry()->delete();

                //Delete sales invoice account entry
                $checkForJERecord->delete();
            }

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

            //user can select bank/cash account
            $accountId = $request->account_id;
            $profitCenterId = $request->profit_center_id;

            $getInitialInvoice = Invoice::where("id", $request->invoice_id)->first();

            if (!$getInitialInvoice) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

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

            $currentUserInstance = auth()->user();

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
     * This endpoint is to view a user's transaction history by the invoice id
     * 
     * @param  string   $invoice_id, This is to view Invoice Payment by the Invoice Id.
     * @return  array   Retuns all history of transactions
     */

    public function allInvoiceTransactionsByInvoiceID($invoice_id)
    {
        try {
            
            $record = InvoicePayment::with(['customer', 'invoice', 'staff'])->where('invoice_id', $invoice_id)->get();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    //work on this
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
            
            $record = InvoiceHistory::where("is_recurring", true)->with(['customer', 'invoice', 'staff'])->where('invoice_id', $invoice_id)->get();

            if (!$record) {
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
            
            $record = InvoiceHistory::where("is_recurring", true)->with(['customer', 'invoice', 'staff'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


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

            $getInitialInvoice = Invoice::where("is_recurring", true)->where("id", $request->invoice_id)->first();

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
                'bank_id' => $lastInvoicePaymentForInvoiceID->bank_id ?? null,
                'account_id' => $lastInvoicePaymentForInvoiceID->account_id ?? null,
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                'amount_paid' => $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => "Bad Debt",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                'reason' => $request->reason,
                'staff_id' => $userId,
            ]);

            /***
             * According to Adekunle, a section will be hardcoded called express account that will contain all bad debt.
             * Normally Invoice Payment is linked to a bank. But Bad debt is not an inflow or outflow.
             */

            $getInitialInvoice->update([
                'amount_paid' => $getInitialInvoice->amount_paid + 0,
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
        $invoices = Invoice::where("is_recurring", true)->with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->get();

        // Generate the PDF using the dynamic content
        $pdf = PDF::loadView('invoice.all_invoice', ['invoices' => $invoices]);

        // Set the PDF download filename
        $filename = 'invoice.pdf';

        // Return the PDF as a download response
        return $pdf->download($filename);
    }


    public function downloadSingleInvoiceInfo($invoice_id)
    {
        $invoice = Invoice::where("is_recurring", true)->with(['invoiceProducts', 'invoicePayment', 'customer', 'staff'])->where("id", $invoice_id)->first();

        // Generate the PDF using the dynamic content
        $pdf = PDF::loadView('invoice.single_invoice', ['invoice' => $invoice]);

        // Set the PDF download filename
        $filename = 'invoice.pdf';

        // Return the PDF as a download response
        return $pdf->download($filename);
    }


    public function sendPaymentReminderSingle(Request $request, $invoice_id)
    {
        $invoice = Invoice::where("is_recurring", true)->where('id', $invoice_id)->first();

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





    /**
     * Validations and Helpers
     */
    private function generateInvoiceID()
	{
	    $latestRecord = Invoice::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->invoiceID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'INV-' . str_pad($latestId, 7, '0', STR_PAD_LEFT);
            $existingRecord = Invoice::where('invoiceID', $newId)->first();
        } while ($existingRecord);
        
        return $newId;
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


    /**
     * Validate Bad Debt
     */
    private function validateBadDebt(Request $request)
    {
        $rules = [
            'customer_id' => 'required|exists:users,id',
            'invoice_id' => 'required|exists:invoices,id',
            'amount_to_record' => 'required|numeric|min:0',
            'reason' => 'required|string',
        ];

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }


    /**
     * Validate reoccurring email
     */

     public function validateCreateReoccurringInvoiceBasicInfo(Request $request)
     {
         try {
             $validateRules = $this->validateCreateReoccurringInvoiceBasicRequest($request);
             if ($validateRules->fails()) {
                 return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
             }
             return JsonResponser::send(false, "Reoccurring Invoice basic details validated successfully", $request, 200);
         } catch (\Throwable $error) {
             logger($error);
             return JsonResponser::send(true, $error->getMessage(), null, 500);
         }
     }
 
    private function validateCreateReoccurringInvoiceBasicRequest(Request $request)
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
                'current_amount' => 'required',
                'transaction_value' => 'required',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventories,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
                'reoccurring_option' => 'required|string',
                'reoccurring_figure' => 'required|numeric|min:0',
                'reoccurring_start_date' => 'required|date',
                'reoccurring_due_date' => 'required|date',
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
                'transaction_value' => 'required',
                'current_amount' => 'required',
                'products' => 'required|array',
                'products.*.product_id' => 'required|exists:inventories,id',
                'products.*.discount_amount' => 'required|numeric|min:0',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.vat' => 'required|numeric|min:0',
                'shipping_charge' => 'nullable|numeric|min:0',
                'reoccurring_option' => 'required|string',
                'reoccurring_figure' => 'required|numeric|min:0',
                'reoccurring_start_date' => 'required|date',
                'reoccurring_due_date' => 'required|date',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }


    public function validateCreateReoccurringInvoiceOtherInfo(Request $request)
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

    private function validateCreateReoccurringInvoiceOtherInfoRequest(Request $request)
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

    private function generateReceiptID()
	{
	    $latestRecord = Receipt::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->receiptID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'RPT-' . str_pad($latestId, 7, '0', STR_PAD_LEFT);
            $existingRecord = Receipt::where('receiptID', $newId)->first();
        } while ($existingRecord);
        
        return $newId;
	}
}
