<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report;

use App\Models\User;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Ecommerce\Models\EcommerceOrderDetails;
use Damoscky\AccountingFinance\Exports\Report\Purchase\AgeingAnalysisExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\ByProductExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\ProductByCategoryExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\SupplierBalanceSummaryExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\SupplierInformationExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\UnpaidBillsExport;
use Damoscky\AccountingFinance\Exports\Report\Purchase\VendorLedgerExport;
use Damoscky\AccountingFinance\Models\Purchase\FinPaymentAdviceInvoice;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;

class PurchaseReportController extends BaseController
{
    // Purchase Balance Summary
    public function balanceSummary(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinPaymentAdviceInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->whereRelation('paymentAdvice.vendor', 'business_name', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice.vendor', 'vendorID', 'LIKE', '%' . $search_param);
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('created_at', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('created_at', 'DESC');
            })->when($sort_by === "amountdue_ascending", function ($query) {
                return $query->orderBy('amount_due', 'ASC');
            })->when($sort_by === "amountdue_descending", function ($query) {
                return $query->orderBy('amount_due', 'DESC');
            })->when($sort_by === "invoiceamount_ascending", function ($query) {
                return $query->orderBy('invoice_amount', 'ASC');
            })->when($sort_by === "invoiceamount_descending", function ($query) {
                return $query->orderBy('invoice_amount', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->whereRelation('paymentAdvice', 'share_status', $status);
                })
                ->with('paymentAdvice.vendor');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new SupplierBalanceSummaryExport($record), 'supplierbalancesummary.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Supplier Unpaid Bills
    public function unpaidBills(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinPaymentAdviceInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->whereRelation('paymentAdvice.vendor', 'business_name', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice.vendor', 'vendorID', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice', 'remittance_adviceId', 'LIKE', '%' . $search_param);
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('created_at', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('created_at', 'DESC');
            })->when($sort_by === "amountdue_ascending", function ($query) {
                return $query->orderBy('amount_due', 'ASC');
            })->when($sort_by === "amountdue_descending", function ($query) {
                return $query->orderBy('amount_due', 'DESC');
            })->when($sort_by === "invoiceamount_ascending", function ($query) {
                return $query->orderBy('invoice_amount', 'ASC');
            })->when($sort_by === "invoiceamount_descending", function ($query) {
                return $query->orderBy('invoice_amount', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->whereRelation('paymentAdvice', 'share_status', $status);
                })
                ->with('paymentAdvice.vendor');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new UnpaidBillsExport($record), 'unpaidbills.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Ageing Analysis Report
    public function ageingAnalysis(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinPaymentAdviceInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->whereRelation('paymentAdvice.vendor', 'business_name', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice.vendor', 'vendorID', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice', 'remittance_adviceId', 'LIKE', '%' . $search_param);
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('created_at', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('created_at', 'DESC');
            })->when($sort_by === "amountdue_ascending", function ($query) {
                return $query->orderBy('amount_due', 'ASC');
            })->when($sort_by === "amountdue_descending", function ($query) {
                return $query->orderBy('amount_due', 'DESC');
            })->when($sort_by === "invoiceamount_ascending", function ($query) {
                return $query->orderBy('invoice_amount', 'ASC');
            })->when($sort_by === "invoiceamount_descending", function ($query) {
                return $query->orderBy('invoice_amount', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->whereRelation('paymentAdvice', 'share_status', $status);
                })
                ->with('paymentAdvice.vendor');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new AgeingAnalysisExport($record), 'accountpayableageinganalysis.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Purchase By Product Category Report
    public function byCategory(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;
            $category = $request->category;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Ecommerce\Models\EcommerceOrderDetails")) {
                $record = EcommerceOrderDetails::where('category', $category)
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->whereRelation('ecommerceproduct', 'product_name', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('ecommerceproduct', 'product_code', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('ecommerceproduct.category', 'name', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    })->when($sort_by === "unit_ascending", function ($query) {
                        return $query->orderBy('unit_price', 'ASC');
                    })->when($sort_by === "unit_descending", function ($query) {
                        return $query->orderBy('unit_price', 'DESC');
                    })
                    ->when($status, function ($query) use ($status) {
                        return $query->whereRelation('ecommerceorder', 'status', $status);
                    })
                    ->with('ecommerceorder', 'ecommerceproduct',);

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new ProductByCategoryExport($record), 'purchasebycategory.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }

            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Purchase By Product Report
    public function byProduct(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;
            $product = $request->product;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Ecommerce\Models\EcommerceOrderDetails")) {
                $record = EcommerceOrderDetails::where('product_name', $product)
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->whereRelation('ecommerceproduct', 'product_name', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('ecommerceproduct', 'product_code', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    })->when($sort_by === "unit_ascending", function ($query) {
                        return $query->orderBy('unit_price', 'ASC');
                    })->when($sort_by === "unit_descending", function ($query) {
                        return $query->orderBy('unit_price', 'DESC');
                    })->when($status, function ($query) use ($status) {
                        return $query->whereRelation('ecommerceorder', 'status', $status);
                    })
                    ->with('ecommerceorder', 'ecommerceproduct');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new ByProductExport($record), 'purchasebyproduct.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }

            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Supplier / Vendor Information Report
    public function supplierInformation(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\Vendor")) {
                $record = Vendor::when($search_param, function ($query) use ($search_param) {
                    return $query->where('business_name', 'LIKE', '%' . $search_param)
                        ->orWhere('vendorID', 'LIKE', '%' . $search_param);
                })->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })->when($sort_by === "date_ascending", function ($query) {
                    return $query->orderBy('created_at', 'ASC');
                })->when($sort_by === "date_descending", function ($query) {
                    return $query->orderBy('created_at', 'DESC');
                })
                    ->when($status, function ($query) use ($status) {
                        return $query->where('status', $status);
                    })
                    ->with('company', 'contact', 'user');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new SupplierInformationExport($record), 'supplierinformation.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }

            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Vendor Ledger Report
    public function supplierLedger(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinPaymentAdviceInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->whereRelation('paymentAdvice.vendor', 'business_name', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice.vendor', 'vendorID', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('paymentAdvice', 'remittance_adviceId', 'LIKE', '%' . $search_param);
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('created_at', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('created_at', 'DESC');
            })->when($sort_by === "amountdue_ascending", function ($query) {
                return $query->orderBy('amount_due', 'ASC');
            })->when($sort_by === "amountdue_descending", function ($query) {
                return $query->orderBy('amount_due', 'DESC');
            })->when($sort_by === "invoiceamount_ascending", function ($query) {
                return $query->orderBy('invoice_amount', 'ASC');
            })->when($sort_by === "invoiceamount_descending", function ($query) {
                return $query->orderBy('invoice_amount', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->whereRelation('paymentAdvice', 'share_status', $status);
                })
                ->with('paymentAdvice.vendor');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new VendorLedgerExport($record), 'vendorledger.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}
