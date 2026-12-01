<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales;

use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Routing\Controller as BaseController;
use SbscPackage\Inventory\Models\SalesReturn;
use Damoscky\AccountingFinance\Exports\Inventory\SalesReturnReportExport;
use Damoscky\AccountingFinance\Models\Sales\CreditNote;
use Damoscky\AccountingFinance\Models\Sales\FinCreditNote;


// use App\Exports\Finance\CreditNoteExport;
// use App\Exports\Finance\SalesReturnExport;
// use App\Helpers\SalesInvoiceCreateHelper;
// use App\Helpers\SalesInvoiceCreditNoteHelper;
// use App\Helpers\SalesInvoiceCreditNoteTwoHelper;
// use App\Helpers\SalesInvoiceSalesReturnHelper;
// use App\Http\Controllers\Controller;
// use App\Models\Finance\Invoice;
// use App\Models\Finance\InvoiceHistory;
// use App\Models\Finance\InvoicePayment;
// use App\Models\Finance\InvoiceProduct;
// use App\Models\Finance\SalesInvoiceAccountEntry;
// use App\Models\Finance\SalesReturnGroup;
// use App\Models\Finance\SalesReturnProduct;
// use App\Models\Instore\InStoreProduct;
// use App\Models\Inventory\InventoryProduct;



class FinanceSalesReturnController extends BaseController
{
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

