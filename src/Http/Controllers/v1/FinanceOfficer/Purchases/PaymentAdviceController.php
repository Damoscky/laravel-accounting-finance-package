<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;
use SbscPackage\Procurement\Models\Officer\ProcurementDetailsVendor;
use Damoscky\AccountingFinance\Exports\Purchases\FinRemittanceAdviceReportExport;
use Damoscky\AccountingFinance\Models\Purchase\FinPaymentAdvice;
use Damoscky\AccountingFinance\Models\Purchase\FinRemittanceAdvice;
use SbscPackage\Procurement\Interfaces\RequestStatusInterface;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Interfaces\FinPaymentAdviceInterface;
use Damoscky\AccountingFinance\Jobs\SendPaymentAdviceInvoiceEmailJob;
use Damoscky\AccountingFinance\Models\Purchase\FinPaymentAdviceInvoice;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use SbscPackage\Procurement\Models\ProcurementVendor\VendorPayment;

class PaymentAdviceController extends BaseController
{

    //All Remittances Paginated
    public function allRemittancesPaginated()
    {
        try {
            $record = FinPaymentAdvice::paginate(10);

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
 
     //All Remittances Not Paginated
    public function allRemittancesNotPaginated()
    {
        try {
            $record = FinPaymentAdvice::get();

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function allRemittances(Request $request)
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
            $remittance = FinPaymentAdvice::with(['vendor', 'staff', 'paymentAdviceInvoice'])
                ->whereHas('vendor', function($query) use ($searchParam) {
                    return $query->where('business_name', 'LIKE', '%' . $searchParam . '%');
                })->orWhere('remittance_adviceId', $searchParam)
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

            if ($remittance->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            if ($export) {
                return Excel::download(new FinRemittanceAdviceReportExport($remittance), 'financeremittancereportdata.xlsx');
            }

            return JsonResponser::send(false, $remittance->count() . ' Remittance Advice(s) Available', $remittance);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

     /**
     * Create RemittanceAdvice
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $userCompanyId = UserMgtHelper::userCompanyInstance();

            $remittanceID = $this->generateRemittanceAdvanceID();

            $invoiceIds = [];
            
            $purchaseInvoices = $request->purchase_invoices;
            foreach ($purchaseInvoices as $invoice) {
                $invoiceIds[] = $invoice['id'];
            }

            if(class_exists(VendorPayment::class)){
                $invoices = VendorPayment::whereIn("id", $invoiceIds)->get();
            }
            
            if($invoices->isEmpty()){
                return JsonResponser::send(true, "Invoice Record not found.", null, 400);
            }

            if (isset($request->file)) {
                $proofOfPayment = $request->file;
                $proofOfPaymentKey = 'Finance';
                $proofOfPaymentKeyUrl = FileUploadHelper::singleStringFileUpload($proofOfPayment, $proofOfPaymentKey);
            } else {
                $proofOfPaymentKeyUrl = null;
            }

            if (isset($request->other_documents)) {
                $otherDocument = $request->other_documents;
                $otherDocumentKey = 'Finance';
                $otherDocumentKeyUrl = FileUploadHelper::singleStringFileUpload($otherDocument, $otherDocumentKey);
            } else {
                $otherDocumentKeyUrl = null;
            }

            if (isset($request->signature)) {
                $signature = $request->signature;
                $signatureKey = 'Finance';
                $signatureKeyUrl = FileUploadHelper::singleStringFileUpload($signature, $signatureKey);
            } else {
                $signatureKeyUrl = null;
            }
            
            if(isset($request->emails)){
                foreach ($request->emails as $email) {
                    $emailString = implode('|', $request->emails);
                }
            }else{
                $emailString = "";
            }

            $paymentAdvice = FinPaymentAdvice::create([
                'vendor_id' => $request->vendor_id,
                'remittance_adviceId' => $remittanceID,
                'company_id' => $userCompanyId,
                'emails' => $emailString,
                'purchase_invoice_type' => $request->purchase_invoice_type,
                'value' => $request->value,
                'issued_date' => $request->issued_date,
                'total_invoice_selected' => $request->total_invoice_selected,
                'file' => $proofOfPaymentKeyUrl,
                'other_documents' => $otherDocumentKeyUrl,
                'comment' => $request->comment,
                'signature' => $signatureKeyUrl,
                'status' => $request->status,
                'staff_id' => $userId,
            ]);

            if($request->purchase_invoice_type !== FinPaymentAdviceInterface::ADVANCE_PAYMENT){
                foreach ($purchaseInvoices as $key => $invoice) {
                    //update Payment
                    $vendorPayment = VendorPayment::where('vendor_id', $request->vendor_id)->where('request_id', $request->request_id)->first();
                    if(!is_null($vendorPayment)){
                        $vendorPayment->update([
                            'total_amount_paid' => $vendorPayment->total_amount_paid + $invoice['amount_to_be_paid']
                        ]);
                    }
                    $paymentAdviceInvoice = FinPaymentAdviceInvoice::create([
                        'payment_advice_id' => $paymentAdvice->id,
                        'company_id' => $userCompanyId,
                        'invoice_amount' => $invoice['invoice_amount'],
                        'amount_due' => $invoice['amount_due'],
                        'amount_to_be_paid' => $invoice['amount_to_be_paid'],
                        'purchase_invoice_id' => $invoice['id'],
                    ]);
                }
            }

            $emails = $request->emails;

            $data = [
                'invoices' => $invoices,
            ];

            if($request->send){
                SendPaymentAdviceInvoiceEmailJob::dispatch($data, $proofOfPaymentKeyUrl, $emails);
            }

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $paymentAdvice->id,
                'action_type' => "Models\Finance\FinPaymentAdvice",
                'action' => 'Create',
                'log_name' => "Payment Advice Advice created Successfully",
                'description' => "Payment Advice created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Payment Advice created successfully', $paymentAdvice, 201);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function show($id)
    {
        try {
            
            $record = RemittanceAdvice::with(['vendor', 'staff', 'purchaseinvoice', 'remittanceHistory'])->where('id', $id)->first();

            if (!$record) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    private function generateRemittanceAdvanceID()
	{
	    $latestRecord = FinPaymentAdvice::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->remittanceID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'RA-' . str_pad($latestId, 7, '0', STR_PAD_LEFT);
            $existingRecord = FinPaymentAdvice::where('remittance_adviceId', $newId)->first();
        } while ($existingRecord);

        return $newId;
        
    }


}