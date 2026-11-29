<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Sales\SalesInvoiceReportExport;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Illuminate\Support\Facades\Validator;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order as SalesOrder;
use SbscPackage\Crm\Models\Institution;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoiceAccountEntry;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoiceHistory;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoiceProduct;
use Illuminate\Support\Facades\Mail;
use Damoscky\AccountingFinance\Mail\FinSalesInvoiceEmail;

// use SbscPackage\Inventory\Exports\ReportExport;


class SalesInvoiceController extends BaseController
{
    //stats
    public function stats(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoices')){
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

    //all Sales Invoice
    public function allSalesInvoices(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoices')){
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
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $searchParam . '%');
            })
            ->when($sortBy, function ($query) use ($sortBy){
                if($sortBy === "alphabetically") {
                    return $query->orderBy('sales_InvoiceId', 'ASC');
                }elseif ($sortBy === "old_to_new") {
                    return $query->orderBy('id', 'ASC');
                }elseif ($sortBy === "new_to_old") {
                    return $query->orderBy('id', 'DESC');
                }elseif ($sortBy === "amount_due_ascending") {
                    return $query->orderBy('sub_total', 'ASC');
                }elseif ($sortBy === "amount_due_descending") {
                    return $query->orderBy('sub_total', 'DESC');
                }elseif ($sortBy === "due_date_ascending") {
                    return $query->orderBy('due_date', 'ASC');
                }elseif ($sortBy === "due_date_descending") {
                    return $query->orderBy('due_date', 'DESC');
                }else{
                    return $query->orderBy('id', 'DESC');
                }
            })
            ->when($filterBy, function ($query) use ($filterBy){
                if($filterBy === "draft") {
                    return $query->where('status', 'Draft');
                }elseif ($filterBy === "sent") {
                    return $query->where('status', 'Sent');
                }elseif ($filterBy === "pending") {
                    return $query->where('status', 'Approval Pending');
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
            
            if($export){
                $record = $record->get();
                return Excel::download(new SalesInvoiceReportExport($record), 'salesinvoicereportdata.xlsx');
            }else{
                $record = $record->paginate(10);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all sales invoices not paginated
    public function allSalesInvoicesNotPaginated(Request $request)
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

    //all customer not paginated
    public function allCustomerNotPaginated(Request $request)
    {
        try {

            if (class_exists(Institution::class)) {
                $record =  Institution::get();

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            }

            return JsonResponser::send(true, 'Please Install CRM module.', [], 400);
            
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //single customer
    public function singleCustomer($id)
    {
        try {

            if (class_exists(Institution::class)) {
                $record =  Institution::with('orders.orderDetails')->where('id', $id)->first();

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            }

            return JsonResponser::send(true, 'Please Install CRM module.', [], 400);
            
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }


    //single customer invoices paginated
    public function allInvoicesByCustomerIDPaginated(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.sales.invoices')){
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

    public function createSalesInvoice(Request $request)
    {      
        if(!auth()->user()->hasPermission('create.financeofficer.sales.invoices')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $validate = $this->validateSalesInvoiceRequest($request);

            if ($validate->fails()) {
                return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
            }

            if (class_exists(Institution::class)) {
                $customerID =  Institution::find($request->customer_id);
                if(!$customerID){
                    return JsonResponser::send(true, "Institution User Record(s) not found.", null, 200);
                }
            }

            if (class_exists(SalesOrder::class)) {
                $salesOrderId =  SalesOrder::find($request->sales_order_id);
                if(is_null($salesOrderId)){
                    return JsonResponser::send(true, "Sales Order Record(s) not found.", null, 200);
                }
            }

            $staff = UserMgtHelper::userInstance();
            $companyId = UserMgtHelper::userCompanyInstance();

            if ($request->signature !== null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signature");
            }else{
                $signatureUrl = null;
            }

            if ($request->file !== null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "SalesInvoice");
            }else{
                $fileUrl = null;
            }

            if ($request->other_documents !== null) {
                $documentUrl = FileUploadHelper::singleStringFileUpload($request->other_documents, "SalesInvoice");
            }else{
                $documentUrl = null;
            }

            if(isset($request->emails)){
                foreach ($request->emails as $email) {
                    $emailString = implode('|', $request->emails);
                }
            }else{
                $emailString = "";
            }
            
            $sales_InvoiceId = UniqueIDHelper::generateConfiguredInvoiceID();
            $invoice = FinSalesInvoice::create([
                'customer_id' => $request->customer_id,
                'company_id' => $companyId,
                'sales_order_id' => $request->sales_order_id,
                'fin_chart_of_account_id' => $request->account_id,
                'fin_section_id' => $request->section_id,
                'sales_InvoiceId' => $sales_InvoiceId,
                'issued_date' => $request->issued_date,
                'due_date' => $request->due_date,
                'recurring_start_date' => $request->recurring_start_date,
                'recurring_end_date' => $request->recurring_end_date,
                'repeat_option' => $request->repeat_option,
                'is_recurring' => $request->is_recurring,
                'comment' => $request->comment,
                'email' => $emailString,
                'base_currency' => $request->base_currency,
                'transaction_currency' => $request->transaction_currency,
                'shipping_charge' => $request->shipping_charge,
                'sub_total' => $request->sub_total,
                'amount_due' => $request->total_amount,
                'total_amount' => $request->total_amount,
                'status' => $request->status, //Draft, Sent, Approval Pending, Paid
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'other_documents' => $documentUrl,
                'staff_id' => $staff->id,
            ]);

            //send email
            // foreach ($request->emails as $email) {
            //     Mail::to($email)->send(new FinSalesInvoiceEmail($invoice));
            // }
            
            $currentUserInstance = auth()->user();
            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $invoice->id,
                'action_type' => "Models\FinSalesInvoice",
                'action' => "Create",
                'log_name' => "Financial Sales Invoice created successfully",
                'description' => "Financial Sales Invoice created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Financial Sales Invoice created successfully', $invoice, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function updateSalesInvoice(Request $request, $id)
    {
        $record = FinSalesInvoice::find($id);

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $staff = UserMgtHelper::userInstance();

            $salesAccountID = $request->sales_account_id;


            if ($request->signature !== null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signature");
            }else{
                $signatureUrl = $record->signature;
            }

            if ($request->file !== null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "SalesInvoice");
            }else{
                $fileUrl = $record->file;
            }

            if ($request->other_documents !== null) {
                $documentUrl = FileUploadHelper::singleStringFileUpload($request->other_documents, "SalesInvoice");
            }else{
                $documentUrl = $record->other_documents;
            }

            if(isset($request->emails)){
                foreach ($request->emails as $email) {
                    $emailString = implode('|', $request->emails);
                }
            }else{
                $emailString = $record->emails;
            }

            $sales_InvoiceId = UniqueIDHelper::generateConfiguredInvoiceID();
            $record->update([
                'customer_id' => $request->customer_id,
                'sales_order_id' => $request->sales_order_id,
                'fin_chart_of_account_id' => $request->account_id,
                'fin_section_id' => $request->section_id,
                'issued_date' => $request->issued_date,
                'due_date' => $request->due_date,
                'comment' => $request->comment,
                'email' => $emailString,
                'base_currency' => $request->base_currency,
                'transaction_currency' => $request->transaction_currency,
                'shipping_charge' => $request->shipping_charge,
                'sub_total' => $request->sub_total,
                'total_amount' => $request->total_amount,
                'status' => $request->status, //Draft, Sent, Approval Pending, Paid
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'other_documents' => $documentUrl,
            ]);

    
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinSalesInvoice",
                'action' => "Update",
                'log_name' => "Financial Sales Invoice updated Successfully",
                'description' => "Financial Sales Invoice updated successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Financial Sales Invoice updated successfully', $record, 201);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    private function validateSalesInvoiceRequest(Request $request)
    {
        $rules = [
            'customer_id' => 'required|exists:institutions,id',
            'sales_order_id' => 'required|exists:orders,id',
            'section_id' => 'required|exists:fin_sections,id',
            'comment' => 'nullable',
            'base_currency' => 'required',
            'transaction_currency' => 'required',
            'sub_total' => 'required',
            'issued_date' => 'required',
            'due_date' => 'required',
            'is_recurring' => 'required',
            'recurring_start_date' => 'required_if:is_recurring,true',
            'recurring_end_date' => 'required_if:is_recurring,true',
        ];
        
        $validate = Validator::make($request->all(), $rules);
        return $validate;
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
            
            $record = FinSalesInvoice::with(['customer', 'staff', 'invoiceProducts', 'salesOrder.orderDetails', 'invoicePayment', 'profitCenter', 'salesInvoiceAccountEntry'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function sendInvoiceViaEmail($salesInvoiceId)
    {
        try {
            
            $record = FinSalesInvoice::with(['customer', 'staff', 'invoiceProducts', 'salesOrder.orderDetails', 'invoicePayment', 'profitCenter', 'salesInvoiceAccountEntry'])->where('id', $salesInvoiceId)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            $data = [
                'record' => $record,
            ];

            $invoicePDF = PDF::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('financeofficer.salesinvoice.pdf.salesinvoicepayment', $data);

            if (isset($invoicePDF)) {
                $fileUrl = FileUploadHelper::singleBinaryFileUpload($invoicePDF->output(), "SalesInvoice");
            }else{
                $fileUrl = null;
            }

            Mail::to($record->customer->email)->send(new FinSalesInvoiceEmail($fileUrl));

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }




 
}