            $allSalesReturn = SalesReturn::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $salesReturnCreatedByMe = SalesReturn::where('staff_id', $userId)->when($dateSearchParams, function($query) use($request) {
                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();


            $salesReturnCreatedByOthers = SalesReturn::where('staff_id', '!=', $userId)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();       

            $salesReturnIssued = SalesReturn::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $todaySalesReturn = SalesReturn::whereDate('created_at', Carbon::today())->count();
            $yesterdaySalesReturn = SalesReturn::whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();
            $differenceYesterdayAndTodaySalesReturn = $todaySalesReturn - $yesterdaySalesReturn;
            if($yesterdaySalesReturn != 0){
                $todaySalesReturnPercentageChange = ($differenceYesterdayAndTodaySalesReturn / $yesterdaySalesReturn) * 100;
                $todaySalesReturnPercentageChangeDecimalPlace = number_format((float)$todaySalesReturnPercentageChange, 1, '.', '');
            }else{
                $todaySalesReturnPercentageChangeDecimalPlace = $differenceYesterdayAndTodaySalesReturn * 100;
            }

            $salesReturnTotalValue = SalesReturn::withSum('salesreturnproducts', 'total')->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->get();

            $salesReturnTotalValue2 = SalesReturnProduct::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->sum('total');
        

            $data = [
                'allSalesReturn' => $allSalesReturn,
                'salesReturnCreatedByMe' => $salesReturnCreatedByMe,
                'salesReturnCreatedByOthers' => $salesReturnCreatedByOthers,
                
                'salesReturnIssued' => $salesReturnIssued,
                'todaySalesReturnPercentageChangeDecimalPlace' => $todaySalesReturnPercentageChangeDecimalPlace,

                'salesReturnTotalValue' => $salesReturnTotalValue,
                'salesReturnTotalValue2' => $salesReturnTotalValue2
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allSalesReturn(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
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
            $salesReturn = SalesReturn::with(['invoice', 'invoice.invoiceProducts','customer', 'salesreturnproducts', 'staff'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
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

            if ($salesReturn->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            if ($request->export) {
                return Excel::download(new SalesReturnExport($salesReturn), 'salesreturn.xlsx');
            }

            return JsonResponser::send(false, $salesReturn->count() . ' Records(s) Available', $salesReturn);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function createSalesReturn(Request $request)
    {
        try {
            DB::beginTransaction();

            $customer = User::findOrFail($request->customer_id);
            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;


            if ($file = $request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($file, "SalesReturn");
            }else{
                $fileUrl = null;
            }
            
            $salesReturnID = UniqueIDHelper::generateConfiguredSalesReturnID();       //$this->generateSalesReturnID();

            //check invoice for the product
            //if doesn't exist, throw error
            //check the quqntity, if greater than, throw error
            //get the price and quantity of items returned

            $invoice = Invoice::where("id", $request->invoice_id)->where("customer_id", $request->customer_id)->first();

            if (is_null($invoice)) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            $salesReturnGroup = SalesReturnGroup::insertGetId([
                'customer_id' => $request->customer_id,
                'invoice_id' => $request->invoice_id,
            ]);

            $salesReturn = SalesReturn::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $request->invoice_id,
                'sales_return_group_id' => $salesReturnGroup,
                'salesReturnID' => $salesReturnID,
                'reason' => $request->reason,
                'file' => $fileUrl,
                'staff_id' => $userId,
            ]);

            $mainTotal = 0;
            foreach ($request->products as $product) {
                $invoiceProductInfo = InvoiceProduct::with(["inventory"])->where("inventory_id", $product['product_id'])->where("invoice_id", $invoice->id)->first();

                if (is_null($invoiceProductInfo)) {
                    return JsonResponser::send(true, "Product(s) not found.", null, 200);
                }

                $invoiceProductQuantity = $invoiceProductInfo->quantity;
                $inventoryPrice = $invoiceProductInfo->unit_price;

                if($product['quantity'] > $invoiceProductQuantity){
                    return JsonResponser::send(true, "Your invoice for product " .$invoiceProductInfo->inventory->product_name ." has only - " .$invoiceProductQuantity ." quantit(ies)", null, 200);
                }

                /**
                 * user can come back more than once for sales return
                 * if user ordered for 5 quantity for a particular product
                 * returned 4 at first, can only return 1 again. 
                 * so check isn't only against total amount of product quantity on invoice but on subsequent returns
                 * 
                 * 
                 */

                 //check sales return product for previous return of that product on that particular invoice
                 $previousSalesReturn = SalesReturnProduct::
                                            where("customer_id", $request->customer_id)
                                            ->where("sales_return_id", '!=', $salesReturn->id)
                                            ->where("product_id", $product['product_id'])
                                            ->sum("quantity");

                $balance = $invoiceProductQuantity - $previousSalesReturn;

                if($product['quantity'] > $balance){
                    return JsonResponser::send(true, "You have exceeded your sales return for Invoice " .$request->invoice_id .' for ' .$product['product_id'], null, 200);
                }

                $salesReturnProducts = SalesReturnProduct::create([
                    'customer_id' => $request->customer_id,
                    'sales_return_id' => $salesReturn->id,
                    'product_id' => $product['product_id'],
                    'product_price' => $inventoryPrice,
                    'quantity' => $product['quantity'],
                    'total' => $inventoryPrice * $product['quantity'],
                ]);

                $mainTotal += ($inventoryPrice * $product['quantity']);
			}

            $salesReturn->update([
                'amount' => $mainTotal,
            ]);

    

            /**
             * Update Invoice table
             * Create invoice payment with new record
             * Create Invoice history
             */

            //get the last payment that has been made on the invoice
            $lastInvoicePaymentForInvoiceID = InvoicePayment::where("invoice_id", $invoice->id)->latest()->first();

            //fetch amount due from last payment, if none, use the amount billable on the initial invoice
            $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $invoice->amount_billable;
            // $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $mainTotal;
            $currentAmountDue = $amountToBill - $mainTotal;


            $today = Carbon::now();

            $invoicePayment = InvoicePayment::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $invoice->id,
                // 'bank_id' => $request->bank_id,
                // 'payment_method' => $request->payment_method,
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $invoice->amount_billable,
                // 'amount_paid' => $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'reason' => "Sales Return",
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($invoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                // 'transactionID' => $request->transactionID,
                // 'paymentID' => $request->paymentID,
                // 'proof_of_payment' => $fileUrl,
                'staff_id' => $userId,
            ]);

           
            $invoice->update([
                // 'amount_paid' => $invoice->amount_paid + $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($invoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
            ]);

            $invoiceHistory = InvoiceHistory::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $invoice->id,
                'invoiceID' => $invoice->invoiceID,
                'issued_date' => $invoice->issued_date,
                "due_date" => $invoice->due_date,
                'description' => "Sales Return",
                'email' => $request->email,
                // 'naira_equivalent' => $request->naira_equivalent,
                // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                // 'file' => $fileUrl,
                // 'signature' => $signatureUrl,
                // 'billing_address' => $request->billing_address,
                // 'shipping_address' => $request->shipping_address,
                'staff_id' => $userId,
            ]);


            /***
             * Account Entries
             */
            
            //createJSalesInvoiceAccountEntries($transactionAmount, $totalCostOfGoods, $profitCenterID, $invoiceID)
            $createSalesReturnEntries = SalesInvoiceSalesReturnHelper::createSalesInvoiceAccountEntries($mainTotal, null, $request->profit_center_id, $invoice->id);
            if ($createSalesReturnEntries !== null) {
                return JsonResponser::send(true, $createSalesReturnEntries, null, 200);
            }

            // // Send email to multiple recipients
            // Mail::to($emails)->send(new InvoiceEmail($maildata));
            // // var_dump( Mail:: failures());

            $currentUserInstance = auth()->user();
            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoice->id,
                'action_type' => "Models\Finance\SalesReturn",
                'log_name' => "Sales Return created Successfully",
                'description' => "Sales Return created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Sales return created successfully', $salesReturn, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal Server error', $th->getMessage(), 500);
        }
    }

    public function show($id)
    {
        try {
            $record = SalesReturn::with(['customer', 'staff', 'invoice','salesreturnproducts.product'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    /**
     * Credit notes endpoints
     */
    public function generateCreditNoteID() 
    {
        try {
            $creditNoteID = UniqueIDHelper::generateConfiguredCreditNoteID();
            if(is_null($creditNoteID)){
                return JsonResponser::send(true, 'Record found successfully', null, 401);
            }
            return JsonResponser::send(false, 'Record found successfully', $creditNoteID, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
        
    }


    public function dashboardStatsCreditNote(Request $request)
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

            $allCreditNote = FinCreditNote::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $creditNoteCreatedByMe = FinCreditNote::where('staff_id', $userId)->when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();

            $creditNoteCreatedByOthers = FinCreditNote::where('staff_id', '!=', $userId)->when($dateSearchParams, function($query) use($request) {
                            $startDate = Carbon::parse($request->start_date);
                            $endDate = Carbon::parse($request->end_date);
                            return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                        })
                        ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();       

            $creditNoteIssued = FinCreditNote::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->count();


            $todayCreditNote = FinCreditNote::whereDate('created_at', Carbon::today())->count();
            $yesterdayCreditNote = FinCreditNote::whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();
            $differenceYesterdayAndTodayCreditNote = $todayCreditNote - $yesterdayCreditNote;
            if($yesterdayCreditNote != 0){
                $todayCreditNotePercentageChange = ($differenceYesterdayAndTodayCreditNote / $yesterdayCreditNote) * 100;
                $todayCreditNotePercentageChangeDecimalPlace = number_format((float)$todayCreditNotePercentageChange, 1, '.', '');
            }else{
                $todayCreditNotePercentageChangeDecimalPlace = $differenceYesterdayAndTodayCreditNote * 100;
            }

            $creditNoteTotalValue = FinCreditNote::when($dateSearchParams, function($query) use($request) {
                                $startDate = Carbon::parse($request->start_date);
                                $endDate = Carbon::parse($request->end_date);
                                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                            })
                            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                                return $query->where('created_at', '>=', $carbonDateFilter);
                            })->sum('amount');
        

            $data = [
                'allCreditNote' => $allCreditNote,
                'creditNoteCreatedByMe' => $creditNoteCreatedByMe,
                'creditNoteCreatedByOthers' => $creditNoteCreatedByOthers,
                
                'creditNoteIssued' => $creditNoteIssued,
                'todayCreditNotePercentageChangeDecimalPlace' => $todayCreditNotePercentageChangeDecimalPlace,

                'creditNoteTotalValue' => $creditNoteTotalValue,
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allCreditNotes(Request $request)
    {
        $searchParam = $request->search_param;
        
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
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
            $creditNote = FinCreditNote::with(['invoice', 'invoice.invoiceProducts', 'customer', 'salesreturn', 'salesreturn.salesreturnproducts', 'staff'])
                ->whereHas('customer', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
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

            if ($creditNote->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            if ($request->export) {
                return Excel::download(new CreditNoteExport($creditNote), 'creditnote.xlsx');
            }

            return JsonResponser::send(false, $creditNote->count() . ' Records(s) Available', $creditNote);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function createCreditNote(Request $request)
    {
        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;


            //get sales return info
            //fetch amount of product returned
            //check amount due from invoice
            //if invoice amount due greater than 0, no credit note because customer still owing else issue credit note on balance
            //note: on sales return, invoice is already affected
            
            $creditNoteID = UniqueIDHelper::generateConfiguredCreditNoteID();     //$this->generateCreditNoteID();
            // $creditNoteID = $this->generateCreditNoteID();

            $accountId = $request->account_id;

            $salesReturn = SalesReturn::with(['invoice', 'customer', 'salesreturnproducts', 'staff'])->find($request->sales_return_id);
            if (is_null($salesReturn)) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            // $invoiceAmountDue = $salesReturn->invoice->amount_due;
            $invoiceAmountDue = $salesReturn->amount;

            if($invoiceAmountDue > 0){
                return JsonResponser::send(true, "Credit note cannot be issued, customer still owing N" . number_format((float)$invoiceAmountDue), null, 200);
            }else{


               $totalCostOfGoodsSold =  $this->productsCostOfGoodsTotal($salesReturn->salesreturnproducts);



                $creditNote = FinCreditNote::create([
                    'customer_id' => $salesReturn->customer_id,
                    'invoice_id' => $salesReturn->invoice_id,
                    'sales_return_id' => $salesReturn->id,
                    'creditNoteID' => $creditNoteID,
                    'amount' => abs($invoiceAmountDue),
                    'is_issued' => 1,
                    'staff_id' => $userId,
                ]);


                $invoice = Invoice::where("id", $salesReturn->invoice_id)->first();
            
                //get the last payment/transaction that has been made on the invoice
                $lastInvoicePaymentForInvoiceID = InvoicePayment::where("invoice_id", $salesReturn->invoice_id)->latest()->first();

                $amountToCredit = abs($invoiceAmountDue);

                //fetch amount due from last payment, if none, use the amount billable on the initial invoice
                $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due;
                // $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $mainTotal;
                $currentAmountDue = $amountToBill + $amountToCredit;

                $today = Carbon::now();

                $invoicePayment = InvoicePayment::create([
                    'customer_id' => $salesReturn->customer_id,
                    'invoice_id' => $salesReturn->invoice_id,
                    // 'bank_id' => $request->bank_id,
                    // 'payment_method' => $request->payment_method,
                    'amount_billable' => 0,
                    // 'amount_paid' => $request->amount_to_record,
                    'amount_due' => $currentAmountDue,
                    'reason' => "Credit Note",
                    'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                    'status' => ($invoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                    // 'transactionID' => $request->transactionID,
                    // 'paymentID' => $request->paymentID,
                    // 'proof_of_payment' => $fileUrl,
                    'staff_id' => $userId,
                ]);

            
                $invoice->update([
                    // 'amount_paid' => $invoice->amount_paid + $request->amount_to_record,
                    'amount_due' => $currentAmountDue,
                    'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                    'status' => ($invoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                ]);

                $invoiceHistory = InvoiceHistory::create([
                    'customer_id' => $salesReturn->customer_id,
                    'invoice_id' => $salesReturn->invoice_id,
                    'invoiceID' => $salesReturn->invoice->invoiceID,
                    'issued_date' => $salesReturn->invoice->issued_date,
                    "due_date" => $salesReturn->invoice->due_date,
                    'description' => "Credit Note",
                    // 'email' => $request->email,
                    // 'naira_equivalent' => $request->naira_equivalent,
                    // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                    // 'file' => $fileUrl,
                    // 'signature' => $signatureUrl,
                    // 'billing_address' => $request->billing_address,
                    // 'shipping_address' => $request->shipping_address,
                    'staff_id' => $userId,
                ]);

                /***
                 * Account Entries
                 */
                $createCreditNoteEntries = SalesInvoiceCreditNoteTwoHelper::createSalesInvoiceAccountEntries($amountToCredit, $request->profit_center_id, $invoice->id, $accountId, $totalCostOfGoodsSold);
                if ($createCreditNoteEntries !== null) {
                    return JsonResponser::send(true, $createCreditNoteEntries, null, 200);
                }
            
            }


            // // Send email to multiple recipients
            // Mail::to($emails)->send(new CreditNoteEmail($maildata));
            // // var_dump( Mail:: failures());

            $currentUserInstance = auth()->user();
            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $creditNote->id,
                'action_type' => "Models\Finance\CreditNote",
                'log_name' => "Credit note created Successfully",
                'description' => "Credit note created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Credit note created successfully', $creditNote, 201);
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

    public function showCreditNote($id)
    {
        try {
            $record = FinCreditNote::with(['customer', 'staff', 'invoice', 'invoice.invoiceProducts', 'salesreturn' ,'salesreturn.salesreturnproducts'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function previewCreditNote($credit_note_id)
    {
        $creditNote = FinCreditNote::with(['salesreturn', 'invoice', 'customer', 'staff'])->where("id", $credit_note_id)->first();

        $pdf = Pdf::loadView('creditnote.creditnote', ['creditNote' => $creditNote])->stream();


        return $pdf->header('Content-Type', 'application/pdf')
               ->header('Content-Disposition', 'inline; filename="creditnote.pdf"');
    }

    public function downloadCreditNote($credit_note_id)
    {
        $creditNote = FinCreditNote::with(['salesreturn', 'invoice', 'customer', 'staff'])->where("id", $credit_note_id)->first();

        $pdf = Pdf::loadView('creditnote.creditnote', ['creditNote' => $creditNote]);

        $filename = 'creditnote.pdf';

        return $pdf->download($filename);
    }
}
