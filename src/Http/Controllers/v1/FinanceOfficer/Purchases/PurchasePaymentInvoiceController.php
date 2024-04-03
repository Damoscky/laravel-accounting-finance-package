<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Purchases;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;
use SbscPackage\Procurement\Models\Officer\ProcurementDetailsVendor;
use SbscPackage\Finance\Exports\Purchases\PurchaseVendorReportExport;
use SbscPackage\Finance\Models\Purchase\FinPurchaseInvoicePayment;
use SbscPackage\Finance\Models\Purchase\FinPurchaseInvoicePaymentGroup;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use SbscPackage\Finance\Responser\JsonResponser;

class PurchasePaymentInvoiceController extends BaseController
{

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

        try {
            $paymentInvoiceGroup = FinPurchaseInvoicePaymentGroup::create([
                'date' => $request->date,
                'staff_id' => $userId,
                'company_id' => $userCompanyId
            ]);

            foreach ($request->paymentInvoices as $key => $paymentInvoice) {
                $invoice = FinPurchaseInvoicePayment::create([
                    'purchase_invoice_payment_group_id' => $paymentInvoiceGroup->id,
                    'purchase_invoice_id' => $paymentInvoice['purchase_invoice_id'],
                    'account_id' => $paymentInvoice['account_id'],
                    'bank_id' => $paymentInvoice['bank_id'],
                    'profit_center_id' => $paymentInvoice['profit_center_id'],
                    'transactionID' => $paymentInvoice['transactionID'],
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
                'paymentInvoices.*.account_id' => 'required|exists:fin_chart_of_accounts,id',
                'paymentInvoices.*.profit_center_id' => 'required|exists:fin_profit_centers,id',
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
                'paymentInvoices.*.account_id' => 'required|exists:fin_chart_of_accounts,id',
                'paymentInvoices.*.profit_center_id' => 'required|exists:fin_profit_centers,id',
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
}