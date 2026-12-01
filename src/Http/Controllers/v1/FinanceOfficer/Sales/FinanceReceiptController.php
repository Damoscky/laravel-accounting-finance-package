<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales;

use Damoscky\AccountingFinance\Exports\Finance\ReceiptReportExport;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\SalesInvoicePaymentTwoHelper;
use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Http\Controllers\Controller;
use Damoscky\AccountingFinance\Models\Finance\Invoice;
use Damoscky\AccountingFinance\Models\Finance\InvoicePayment;
use Damoscky\AccountingFinance\Models\Finance\Receipt;
use Damoscky\AccountingFinance\Models\Finance\ReceiptHistory;
use Damoscky\AccountingFinance\Models\Finance\ReceiptInvoice;
use Damoscky\AccountingFinance\Models\Finance\ReceiptList;
use Damoscky\AccountingFinance\Models\Finance\ReceiptListInvoice;
use Damoscky\AccountingFinance\Models\Finance\Settings\FinanceReceiptSettings;
use App\Models\User;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use SbscPackage\Crm\Models\Institution;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Interfaces\FinPaymentAdviceInterface;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceipt;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceiptInvoice;
use Illuminate\Routing\Controller as BaseController;

class FinanceReceiptController extends BaseController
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

            $allReceipt = FinSalesReceipt::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            // $allReceiptList = FinSalesReceiptList::when($dateSearchParams, function ($query) use ($request) {
            //     $startDate = Carbon::parse($request->start_date);
            //     $endDate = Carbon::parse($request->end_date);
            //     return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            // })
            //     ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
            //         return $query->where('created_at', '>=', $carbonDateFilter);
            //     })->count();

            $receiptCreatedByMe = FinSalesReceipt::where('staff_id', $userId)
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            $receiptCreatedByOthers = FinSalesReceipt::where('staff_id', '!=', $userId)
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            // $receiptEditedByMe = ReceiptInvoice::where('staff_id', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            // $receiptEditedByOthers = ReceiptInvoice::where('staff_id', '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count();     

            $receiptIssued = FinSalesReceipt::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->count();

            // $receiptListIssued = FinSalesReceiptList::when($dateSearchParams, function ($query) use ($request) {
            //     $startDate = Carbon::parse($request->start_date);
            //     $endDate = Carbon::parse($request->end_date);
            //     return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            // })
            //     ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
            //         return $query->where('created_at', '>=', $carbonDateFilter);
            //     })->count();


            $receiptInvoiceValue = FinSalesReceipt::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('value');

            $invoicewithoutReceipt = 0;
            
            // FinSalesInvoice::whereDoesntHave('receipts')
            //     ->when($dateSearchParams, function ($query) use ($request) {
            //         $startDate = Carbon::parse($request->start_date);
            //         $endDate = Carbon::parse($request->end_date);
            //         return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            //     })
            //     ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
            //         return $query->where('created_at', '>=', $carbonDateFilter);
            //     })->sum('total_amount');



            $data = [
                'allReceipt' => $allReceipt,
                'receiptCreatedByMe' => $receiptCreatedByMe,
                'receiptCreatedByOthers' => $receiptCreatedByOthers,
                'receiptIssued' => $receiptIssued,
                'receiptInvoiceValue' => $receiptInvoiceValue,
                'invoicewithoutReceipt' => $invoicewithoutReceipt,
                // 'allReceiptList' => $allReceiptList,
                // 'receiptListIssued' => $receiptListIssued,
            ];

            return JsonResponser::send(false, 'Record found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //All Receipts Paginated
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.receipts')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }
        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $sortBy = $request->sort_by;
        $filterBy = $request->filter_by;

        $amountDueAscending = $request->amount_due_ascending;
        $amountDueDescending = $request->amount_due_descending;
        $dateDueAscending = $request->date_due_ascending;
        $dateDueDescending = $request->date_due_descending;
        $dateFilter = $request->date_filter;
        $created_by_me = $request->created_by_me;
        $created_by_others = $request->created_by_others;
        $is_recurring = (int)$request->is_recurring;
        $unallocated = $request->unallocated;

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

        $dateSearchParams = (!is_null($request->start_date) && !is_null($request->end_date)) ? true : false;

        try {
            $record = FinSalesReceipt::with('customer', 'salesReceiptInvoice', 'staff:id,firstname,lastname')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where("receipt_Id", 'LIKE', '%' . $searchParam . '%')
                        ->orWhereHas("customer", function ($query) use ($searchParam) {
                            return $query->where("institution_name", 'LIKE', '%' . $searchParam . '%');
                        });
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    return $query->whereHas("customer", function ($query) use ($sortBy) {
                        if ($sortBy === "alphabetically") {
                            return $query->orderBy('institution_name', 'ASC');
                        } elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        } elseif ($sortBy === "new_to_old") {
                            return $query->orderBy('id', 'DESC');
                        }
                    });
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    return $query->whereHas("customer", function ($query) use ($filterBy) {
                        if ($filterBy === "active") {
                            return $query->where('is_active', true);
                        } elseif ($filterBy === "inactive") {
                            return $query->where('is_active', false);
                        }
                    });
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($created_by_me, function ($query) use ($userId) {
                    return $query->where('staff_id', $userId);
                })
                ->when($created_by_others, function ($query) use ($userId) {
                    return $query->where('staff_id', '!=', $userId);
                })
                ->when($unallocated, function ($query) use ($userId) {
                    return $query->where('staff_id', '!=', $userId);
                })
                ->orderBy("id", "DESC")
                ->paginate(10);

            if (is_null($record)) {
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
            $record = FinSalesReceipt::with('salesReceiptInvoice')->get();

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allReceiptsByMe(Request $request)
    {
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

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record = FinSalesReceipt::with('salesReceiptInvoice')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where("receipt_Id", 'LIKE', '%' . $searchParam . '%')
                        ->orWhereHas("customer", function ($query) use ($searchParam) {
                            return $query->where("institution_name", 'LIKE', '%' . $searchParam . '%');
                        });
                })->when($sortBy, function ($query) use ($sortBy) {
                    return $query->whereHas("customer", function ($query) use ($sortBy) {
                        if ($sortBy === "alphabetically") {
                            return $query->orderBy('institution_name', 'ASC');
                        } elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        } elseif ($sortBy === "new_to_old") {
                            return $query->orderBy('id', 'DESC');
                        } elseif ($sortBy === "active") {
                            return $query->where('is_active', true);
                        } elseif ($sortBy === "inactive") {
                            return $query->where('is_active', false);
                        }
                    });
                })->where('staff_id', $userId)->paginate(10);

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allReceiptsByOthers(Request $request)
    {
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

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record = FinSalesReceipt::with('salesReceiptInvoice')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where("receipt_Id", 'LIKE', '%' . $searchParam . '%')
                        ->orWhereHas("customer", function ($query) use ($searchParam) {
                            return $query->where("institution_name", 'LIKE', '%' . $searchParam . '%');
                        });
                })->when($sortBy, function ($query) use ($sortBy) {
                    return $query->whereHas("customer", function ($query) use ($sortBy) {
                        if ($sortBy === "alphabetically") {
                            return $query->orderBy('institution_name', 'ASC');
                        } elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        } elseif ($sortBy === "new_to_old") {
                            return $query->orderBy('id', 'DESC');
                        } elseif ($sortBy === "active") {
                            return $query->where('is_active', true);
                        } elseif ($sortBy === "inactive") {
                            return $query->where('is_active', false);
                        }
                    });
                })->where('staff_id', '!=', $userId)->paginate(10);

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    /**
     * Create Receipt
     */
    public function createReceipt(Request $request)
    {
        if (!auth()->user()->hasPermission('create.financeofficer.sales.receipts')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }
        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $companyId = UserMgtHelper::userCompanyInstance();

            if (class_exists(Institution::class)) {
                $customerID =  Institution::find($request->customer_id);
                if (!$customerID) {
                    return JsonResponser::send(true, "Institution Record(s) not found.", null, 200);
                }
            }
            $receiptInvoices = $request->receipt_invoices;

            $receiptId = UniqueIDHelper::generateConfiguredReceiptId();       //$this->generateReceiptID();

            if ($request->proof_of_payment != null) {
                $fileUrl = FileUploadHelper::multipleStringFileUpload($request->proof_of_payment, "Invoice");
            } else {
                $fileUrl = null;
            }

            if ($request->signature != null) {
                $signatureUrl = FileUploadHelper::singleStringFileUpload($request->signature, "Signatures");
            } else {
                $signatureUrl = null;
            }

            if (isset($request->emails)) {
                foreach ($request->emails as $email) {
                    $emailString = implode('|', $request->emails);
                }
            } else {
                $emailString = "";
            }

            $receipt = FinSalesReceipt::create([
                'customer_id' => $request->customer_id,
                'staff_id' => $userId,
                'company_id' => $companyId,
                'fin_section_id' => $request->profit_center_id,
                'fin_chart_of_account_id' => $request->account_id,
                'receipt_Id' => $receiptId,
                'issued_date' => $request->issued_date,
                "due_date" => $request->due_date,
                'comment' => $request->comment,
                'email' => $emailString,

                'transaction_currency' => $request->transaction_currency,
                'base_currency' => $request->base_currency,
                'proof_of_payment' => $fileUrl,
                'share_status' => $request->status, //Draft, Sent, Approval Pending
                'file' => $fileUrl,
                'signature' => $signatureUrl,
                'receipt_invoice_type' => $request->receipt_invoice_type,
                'payment_method' => $request->payment_method,
                'naira_equivalent' => $request->naira_equivalent,
                'currency_amount' => $request->naira_equivalent * $request->total_amount,
                'total_invoice_selected' => $request->total_invoice_selected,

                //bank id, payment method, transactionID and paymentID needed for advance payment
                'bank_id' => $request->receipt_invoice_type === "Advance Payment" ? $request->bank_id : null,
                'account_id' => $request->receipt_invoice_type === "Advance Payment" ? $request->account_id : null,
                'payment_method' => $request->receipt_invoice_type === "Advance Payment" ? $request->payment_method : null,
                'transactionId' => $request->receipt_invoice_type === "Advance Payment" ? $request->transactionID : null,
                'paymentId' => $request->receipt_invoice_type === "Advance Payment" ? $request->paymentID : null,
            ]);

            if ($request->receipt_invoice_type !== FinPaymentAdviceInterface::ADVANCE_PAYMENT) {
                foreach ($receiptInvoices as $key => $invoice) {
                    //update Invoice Payment
                    $InvoicePayment = FinSalesInvoice::where('customer_id', $request->customer_id)->where('id', $invoice['id'])->first();
                    if (!is_null($InvoicePayment)) {
                        $InvoicePayment->update([
                            'total_amount_paid' => $InvoicePayment->total_amount_paid + $invoice['amount_to_be_paid']
                        ]);
                    }
                    $salesReceiptInvoice = FinSalesReceiptInvoice::create([
                        'sales_receipt_id' => $receipt->id,
                        'company_id' => $companyId,
                        'sales_invoice_id' => $invoice['id'],

                        'invoice_amount' => $invoice['invoice_amount'],
                        'amount_due' => $invoice['amount_due'],
                        'amount_to_be_paid' => $invoice['amount_to_be_paid'],
                    ]);
                }
            }

            $currentUserInstance = UserMgtHelper::userInstance();

            $dataToLog = [
                'causer_id' => $currentUserInstance->id,
                'action_id' => $receipt->id,
                'action_type' => "Models\Finance\FinSalesReceipt",
                "action" => "Create",
                'log_name' => "FinSalesReceipt created Successfully",
                'description' => "Financial Sales Receipt created successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Financial Sales Receipt created successfully', $receipt, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function show($id)
    {
        try {

            $record = FinSalesReceipt::with(['customer', 'staff', 'salesReceiptInvoice'])->where('id', $id)->first();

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

            if ($settings->template == 1 || is_null($settings)) {
                //Default
                $pdf = PDF::loadView('receipt.receipt', ['invoice' => $record, 'settings' => $settings])->stream();

                return $pdf->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="receipt.pdf"');
            } elseif ($settings->template == 2) {
                //Classic
                $pdf = PDF::loadView('receipt.receipt2', ['invoice' => $record, 'settings' => $settings])->stream();

                return $pdf->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="receipt.pdf"');
            } else {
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

        if ($settings->template == 1 || is_null($settings)) {
            //Default
            $pdf = PDF::loadView('receipt.receipt', ['receipt' => $record, 'settings' => $settings]);
            $filename = 'receipt.pdf';
            return $pdf->download($filename);
        } elseif ($settings->template == 2) {
            //Classic
            $pdf = PDF::loadView('receipt.receipt2', ['receipt' => $record, 'settings' => $settings]);
            $filename = 'receipt.pdf';
            return $pdf->download($filename);
        } else {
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
            } else {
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


            if ($request->is_published == 1) {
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
        } else {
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
        } else {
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
