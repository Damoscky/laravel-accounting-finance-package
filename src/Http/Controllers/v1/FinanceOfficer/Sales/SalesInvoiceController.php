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
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoicePayment;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceiptHistory;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceipt;
use Damoscky\AccountingFinance\Models\Configuration\FinSalesInvoiceSettings;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoiceProduct;
use Illuminate\Support\Facades\Mail;
use Damoscky\AccountingFinance\Mail\FinSalesInvoiceEmail;
use Damoscky\AccountingFinance\Mail\FinSalesInvoicePaymentReminderEmail;
use Storage;
use Str;
use Illuminate\Support\Facades\URL;

class SalesInvoiceController extends BaseController
{
    //stats
    public function stats(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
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
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            $invoiceTotalValue = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_billable');

            $amountPaid = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_paid');


            $amountOutstanding = FinSalesInvoice::where("is_recurring", $is_recurring)
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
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
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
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
                    $query->where('sales_InvoiceId', 'LIKE', '%' . $searchParam . '%')
                        ->orWhereHas('customer', function ($query) use ($searchParam) {
                            $query->where('institution_name', 'LIKE', '%' . $searchParam . '%');
                        });
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    if ($sortBy === "alphabetically") {
                        return $query->orderBy('sales_InvoiceId', 'ASC');
                    } elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    } elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    } elseif ($sortBy === "amount_due_ascending") {
                        return $query->orderBy('sub_total', 'ASC');
                    } elseif ($sortBy === "amount_due_descending") {
                        return $query->orderBy('sub_total', 'DESC');
                    } elseif ($sortBy === "due_date_ascending") {
                        return $query->orderBy('due_date', 'ASC');
                    } elseif ($sortBy === "due_date_descending") {
                        return $query->orderBy('due_date', 'DESC');
                    } else {
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    if ($filterBy === "draft") {
                        return $query->where('status', 'Draft');
                    } elseif ($filterBy === "sent") {
                        return $query->where('status', 'Sent');
                    } elseif ($filterBy === "approval pending") {
                        return $query->where('status', 'Approval Pending');
                    } elseif ($filterBy === "partially_paid") {
                        return $query->where('payment_status', 'Partial Payment');
                    } elseif ($filterBy === "unpaid") {
                        return $query->where('payment_status', 'Unpaid');
                    } elseif ($filterBy === "overdue") {
                        return $query->where('status', 'Overdue');
                    } elseif ($filterBy === "void") {
                        return $query->where('is_voided', 'true');
                    } elseif ($filterBy === "bad_debt") {
                        return $query->where('payment_status', 'Bad Debt');
                    }
                })
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC");

            if ($export) {
                $record = $record->get();
                return Excel::download(new SalesInvoiceReportExport($record), 'salesinvoicereportdata.xlsx');
            } else {
                $record = $record->paginate(10);
            }

            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all sales invoices not paginated
    public function allSalesInvoicesNotPaginated()
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record =  FinSalesInvoice::get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all customer not paginated
    public function allCustomerNotPaginated()
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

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
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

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
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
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
                    return $query->where('sales_InvoiceId', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    if ($sortBy === "alphabetically") {
                        return $query->orderBy('sales_InvoiceId', 'ASC');
                    } elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    } elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    } elseif ($sortBy === "amount_due_ascending") {
                        return $query->orderBy('amount_due', 'ASC');
                    } elseif ($sortBy === "amount_due_descending") {
                        return $query->orderBy('amount_due', 'DESC');
                    } elseif ($sortBy === "due_date_ascending") {
                        return $query->orderBy('due_date', 'ASC');
                    } elseif ($sortBy === "due_date_descending") {
                        return $query->orderBy('due_date', 'DESC');
                    } elseif ($sortBy === "invoice_amount_ascending") {
                        return $query->orderBy('amount_billable', 'ASC');
                    } elseif ($sortBy === "invoice_amount_descending") {
                        return $query->orderBy('amount_billable', 'DESC');
                    } else {
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    if ($filterBy === "draft") {
                        return $query->where('share_status', 'Draft');
                    } elseif ($filterBy === "sent") {
                        return $query->where('share_status', 'Sent');
                    } elseif ($filterBy === "pending") {
                        return $query->where('share_status', 'Approval Pending');
                    } elseif ($filterBy === "partially_paid") {
                        return $query->where('payment_status', 'Partial Payment');
                    } elseif ($filterBy === "unpaid") {
                        return $query->where('payment_status', 'Unpaid');
                    } elseif ($filterBy === "overdue") {
                        return $query->where('status', 'Overdue');
                    } elseif ($filterBy === "void") {
                        return $query->where('is_voided', 'true');
                    } elseif ($filterBy === "bad_debt") {
                        return $query->where('payment_status', 'Bad Debt');
                    }
                })
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC");

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }

            if ($export) {
                $record->get();
                return Excel::download(new SalesInvoiceReportExport($record), 'salesinvoicereportdata.xlsx');
            } else {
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

            if ($record->isEmpty()) {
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
        if (!auth()->user()->hasPermission('create.financeofficer.sales.invoices')) {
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
                if (!$customerID) {
                    return JsonResponser::send(true, "Institution User Record(s) not found.", null, 200);
                }
            }

            if (class_exists(SalesOrder::class)) {
                $salesOrderId =  SalesOrder::find($request->sales_order_id);
                if (is_null($salesOrderId)) {
                    return JsonResponser::send(true, "Sales Order Record(s) not found.", null, 200);
                }
            }

            $staff = UserMgtHelper::userInstance();
            $companyId = UserMgtHelper::userCompanyInstance();
            $userInstanceRole = UserMgtHelper::checkUserRole(['financemanager']);

            if ($request->signature !== null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signature");
            } else {
                $signatureUrl = null;
            }

            if ($request->file !== null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "SalesInvoice");
            } else {
                $fileUrl = null;
            }

            if ($request->other_documents !== null) {
                $documentUrl = FileUploadHelper::singleStringFileUpload($request->other_documents, "SalesInvoice");
            } else {
                $documentUrl = null;
            }

            $emailString = isset($request->emails) ? implode('|', $request->emails) : null;

            // $emailString = "";
            // if (isset($request->emails)) {
            //     foreach ($request->emails as $email) {
            //         $emailString = implode('|', $request->emails);
            //     }
            // } else {
            //     $emailString = "";
            // }

            $share_status = $request->share_status;
            if ($share_status != "Draft" && $userInstanceRole === false) {
                $status = "Approval Pending";
            }

            $today = Carbon::now();

            $sales_InvoiceId = UniqueIDHelper::generateConfiguredInvoiceID();
            $invoice = FinSalesInvoice::create([
                'customer_id' => $request->customer_id,
                'company_id' => $companyId,
                'sales_order_id' => $request->sales_order_id,
                'fin_chart_of_account_id' => $request->account_id,
                'fin_section_id' => $request->section_id, //same as profit center
                'sales_InvoiceId' => $sales_InvoiceId,
                'issued_date' => $request->issued_date,
                'due_date' => $request->due_date,
                'recurring_start_date' => $request->recurring_start_date,
                'recurring_end_date' => $request->recurring_end_date,
                'repeat_option' => $request->repeat_option,
                'is_recurring' => $request->is_recurring,
                'comment' => $request->comment,
                'emails' => $emailString,
                'base_currency' => $request->base_currency,
                'transaction_currency' => $request->transaction_currency,
                'shipping_charge' => $request->shipping_charge,
                'sub_total' => $request->sub_total,
                'amount_due' => $request->total_amount,
                'total_amount' => $request->total_amount,
                'amount_billable' => $request->total_amount,
                'status' => ($request->due_date < $today && $request->total_amount > 0) ? "Overdue" : "Not Overdue",
                'share_status' => $share_status, //Draft, Sent, Approval Pending, Paid
                'file' => $fileUrl,
                'link' => null,
                'signature' => $signatureUrl,
                'other_documents' => $documentUrl,
                'staff_id' => $staff->id,
            ]);

            $createVersionHistory = FinSalesInvoiceHistory::create([
                'invoice_id' => $invoice->id,
                'customer_id' => $request->customer_id,
                'company_id' => $companyId,
                'sales_order_id' => $request->sales_order_id,
                'account_id' => $request->account_id,
                'fin_section_id' => $request->section_id,
                'invoiceID' => $sales_InvoiceId,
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
                'amount_billable' => $request->total_amount,
                'transaction_value' => $request->total_amount,
                'status' => ($request->due_date < $today && $request->total_amount > 0) ? "Overdue" : "Not Overdue",
                'share_status' => $share_status, //Draft, Sent, Approval Pending, Paid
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
        $companyId = UserMgtHelper::userCompanyInstance();

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $staff = UserMgtHelper::userInstance();
            $userInstanceRole = UserMgtHelper::checkUserRole(['financemanager']);
            $salesAccountID = $request->sales_account_id;

            if ($record->share_status == "Sent") {
                return JsonResponser::send(true, 'Invoice has already been sent.', null, 400);
            }


            if ($request->signature !== null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signature");
            } else {
                $signatureUrl = $record->signature;
            }

            if ($request->file !== null) {
                $fileUrl = FileUploadHelper::singleStringFileUpload($request->file, "SalesInvoice");
            } else {
                $fileUrl = $record->file;
            }

            if ($request->other_documents !== null) {
                $documentUrl = FileUploadHelper::singleStringFileUpload($request->other_documents, "SalesInvoice");
            } else {
                $documentUrl = $record->other_documents;
            }

            // $emailString = [];
            if (isset($request->emails)) {
                foreach ($request->emails as $email) {
                    $emailString = implode('|', $request->emails);
                }
            } else {
                $emailString = $record->emails;
            }

            $today = Carbon::now();

            $share_status = $request->share_status;
            if ($share_status != "Draft" && $userInstanceRole === false) {
                $status = "Approval Pending";
            }

            $record->update([
                'customer_id' => $request->customer_id ?? $record->customer_id,
                'sales_order_id' => $request->sales_order_id ?? $record->sales_order_id,
                'fin_chart_of_account_id' => $request->account_id ?? $record->fin_chart_of_account_id,
                'fin_section_id' => $request->section_id ?? $record->fin_section_id,
                'issued_date' => $request->issued_date ?? $record->issued_date,
                'due_date' => $request->due_date ?? $record->due_date,

                'comment' => $request->comment ?? $record->comment,
                'emails' => $emailString,
                'base_currency' => $request->base_currency ?? $record->base_currency,
                'transaction_currency' => $request->transaction_currency ?? $record->transaction_currency,
                'shipping_charge' => $request->shipping_charge ?? $record->shipping_charge,
                'sub_total' => $request->sub_total ?? $record->sub_total,
                'amount_due' => $request->total_amount ?? $record->total_amount,
                'total_amount' => $request->total_amount ?? $record->total_amount,
                'status' => ($record->due_date < $today && $record > 0) ? "Overdue" : "Not Overdue",
                'share_status' => $share_status,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'other_documents' => $documentUrl,
                'staff_id' => $staff->id,
            ]);

            FinSalesInvoiceHistory::create([
                'invoice_id' => $record->id,
                'customer_id' => $request->customer_id ?? $record->customer_id,
                'company_id' => $companyId,
                'sales_order_id' => $request->sales_order_id ?? $record->sales_order_id,
                'account_id' => $request->account_id ?? $record->fin_chart_of_account_id,
                'fin_section_id' => $request->section_id ?? $record->fin_section_id,
                'invoiceID' => $record->sales_InvoiceId,
                'issued_date' => $request->issued_date ?? $record->issued_date,
                'due_date' => $request->due_date ?? $record->due_date,
                'recurring_start_date' => $request->recurring_start_date ?? $record->recurring_start_date,
                'recurring_end_date' => $request->recurring_end_date ?? $record->recurring_end_date,
                'repeat_option' => $request->repeat_option ?? $record->repeat_option,
                'is_recurring' => $request->is_recurring ?? $record->is_recurring,
                'comment' => $request->comment ?? $record->comment,
                'email' => $emailString,
                'base_currency' => $request->base_currency ?? $record->base_currency,
                'transaction_currency' => $request->transaction_currency ?? $record->transaction_currency,
                'shipping_charge' => $request->shipping_charge ?? $record->shipping_charge,
                'sub_total' => $request->sub_total ?? $record->sub_total,
                'amount_due' => $request->total_amount ?? $record->total_amount,
                'amount_billable' => $request->total_amount ?? $record->total_amount,
                'transaction_value' => $request->total_amount ?? $record->total_amount,
                'status' => ($record->due_date < $today && $record > 0) ? "Overdue" : "Not Overdue",
                'share_status' => $share_status,
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'other_documents' => $documentUrl,
                'staff_id' => $staff->id,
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

    public function updateSalesInvoiceStatus(Request $request, $id)
    {
        $record = FinSalesInvoice::find($id);

        if (!$record) {
            return JsonResponser::send(true, 'Invoice Not Found', null, 200);
        }

        try {
            DB::beginTransaction();

            $staff = UserMgtHelper::userInstance();
            $userInstanceRole = UserMgtHelper::checkUserRole(['financemanager']);

            if ($record->share_status == "Sent") {
                return JsonResponser::send(true, 'Invoice has already been sent.', null, 400);
            }

            $share_status = $request->share_status;

            if ($share_status != "Draft" && $userInstanceRole === false) {
                $status = "Approval Pending";
            }

            $record->update([
                'share_status' => $share_status,
            ]);

            FinSalesInvoiceHistory::create([
                'invoice_id' => $record->id,
                'customer_id' => $record->customer_id,
                'company_id' => $record->company_id,
                'sales_order_id' => $record->sales_order_id,
                'account_id' => $record->fin_chart_of_account_id,
                'fin_section_id' => $record->fin_section_id,
                'invoiceID' => $record->sales_InvoiceId,
                'issued_date' => $record->issued_date,
                'due_date' => $record->due_date,
                'recurring_start_date' => $record->recurring_start_date,
                'recurring_end_date' => $record->recurring_end_date,
                'repeat_option' => $record->repeat_option,
                'is_recurring' =>  $record->is_recurring,
                'comment' => $record->comment,
                'emails' => $record->emails,
                'base_currency' => $record->base_currency,
                'transaction_currency' => $record->transaction_currency,
                'shipping_charge' => $record->shipping_charge,
                'sub_total' => $record->sub_total,
                'amount_due' => $record->total_amount,
                'amount_billable' => $record->total_amount,
                'transaction_value' =>  $record->total_amount,
                'status' =>  $record->status,
                'share_status' => $share_status,
                'file' => $record->file,
                'signature' => $record->signature,
                'other_documents' => $record->other_documents,
                'staff_id' => $staff->id,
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
            $record = FinSalesInvoice::with(['customer', 'staff', 'invoiceProducts', 'salesOrder.orderDetails', 'salesOrder.priceDetails',  'salesOrder.orderPriceDetails', 'invoicePayment', 'profitCenter', 'salesInvoiceAccountEntry'])
                ->withCount(['invoiceHistories', 'invoicePayment'])
                ->where('id', $id)
                ->first();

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

            $invoicePDF = PDF::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('Finance::invoice.single_invoice', $data);
            // $invoicePDF = PDF::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('financeofficer.salesinvoice.pdf.salesinvoicepayment', $data);

            if (isset($invoicePDF)) {
                // $fileContent = $invoicePDF->output(); // get the content of the PDF
                // $fileUrl = FileUploadHelper::singleBinaryFileUpload($fileContent, "SalesInvoice");

                $fileExt = "pdf";
                $name = 'invoice_' . $record->sales_InvoiceId . '.' . $fileExt;
                $fileUrl = config('app.url') . 'assets/financeofficer/' . $name;
                Storage::disk('financeofficer')->put($name, $invoicePDF->output());
            } else {
                $fileUrl = null;
            }

            Mail::to("juwonloiroayo@gmail.com")->send(new FinSalesInvoiceEmail($fileUrl));
            // Mail::to($record->customer->email)->send(new FinSalesInvoiceEmail($fileUrl));
            // Mail::to("akinwunmi.damilola@yahoo.com")->send(new FinSalesInvoiceEmail($fileUrl));

            return JsonResponser::send(false, 'Invoice Sent successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function sendPaymentReminderViaEmail($salesInvoiceId)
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
                // $fileContent = $invoicePDF->output(); // get the content of the PDF
                // $fileUrl = FileUploadHelper::singleBinaryFileUpload($fileContent, "SalesInvoice");

                $fileExt = "pdf";
                $name = 'invoice_' . $record->sales_InvoiceId . '.' . $fileExt;
                $fileUrl = config('app.url') . 'assets/financeofficer/' . $name;
                Storage::disk('financeofficer')->put($name, $invoicePDF->output());
            } else {
                $fileUrl = null;
            }

            Mail::to("juwonloiroayo@gmail.com")->send(new FinSalesInvoicePaymentReminderEmail($fileUrl));
            // Mail::to($record->customer->email)->send(new FinSalesInvoiceEmail($fileUrl));
            // Mail::to("akinwunmi.damilola@yahoo.com")->send(new FinSalesInvoiceEmail($fileUrl));

            return JsonResponser::send(false, 'Payment Reminder Sent successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }


    public function viewVersionHistory(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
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
            $record = FinSalesInvoiceHistory::with(['invoice']) //, 'invoice.customer', 'invoice.staff:id,firstname,lastname', 'invoice.invoiceProducts', 'invoice.salesOrder.orderDetails', 'invoice.salesOrder.priceDetails',  'invoice.salesOrder.orderPriceDetails', 'invoice.invoicePayment', 'invoice.profitCenter'
                ->where('invoice_id', $id)
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('invoiceID', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    if ($sortBy === "alphabetically") {
                        return $query->orderBy('invoiceID', 'ASC');
                    } elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    } elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    } elseif ($sortBy === "amount_due_ascending") {
                        return $query->orderBy('amount_due', 'ASC');
                    } elseif ($sortBy === "amount_due_descending") {
                        return $query->orderBy('amount_due', 'DESC');
                    } elseif ($sortBy === "due_date_ascending") {
                        return $query->orderBy('due_date', 'ASC');
                    } elseif ($sortBy === "due_date_descending") {
                        return $query->orderBy('due_date', 'DESC');
                    } elseif ($sortBy === "invoice_amount_ascending") {
                        return $query->orderBy('amount_billable', 'ASC');
                    } elseif ($sortBy === "invoice_amount_descending") {
                        return $query->orderBy('amount_billable', 'DESC');
                    } else {
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    if ($filterBy === "draft") {
                        return $query->where('share_status', 'Draft');
                    } elseif ($filterBy === "sent") {
                        return $query->where('share_status', 'Sent');
                    } elseif ($filterBy === "pending") {
                        return $query->where('share_status', 'Approval Pending');
                    } elseif ($filterBy === "partially_paid") {
                        return $query->where('payment_status', 'Partial Payment');
                    } elseif ($filterBy === "unpaid") {
                        return $query->where('payment_status', 'Unpaid');
                    } elseif ($filterBy === "overdue") {
                        return $query->where('status', 'Overdue');
                    } elseif ($filterBy === "void") {
                        return $query->where('is_voided', 'true');
                    } elseif ($filterBy === "bad_debt") {
                        return $query->where('payment_status', 'Bad Debt');
                    }
                })
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC")
                ->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(false, "Record not found.", [], 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function viewPaymentHistory(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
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
            $record = FinSalesInvoicePayment::with(['invoice']) //, 'invoice.customer', 'invoice.staff:id,firstname,lastname', 'invoice.invoiceProducts', 'invoice.salesOrder.orderDetails', 'invoice.salesOrder.priceDetails',  'invoice.salesOrder.orderPriceDetails', 'invoice.invoicePayment', 'invoice.profitCenter'
                ->where('invoice_id', $id)
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('transactionID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('paymentID', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    if ($sortBy === "alphabetically") {
                        return $query->orderBy('paymentID', 'ASC');
                    } elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    } elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    } elseif ($sortBy === "amount_due_ascending") {
                        return $query->orderBy('amount_due', 'ASC');
                    } elseif ($sortBy === "amount_due_descending") {
                        return $query->orderBy('amount_due', 'DESC');
                    } elseif ($sortBy === "due_date_ascending") {
                        return $query->orderBy('due_date', 'ASC');
                    } elseif ($sortBy === "due_date_descending") {
                        return $query->orderBy('due_date', 'DESC');
                    } elseif ($sortBy === "invoice_amount_ascending") {
                        return $query->orderBy('amount_billable', 'ASC');
                    } elseif ($sortBy === "invoice_amount_descending") {
                        return $query->orderBy('amount_billable', 'DESC');
                    } else {
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    if ($filterBy === "paid") {
                        return $query->where('payment_status', 'Paid');
                    } elseif ($filterBy === "partially_paid") {
                        return $query->where('payment_status', 'Partial Payment');
                    } elseif ($filterBy === "unpaid") {
                        return $query->where('payment_status', 'Unpaid');
                    } elseif ($filterBy === "bad_debt") {
                        return $query->where('payment_status', 'Bad Debt');
                    } elseif ($filterBy === "overdue") {
                        return $query->where('status', 'Overdue');
                    } elseif ($filterBy === "not_overdue") {
                        return $query->where('status', 'Not Overdue');
                    } elseif ($filterBy === "void") {
                        return $query->where('is_voided', 'true');
                    }
                })
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC")
                ->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(false, "Record not found.", [], 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function viewSingleVersionHistory($id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinSalesInvoiceHistory::with(['invoice']) //, 'invoice.customer', 'invoice.staff:id,firstname,lastname', 'invoice.invoiceProducts', 'invoice.salesOrder.orderDetails', 'invoice.salesOrder.priceDetails',  'invoice.salesOrder.orderPriceDetails', 'invoice.invoicePayment', 'invoice.profitCenter'
                ->where('id', $id)
                ->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function viewSinglePaymentHistory($id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.invoices')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinSalesInvoicePayment::with(['invoice.profitCenter:id,name', 'invoice.customer:id,institution_name', 'account:id,name,account_number', 'staff']) //, 'invoice.customer', 'invoice.staff:id,firstname,lastname', 'invoice.invoiceProducts', 'invoice.salesOrder.orderDetails', 'invoice.salesOrder.priceDetails',  'invoice.salesOrder.orderPriceDetails', 'invoice.invoicePayment', 'invoice.profitCenter'
                ->where('id', $id)
                ->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function dashboardTransactionHistoryStats(Request $request, $id)
    {
        try {
            $dateFilter = $request->date_filter;
            $is_recurring = (int)$request->is_recurring;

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

            $allInvoiceTransaction = FinSalesInvoicePayment::where("invoice_id", $id)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceTransactionCreatedByMe = FinSalesInvoicePayment::where("invoice_id", $id)->where('staff_id', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            $invoiceTransactionCreatedByOthers = FinSalesInvoicePayment::where("invoice_id", $id)->where('staff_id', '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count();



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


    public function createPaymentReceived(Request $request)
    {
        $validate = $this->validatePaymentReceived($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, 'Validation Error', $validate->errors(), 422);
        }

        $userInstance = UserMgtHelper::userInstance();
        $companyId = UserMgtHelper::userCompanyInstance();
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

            if (is_null($accountId) || is_null($profitCenterId)) {
                return JsonResponser::send(true, "Please, fill necessary details.", null, 200);
            }

            if ($request->proof_of_payment != null) {
                $fileUrl[] = FileUploadHelper::multipleStringFileUpload($request->proof_of_payment, "Invoice");
            } else {
                $fileUrl[] = null;
            }

            //get initial invoice
            $getInitialInvoice = FinSalesInvoice::where("id", $request->invoice_id)->first();

            if (!$getInitialInvoice) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            if ($getInitialInvoice->share_status == "Draft") {
                return JsonResponser::send(true, "You cannot record payment for a draft invoice.", null, 200);
            }

            //get the last payment that has been made on the invoice
            $lastInvoicePaymentForInvoiceID = FinSalesInvoicePayment::where("invoice_id", $getInitialInvoice->id)->latest()->first();

            if ($lastInvoicePaymentForInvoiceID && $lastInvoicePaymentForInvoiceID->payment_status == "Bad Debt") {
                return JsonResponser::send(true, "You cannot record payment for an invoice with bad debt.", null, 200);
            }

            //fetch amount due from last payment, if none, use the amount billable on the initial invoice
            $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable;


            if ($request->amount_to_record > $amountToBill) {
                return JsonResponser::send(true, "You cannot record amount above the amount due.", null, 200);
            }
            $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $request->amount_to_record;
            // $amountPaid = $getInitialInvoice->amount_paid == 0.00  && $lastInvoicePaymentForInvoiceID->amount_paid == null ? $request->amount_to_record : $lastInvoicePaymentForInvoiceID->amount_paid;
            $currentAmountDue = $amountToBill - $request->amount_to_record;


            $today = Carbon::now();


            /** Create Invoice History */
            $invoiceHistory = FinSalesInvoiceHistory::create([
                'customer_id' => $getInitialInvoice->customer_id,
                'company_id' => $companyId,
                'section_id' => $profitCenterId,
                'invoice_id' => $getInitialInvoice->id,
                'invoiceID' => $getInitialInvoice->sales_InvoiceId,
                'account_id' => $getInitialInvoice->sales_account_id,
                'issued_date' => $getInitialInvoice->issued_date,
                "due_date" => $getInitialInvoice->due_date,
                'description' => $getInitialInvoice->description,
                'email' => $getInitialInvoice->email,
                'naira_equivalent' => $getInitialInvoice->naira_equivalent,
                'amount_billable' => $getInitialInvoice->amount_billable,
                'amount_paid' => $getInitialInvoice->amount_paid + $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'currency_amount' => $getInitialInvoice->amount_billable,
                'transaction_value' => $getInitialInvoice->amount_billable,
                'shipping_charge' => $getInitialInvoice->shipping_charge,
                'share_status' => $getInitialInvoice->share_status, //Draft, Sent, Approval Pending
                'file' => $getInitialInvoice->file,
                'signature' => $getInitialInvoice->signature,
                'billing_address' => $getInitialInvoice->billing_address,
                'shipping_address' => $getInitialInvoice->shipping_address,
                'profit_center_id' => $getInitialInvoice->profit_center_id,
                'staff_id' => $userId,
            ]);

            /**
             * Create Invoice Payment
             * Update Main Invoice
             * Create a receipt
             */
            $invoicePayment = FinSalesInvoicePayment::create([
                'customer_id' => $request->customer_id,
                'invoice_id' => $getInitialInvoice->id,
                'company_id' => $companyId,
                'section_id' => $profitCenterId,
                'bank_id' => $request->account_id,
                'account_id' => $request->account_id,
                'payment_method' => $request->payment_method,
                'payment_date' => $request->payment_date,
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                'amount_paid' => $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                'transactionID' => $request->transactionID,
                'paymentID' => $request->paymentID,
                'proof_of_payment' =>  implode("|", $fileUrl),
                // 'proof_of_payment' => $fileUrl,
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
            $receipt = FinSalesReceipt::create([
                'customer_id' => $request->customer_id,
                // 'store_id' => $request->store_id, //invoice not tied to store
                'invoice_id' => $getInitialInvoice->id,
                'company_id' => $companyId,
                'section_id' => $profitCenterId,
                'receiptID' => $receiptID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'value' => $request->amount_to_record,
                'balance' => $currentAmountDue, //balance is current amount due
                'proof_of_payment' =>  implode("|", $fileUrl),
                // 'proof_of_payment' => $fileUrl,
                // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                // 'file' => $fileUrl,
                'file' =>  implode("|", $fileUrl),
                'signature' => $userInstance->signature ?? 'signature',
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,

                //bank id, payment method, transactionID and paymentID needed for advance payment
                'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : $request->account_id,
                'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : $request->account_id,
                'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                'staff_id' => $userId,
            ]);


            $receipt = FinSalesReceiptHistory::create([
                'customer_id' => $request->customer_id,
                'receipt_id' => $receipt->id,
                // 'store_id' => $request->store_id, //invoice not tied to store
                'invoice_id' => $getInitialInvoice->id,
                'company_id' => $companyId,
                'section_id' => $profitCenterId,
                'receiptID' => $receiptID,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'description' => $request->description,
                'email' => $request->email,
                'value' => $request->amount_to_record,
                'balance' => $currentAmountDue, //balance is current amount due
                'proof_of_payment' =>  implode("|", $fileUrl),
                // 'share_status' => $request->share_status, //Draft, Sent, Approval Pending
                'file' =>  implode("|", $fileUrl),
                'signature' => $userInstance->signature ?? 'signature',
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,

                //bank id, payment method, transactionID and paymentID needed for advance payment
                'bank_id' => $request->request_type === "Advance Payment" ? $request->bank_id : $request->account_id,
                'account_id' => $request->request_type === "Advance Payment" ? $request->account_id : $request->account_id,
                'payment_method' => $request->request_type === "Advance Payment" ? $request->payment_method : null,
                'transactionID' => $request->request_type === "Advance Payment" ? $request->transactionID : null,
                'paymentID' => $request->request_type === "Advance Payment" ? $request->paymentID : null,
                'staff_id' => $userId,
            ]);


            // if ($request->is_published == 1) {
            //     //Profit Center Helper Depending on Persianas Logic
            //     $createPaymentEntries = SalesInvoicePaymentTwoHelper::createSalesInvoiceAccountEntries($request->amount_to_record, $profitCenterId, $getInitialInvoice->id, $accountId);
            //     if ($createPaymentEntries !== null) {
            //         return JsonResponser::send(true, $createPaymentEntries, null, 200);
            //     }
            // }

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
                'action_type' => "Models\FinSalesInvoice",
                'action' => "Create",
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


    //write off invoice
    public function recordBadDebt(Request $request)
    {
        $validate = $this->validateBadDebt($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, 'Validation Error', $validate->errors(), 422);
        }

        $userInstance = UserMgtHelper::userInstance();
        $companyId = UserMgtHelper::userCompanyInstance();
        $userId = $userInstance->id;

        $accountId = $request->account_id;
        if (is_null($accountId)) {
            return JsonResponser::send(true, "Please, fill account information.", null, 200);
        }

        try {
            DB::beginTransaction();

            $getInitialInvoice = FinSalesInvoice::where("id", $request->invoice_id)->first();

            if (!$getInitialInvoice) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }
            $lastInvoicePaymentForInvoiceID = FinSalesInvoicePayment::where("invoice_id", $getInitialInvoice->id)->latest()->first();

            $amountToBill = $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable;
            $amountPaid = $lastInvoicePaymentForInvoiceID->amount_paid ?? $request->amount_to_record;
            $currentAmountDue = $amountToBill - $request->amount_to_record;

            $today = Carbon::now();

            $invoicePayment = FinSalesInvoicePayment::create([
                'company_id' => $getInitialInvoice->company_id,
                'customer_id' => $lastInvoicePaymentForInvoiceID->customer_id ?? $getInitialInvoice->customer_id,
                'invoice_id' => $lastInvoicePaymentForInvoiceID->invoice_id ?? $getInitialInvoice->id,
                'bank_id' => null,
                'account_id' => $request->account_id ?? null, // user to select bad debt expense account
                'amount_billable' => $lastInvoicePaymentForInvoiceID->amount_due ?? $getInitialInvoice->amount_billable,
                'amount_paid' => $getInitialInvoice->amount_paid + $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => "Bad Debt",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
                'reason' => $request->reason,
                'staff_id' => $userId,
            ]);

            $getInitialInvoice->update([
                'amount_paid' => $getInitialInvoice->amount_paid + $request->amount_to_record,
                'amount_due' => $currentAmountDue,
                'payment_status' => $currentAmountDue <= 0.00 ? "Paid" : "Partial Payment",
                'status' => ($getInitialInvoice->due_date < $today && $currentAmountDue > 0) ? "Overdue" : "Not Overdue",
            ]);

            //  $createBadDebtEntries = SalesInvoiceBadDebtTwoHelper::createSalesInvoiceAccountEntries($request->amount_to_record, $getInitialInvoice->profit_center_id ?? null, $getInitialInvoice->id,  $accountId);
            //  if ($createBadDebtEntries !== null) {
            //      return JsonResponser::send(true, $createBadDebtEntries, null, 200);
            //  }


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
                'action' => "Create",
                'action_type' => "Models\FinSalesInvoicePayment",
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








    public function downloadSingleInvoiceInfo($invoice_id)
    {
        $invoice = FinSalesInvoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $salesInvoiceSettings = FinSalesInvoiceSetting::first();

        if ($salesInvoiceSettings->template == 1 || is_null($salesInvoiceSettings)) {
            //Default
            $pdf = PDF::loadView('Finance::invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        } elseif ($salesInvoiceSettings->template == 2) {
            //Classic
            $pdf = PDF::loadView('Finance::invoice.single_invoice2', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        } else {
            //Modern
            $pdf = PDF::loadView('Finance::invoice.single_invoice3', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings]);
            $filename = 'invoice.pdf';
            return $pdf->download($filename);
        }
    }

    public function previewSingleInvoiceInfo($invoice_id)
    {
        $invoice = FinSalesInvoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $salesInvoiceSettings = FinSalesInvoiceSetting::first();

        if ($salesInvoiceSettings->template == 1 || is_null($salesInvoiceSettings)) {
            //Default            
            $pdf = PDF::loadView('Finance::invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        } elseif ($salesInvoiceSettings->template == 2) {
            //Classic
            $pdf = PDF::loadView('Finance::invoice.single_invoice2', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        } else {
            //Modern
            $pdf = PDF::loadView('Finance::invoice.single_invoice3', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

            return $pdf->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        }
    }


    /**
     * Validations and Helpers
     */
    private function validatePaymentReceived(Request $request)
    {
        $rules = [
            'customer_id' => 'required|exists:users,id',
            'invoice_id' => 'required|exists:fin_sales_invoices,id',
            'account_id' => 'required|exists:fin_chart_of_accounts,id',
            'payment_method' => 'required',
            'amount_to_record' => 'required|numeric|min:0',
            'transactionID' => 'required',
            'paymentID' => 'required',
            'proof_of_payment' => 'nullable',
            'payment_date' => 'required',
        ];

        $messages = [
            'customer_id.required' => 'Customer ID is required.',
            'customer_id.exists' => 'The selected customer ID is invalid.',
            'invoice_id.required' => 'Invoice ID is required.',
            'invoice_id.exists' => 'The selected invoice ID is invalid.',
            'account_id.required' => 'Bank ID is required.',
            'account_id.exists' => 'The selected bank ID is invalid.',
            'payment_method.required' => 'Payment method is required.',
            'amount_to_record.required' => 'Amount to record is required.',
            'amount_to_record.numeric' => 'Amount to record must be numeric.',
            'amount_to_record.min' => 'Amount to record must be at least :min.',
            'transactionID.required' => 'Transaction ID is required.',
            'paymentID.required' => 'Payment ID is required.',
            'proof_of_payment.nullable' => 'Proof of payment must be nullable.',
            'payment_date.required' => 'Payment ID is required.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        return $validator;
    }


    /**
     * Validate Bad Debt
     */
    private function validateBadDebt(Request $request)
    {
        $rules = [
            // 'customer_id' => 'required|exists:users,id',
            'account_id' => 'required|exists:fin_chart_of_accounts,id', //only bad debt expense available to be selected // second leg of transaction is customer accont (trade receivable)
            'invoice_id' => 'required|exists:fin_sales_invoices,id',
            'amount_to_record' => 'required|numeric|min:0',
            'reason' => 'required|string',
        ];

        $messages = [
            'customer_id.required' => 'Customer ID is required.',
            'customer_id.exists' => 'The selected customer ID is invalid.',
            'account_id.required' => 'Account ID is required.',
            'account_id.exists' => 'The selected account ID is invalid.',
            'invoice_id.required' => 'Invoice ID is required.',
            'invoice_id.exists' => 'The selected invoice ID is invalid.',
            'amount_to_record.required' => 'Amount to record is required.',
            'amount_to_record.numeric' => 'Amount to record must be numeric.',
            'amount_to_record.min' => 'Amount to record must be at least :min.',
            'reason.required' => 'Reason is required.',
            'reason.string' => 'Reason must be a string.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        return $validator;
    }

    public function generateShareableLink($invoice_id)
    {
        $invoice = FinSalesInvoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("id", $invoice_id)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $shareableLink = Str::random(12);

        // Save the link in the database
        $invoice->link = $shareableLink;
        $invoice->save();

        $fullUrl = URL::route('shareable.show', urlencode($shareableLink));

        // $baseUrl = env('ADMIN_BASE_URL');
        // $fullUrl = $baseUrl . $shareableLink;

        return JsonResponser::send(false, 'Shareable link generated: ' . $fullUrl, $fullUrl, 200);
    }

    public function showShareableLink($link)
    {
        $invoice = FinSalesInvoice::with(['invoiceProducts', 'invoicePayment', 'customer', 'staff', 'profitCenter'])->where("link", $link)->first();

        if (!$invoice) {
            return JsonResponser::send(true, "Record not found.", null, 400);
        }

        $salesInvoiceSettings = FinSalesInvoiceSettings::first();

        $pdf = PDF::loadView('Finance::invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

        return $pdf->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'inline; filename="invoice.pdf"');

        // if ($salesInvoiceSettings->template == 1 || is_null($salesInvoiceSettings)) {
        //     //Default            
        //     $pdf = PDF::loadView('Finance::invoice.single_invoice', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

        //     return $pdf->header('Content-Type', 'application/pdf')
        //         ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        // } elseif ($salesInvoiceSettings->template == 2) {
        //     //Classic
        //     $pdf = PDF::loadView('Finance::invoice.single_invoice2', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

        //     return $pdf->header('Content-Type', 'application/pdf')
        //         ->header('Content-Disposition', 'inline; filename="invoice.pdf"');
        // } else {
        //     //Modern
        //     $pdf = PDF::loadView('Finance::invoice.single_invoice3', ['invoice' => $invoice, 'settings' => $salesInvoiceSettings])->stream();

        //     return $pdf->header('Content-Type', 'application/pdf')
        //         ->header('Content-Disposition', 'inline; filename="invoice.pdf"'); 
    }



    public function getPaidInvoiceByCustomerID($id)
    {
        try {
            $record = FinSalesInvoice::where("payment_status", "Paid")->where("customer_id", $id)->get();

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
        try {
            $record = FinSalesInvoice::where("payment_status", "Unpaid")->where("customer_id", $id)->get();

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
        try {
            $record = FinSalesInvoice::where("payment_status", "Partial Payment")->where("customer_id", $id)->get();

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
        try {
            $record = FinSalesInvoice::where("payment_status", "Bad Debt")->where("customer_id", $id)->get();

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
        try {
            $record = FinSalesInvoice::where("status", "Overdue")->where("customer_id", $id)->get();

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
        try {
            $record = FinSalesInvoice::where("status", "Not Overdue")->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getInvoicesWithDebtByCustomerID($id)
    {
        try {
            $record = FinSalesInvoice::where("amount_due", '>', 0)->where("customer_id", $id)->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}
