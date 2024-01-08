<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Sales;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SbscPackage\Finance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Exports\Sales\SalesInvoiceReportExport;
use SbscPackage\Finance\Helpers\FileUploadHelper;
use SbscPackage\Finance\Helpers\UniqueIDHelper;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Models\Sales\FinReceipt;
use SbscPackage\Finance\Models\Sales\FinSalesInvoice;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;
use SbscPackage\Crm\Models\Institution;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Models\Accounting\FinJournalEntry;
use SbscPackage\Finance\Models\Sales\FinSalesInvoiceAccountEntry;
use SbscPackage\Finance\Models\Sales\FinSalesInvoiceHistory;
use SbscPackage\Finance\Models\Sales\FinSalesInvoiceProduct;

// use SbscPackage\Inventory\Exports\ReportExport;


class SalesInvoiceController extends BaseController
{
    //stats
    public function stats(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $dateFilter = $request->date_filter;
        $is_recurring = $request->is_recurring; //Active, Inactive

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

        $dateSearchParams = (!is_null($request->start_date) && !is_null($request->end_date)) ? true : false;

        try {
            $invoiceIssued = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            $invoiceTotalValue = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_billable');

            $amountPaid = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_paid');


            $amountOutstanding = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter){
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_due');

            $data = [
                'invoiceIssued' => $invoiceIssued,
                'invoiceTotalValue' => $invoiceTotalValue,
                'amountPaid' => $amountPaid,
                'amountOutstanding' => $amountOutstanding,
            ];
            
            
            return JsonResponser::send(false, 'Record(s) found successfully.', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all customers
    public function allInvoices(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $sortBy = $request->sort_by;
        $filterBy = $request->filter_by;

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

        $dateSearchParams = (!is_null($request->start_date) && !is_null($request->end_date)) ? true : false;

        try {

            $record =  FinSalesInvoice::with(['customer'])
            ->when($searchParam, function ($query) use ($searchParam) {
                return $query->where('invoiceID', 'LIKE', '%' . $searchParam . '%');
            })
            ->when($sortBy, function ($query) use ($sortBy){
                if($sortBy === "alphabetically") {
                    return $query->orderBy('invoiceID', 'ASC');
                }elseif ($sortBy === "old_to_new") {
                    return $query->orderBy('id', 'ASC');
                }elseif ($sortBy === "new_to_old") {
                    return $query->orderBy('id', 'DESC');
                }elseif ($sortBy === "amount_due_ascending") {
                    return $query->orderBy('amount_due', 'ASC');
                }elseif ($sortBy === "amount_due_descending") {
                    return $query->orderBy('amount_due', 'DESC');
                }elseif ($sortBy === "due_date_ascending") {
                    return $query->orderBy('due_date', 'ASC');
                }elseif ($sortBy === "due_date_descending") {
                    return $query->orderBy('due_date', 'DESC');
                }elseif ($sortBy === "invoice_amount_ascending") {
                    return $query->orderBy('amount_billable', 'ASC');
                }elseif ($sortBy === "invoice_amount_descending") {
                    return $query->orderBy('amount_billable', 'DESC');
                }else{
                    return $query->orderBy('id', 'DESC');
                }
            })
            ->when($filterBy, function ($query) use ($filterBy){
                if($filterBy === "draft") {
                    return $query->where('share_status', 'Draft');
                }elseif ($filterBy === "sent") {
                    return $query->where('share_status', 'Sent');
                }elseif ($filterBy === "pending") {
                    return $query->where('share_status', 'Approval Pending');
                }elseif ($filterBy === "partially_paid") {
                    return $query->where('payment_status', 'Partial Payment');
                }elseif ($filterBy === "unpaid") {
                    return $query->where('payment_status', 'Unpaid');
                }elseif ($filterBy === "overdue") {
                    return $query->where('status', 'Overdue');
                }elseif ($filterBy === "void") {
                    return $query->where('is_voided', 'true');
                }elseif ($filterBy === "bad_debt") {
                    return $query->where('payment_status', 'Bad Debt');
                }
            })
            ->when($dateSearchParams, function($query) use($request){
                $startDate =  Carbon::parse($request->start_date);
                $endDate =  Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                return $query->where('created_at', '>=', $carbonDateFilter);
            })
            ->orderBy("id", "DESC");

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
            
            if($export){
                $record->get();
                return Excel::download(new SalesInvoiceReportExport($record), 'salesinvoicereportdata.xlsx');
            }else{
                $record->paginate(10);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all invoices not paginated
    public function allCustomerInvoicesNotPaginated(Request $request)
    {
        try {
            $record =  FinSalesInvoice::get();

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }


    //single customer invoices paginated
    public function allInvoicesByCustomerIDPaginated(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $sortBy = $request->sort_by;
        $filterBy = $request->filter_by;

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

        $dateSearchParams = (!is_null($request->start_date) && !is_null($request->end_date)) ? true : false;

        try {
            $record =  FinSalesInvoice::where('customer_id', $id)
                ->with(['customer', 'staff', 'invoiceProducts', 'InvoicePayment', 'profitCenter'])
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('invoiceID', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($sortBy, function ($query) use ($sortBy){
                    if($sortBy === "alphabetically") {
                        return $query->orderBy('invoiceID', 'ASC');
                    }elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    }elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    }elseif ($sortBy === "amount_due_ascending") {
                        return $query->orderBy('amount_due', 'ASC');
                    }elseif ($sortBy === "amount_due_descending") {
                        return $query->orderBy('amount_due', 'DESC');
                    }elseif ($sortBy === "due_date_ascending") {
                        return $query->orderBy('due_date', 'ASC');
                    }elseif ($sortBy === "due_date_descending") {
                        return $query->orderBy('due_date', 'DESC');
                    }elseif ($sortBy === "invoice_amount_ascending") {
                        return $query->orderBy('amount_billable', 'ASC');
                    }elseif ($sortBy === "invoice_amount_descending") {
                        return $query->orderBy('amount_billable', 'DESC');
                    }else{
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy){
                    if($filterBy === "draft") {
                        return $query->where('share_status', 'Draft');
                    }elseif ($filterBy === "sent") {
                        return $query->where('share_status', 'Sent');
                    }elseif ($filterBy === "pending") {
                        return $query->where('share_status', 'Approval Pending');
                    }elseif ($filterBy === "partially_paid") {
                        return $query->where('payment_status', 'Partial Payment');
                    }elseif ($filterBy === "unpaid") {
                        return $query->where('payment_status', 'Unpaid');
                    }elseif ($filterBy === "overdue") {
                        return $query->where('status', 'Overdue');
                    }elseif ($filterBy === "void") {
                        return $query->where('is_voided', 'true');
                    }elseif ($filterBy === "bad_debt") {
                        return $query->where('payment_status', 'Bad Debt');
                    }
                })
                ->when($dateSearchParams, function($query) use($request){
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC");

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
            
            if($export){
                $record->get();
                return Excel::download(new SalesInvoiceReportExport($record), 'salesinvoicereportdata.xlsx');
            }else{
                $record->paginate(10);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //single customer invoices not paginated
    public function allInvoicesByCustomerIDNotPaginated($id)
    {
        try {
            $record =  FinSalesInvoice::where('customer_id', $id)
                ->get();

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
            
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function createInvoice(Request $request)
    {       
        try {
            DB::beginTransaction();
            if (class_exists(Institution::class)) {
                $customerID =  Institution::find($request->customer_id);
                if(!$customerID){
                    return JsonResponser::send(true, "Record(s) not found.", null, 200);
                }
            }

            $staff = UserMgtHelper::userInstance();

            $salesAccountID = $request->sales_account_id;

            if ($request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signature");
            }else{
                $signatureUrl = null;
            }

            if ($request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "Invoice");
            }else{
                $fileUrl = null;
            }

            
            $invoiceID = UniqueIDHelper::generateConfiguredInvoiceID();               //$this->generateInvoiceID();
            $invoice = FinSalesInvoice::create([
                'customer_id' => $request->customer_id,
                'invoiceID' => $invoiceID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'account_id' => $request->sales_account_id,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'currency_amount' =>  $this->productsRetailPriceTotal($request->products),      //$request->currency_amount,
                'transaction_value' => $this->productsRetailPriceTotal($request->products), //$request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'link' => 'inv_'.now().'.pdf',
                'staff_id' => $staff->id,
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

        
				$invoiceProduct = FinSalesInvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $invoice->id,
                    'unit_price' => $inventoryPrice, //unit not as in cost of a product 
                    'discount_amount' => $discountAmount,
                    'quantity' => $product['quantity'],
                    'vat' => $vat,
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100),
                    'staff_id' => $staff->id,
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

            $invoiceHistory = FinSalesInvoiceHistory::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $invoice->id,
                'invoiceID' => $invoiceID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'naira_equivalent' => $request->naira_equivalent,
                'current_amount' => $this->productsRetailPriceTotal($request->products), //$request->current_amount,
                'transaction_value' => $this->productsRetailPriceTotal($request->products), //$request->transaction_value,
                'shipping_charge' => $request->shipping_charge,
                'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $staff->id,
            ]);

            $customer = User::findOrFail($request->customer_id);
            $customerName = $customer->firstname .' ' .$customer->lastname;


            /***
             * Account Entries
             */
             
            if ($request->share_status === "Sent") {
                // $createSalesEntries = SalesInvoiceCreateHelper::createSalesInvoiceAccountEntries($request->transaction_value, $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $invoice->id);
                $createSalesEntries = SalesInvoiceCreateTwoHelper::createSalesInvoiceAccountEntries($this->productsRetailPriceTotal($request->products), $this->productsCostOfGoodsTotal($request->products), $request->profit_center_id, $invoice->id, $salesAccountID, $request->shipping_charge);
                if ($createSalesEntries !== null) {
                    return JsonResponser::send(true, $createSalesEntries, null, 200);
                }

                $salesReport = $this->salesReportAllEntries($request->products, $invoiceID, $customerName, $request->profit_center_id);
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
                'action_type' => "Models\FinInvoice",
                'log_name' => "Invoice created successfully",
                'description' => "Invoice created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Invoice created successfully', $invoice, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
        $record = FinSalesInvoice::find($id);

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $staff = UserMgtHelper::userInstance();

            $salesAccountID = $request->sales_account_id;


            if ($request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            }else{
                $signatureUrl = $record->signature;
            }

            if ($request->file != null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "Invoice");
            }else{
                $fileUrl = $record->file;
            }

            //check if Invoice already has a payment received. If true, return you cannot update this invoice
            $checkRelationship = FinSalesInvoice::has('invoicePayment')->where("id", $id)->first();
            if($checkRelationship || $record->share_status == "Sent"){
                return JsonResponser::send(true, 'You cannot edit this Invoice. Payment has been recorded or it has been sent to the customer involved', null, 200);
            }

            $checkForJERecord = FinSalesInvoiceAccountEntry::where("invoice_id", $id)->first();
            if(!is_null($checkForJERecord)){
                $journalEntry = FinJournalEntry::find($checkForJERecord->journal_entry_id);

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
                'staff_id' => $staff->id,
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

				$invoiceProduct = FinSalesInvoiceProduct::firstOrCreate([
					'inventory_id' => $product['product_id'],
					'invoice_id' => $record->id,
                    'discount_amount' => $discountAmount,
                    'unit_price' => $inventoryPrice,
                    'sum_total' => (($inventoryPrice * $product['quantity']) - $discountAmount) + (($inventoryPrice * $product['quantity']) * $vat / 100),
                    'quantity' => $product['quantity'],
                    'vat' => $vat,
                    'staff_id' => $staff->id,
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


            $invoiceHistory = FinSalesInvoiceHistory::create([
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
                'staff_id' => $staff->id,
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

    
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinInvoice",
                'action' => "Update",
                'log_name' => "Invoice updated Successfully",
                'description' => "Invoice updated successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Invoice updated successfully', $record, 201);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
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

    protected function productsRetailPriceTotal($products)
    {
        $totalRetailAmount = 0.00;

        foreach ($products as $productSelected) {
            $product = InventoryProduct::find($productSelected["product_id"]);
            
            if ($product) {
                $unitRetailPrice = !empty($product->retail_price) ? $product->retail_price : 0.00;
                $totalRetailAmount += $unitRetailPrice * $productSelected["quantity"];
            }
        }

        return $totalRetailAmount;
    }

    public function show($id)
    {
        try {
            
            $record = FinSalesInvoice::with(['customer', 'staff', 'invoiceProducts', 'invoicePayment', 'profitCenter', 'salesInvoiceAccountEntry'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }




 
}