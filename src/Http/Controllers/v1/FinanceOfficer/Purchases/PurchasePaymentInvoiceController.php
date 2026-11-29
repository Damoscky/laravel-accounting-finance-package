<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Illuminate\Support\Facades\Validator;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;
use SbscPackage\Procurement\Models\Officer\ProcurementDetailsVendor;
use Damoscky\AccountingFinance\Exports\Purchases\PurchaseVendorReportExport;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Purchase\FinPurchaseInvoicePayment;
use Damoscky\AccountingFinance\Models\Purchase\FinPurchaseInvoicePaymentGroup;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use SbscPackage\Procurement\Models\ProcurementVendor\VendorPayment;

class PurchasePaymentInvoiceController extends BaseController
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
            $records = FinPurchaseInvoicePaymentGroup::with('purchaseInvoicePayment')->when($searchParam, function ($query) use ($searchParam) {
                return $query->whereHas('vendor', function($query) use ($searchParam) {
                    return $query->where('business_name', 'LIKE', '%' . $searchParam . '%');
                });
            })
            ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                return $query->where('created_at', '>=', $carbonDateFilter);
            })
            ->when($alphabetically, function ($query) {
                return $query->whereHas('vendor', function($query) {
                    return $query->orderBy('business_name', 'ASC');
                });
            })
            ->when($dateOldToNew, function ($query) {
                return $query->orderBy('id', 'asc');
            })
            ->when($dateNewToOld, function ($query) {
                return $query->orderBy('id', 'desc');
            });

            if($export){
                $records = $records->get();
            }else{
                $records = $records->paginate(10);
                return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);

            }
        } catch (\Throwable $th) {
            //throw $th;
        }

    }

    public function store(Request $request)
    {
        $validate = $this->validateRequest($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $userCompanyId = UserMgtHelper::userCompanyInstance();

        DB::beginTransaction();

        $cashbankAccount =  FinChartOfAccount::whereHas('subCategory', function ($query) {
            $query->where('slug', "cash-and-bank");
        })->first();

        try {
            $paymentInvoiceGroup = FinPurchaseInvoicePaymentGroup::create([
                'date' => $request->date,
                'vendor_id' => $request->vendor_id,
                'staff_id' => $userId,
                'company_id' => $userCompanyId
            ]);

            foreach ($request->paymentInvoices as $key => $paymentInvoice) {
                $paymentId = $this->generateSecondId();

                $invoice = FinPurchaseInvoicePayment::create([
                    'purchase_invoice_payment_group_id' => $paymentInvoiceGroup->id,
                    'purchase_invoice_id' => $paymentInvoice['purchase_invoice_id'],
                    'account_id' => isset($cashbankAccount) ? $cashbankAccount->id : '',
                    'bank_id' => $paymentInvoice['bank_id'],
                    'profit_center_id' => $paymentInvoice['profit_center_id'],
                    'transactionID' => $paymentInvoice['transaction_id'],
                    'paymentID' => $paymentId,
                    'invoice_amount' => $paymentInvoice['invoice_amount'],
                    'amount_paid' => $paymentInvoice['amount_paid'],
                    'amount_due' => $paymentInvoice['amount_due'],
                    'amount_to_pay' => $paymentInvoice['amount_to_pay'],
                ]);
            }

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $paymentInvoiceGroup->id,
                'action_type' => "Models\FinPurchaseInvoicePaymentGroup",
                'action' => 'Create',
                'log_name' => "Purchase Invoice Payment created successfully",
                'description' => "Purchase Invoice Payment created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();

            return JsonResponser::send(false, 'Purchase Invoice Payment created successfully!', $paymentInvoiceGroup, 200);

        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
        
    }

    private function validateRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'date' => 'required',
                'paymentInvoices' => 'required|array',
                'paymentInvoices.*.profit_center_id' => 'required|exists:fin_sections,id',
                'paymentInvoices.*.bank_id' => 'required|exists:fin_banks,id',
                'paymentInvoices.*.purchase_invoice_id' => 'required|exists:procurement_vendor_payments,id',
                'paymentInvoices.*.transaction_id' => 'required',
                'paymentInvoices.*.invoice_amount' => 'required|numeric',
                'paymentInvoices.*.amount_paid' => 'required|numeric',
                'paymentInvoices.*.amount_due' => 'required|numeric',
                'paymentInvoices.*.amount_to_pay' => 'required|numeric',
            ];
        } else {
            $rules = [
                'date' => 'required',
                'paymentInvoices' => 'required|array',
                'paymentInvoices.*.profit_center_id' => 'required|exists:fin_sections,id',
                'paymentInvoices.*.bank_id' => 'required|exists:fin_banks,id',
                'paymentInvoices.*.purchase_invoice_id' => 'required|exists:procurement_vendor_payments,id',
                'paymentInvoices.*.transaction_id' => 'required',
                'paymentInvoices.*.invoice_amount' => 'required|numeric',
                'paymentInvoices.*.amount_paid' => 'required|numeric',
                'paymentInvoices.*.amount_due' => 'required|numeric',
                'paymentInvoices.*.amount_to_pay' => 'required|numeric',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    public function allPaymentInvoiceNotPaginated()
    {
        try {
            if (class_exists(VendorPayment::class)) {
                $record = VendorPayment::with('detailsVendor')->where('request_type', 1)->get();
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

    private function generateSecondId()
    {
        $latestRecord = FinPurchaseInvoicePayment::latest()->first(); 
        $latestId = $latestRecord ? $latestRecord->id : 0;
        $newId = 'PAY-' . str_pad($latestId + 1, 7, '0', STR_PAD_LEFT);
        return $newId;
    }
}