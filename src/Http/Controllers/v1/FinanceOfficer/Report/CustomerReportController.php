<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Crm\Models\Institution;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerAgeingAnalysisExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerBalanceSummaryExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerInvoiceExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerListExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerSalesOrderExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\CustomerUnpaidInvoiceExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\SalesByCustomerExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\SalesByLocationExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\SalesByProductExport;
use Damoscky\AccountingFinance\Exports\Report\Customer\SalesByProfitCenterExport;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;

class CustomerReportController extends BaseController
{
    // Customer Balance Summary
    public function balanceSummary(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->whereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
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
                return $query->orderBy('total_amount', 'ASC');
            })->when($sort_by === "invoiceamount_descending", function ($query) {
                return $query->orderBy('total_amount', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->with('customer:id,institution_name')
                ->select('*', DB::raw('SUM(amount_due) as total_outstanding'))
                ->groupBy('fin_sales_invoices.id');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new CustomerBalanceSummaryExport($record), 'customerbalancesummary.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Customer List
    public function customerList(Request $request)
    {
        try {

            $sort_by = $request->sort_by;
            $search_param = $request->search_param;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = Institution::when($search_param, function ($query) use ($search_param) {
                return $query->where('institution_name', 'LIKE', '%' . $search_param . '%')
                    ->whereRelation('userCustomer', 'firstname', 'LIKE', '%' . $search_param . '%')
                    ->orWhereRelation('userCustomer', 'lastname', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('created_at', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('created_at', 'DESC');
            })->with('userCustomer');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new CustomerListExport($record), 'customerlist.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Sales Order
    public function salesOrder(Request $request)
    {
        try {

            $sort_by = $request->sort_by;
            $search_param = $request->search_param;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Ordermanagement\Models\OrderManagement\Order")) {
                $record = Order::when($search_param, function ($query) use ($search_param) {
                    return $query->where('orderNo', 'LIKE', '%' . $search_param)
                        ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
                })->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })->when($sort_by === "date_ascending", function ($query) {
                    return $query->orderBy('created_at', 'ASC');
                })->when($sort_by === "date_descending", function ($query) {
                    return $query->orderBy('created_at', 'DESC');
                })->with('customer');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new CustomerSalesOrderExport($record), 'customersalesorder.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }
            return null;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Customer Invoice Report
    public function invoice(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%')
                    ->orWhereRelation('salesOrder', 'orderNo', 'LIKE', '%' . $search_param);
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
                ->with('customer:id,institution_name', 'salesOrder:id,orderNo');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new CustomerInvoiceExport($record), 'customerinvoice.xlsx');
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

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('due_date', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('due_date', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->select('*', DB::raw('DATEDIFF(CURDATE(), due_date) as ageing_days'))
                ->with('customer:id,institution_name');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new CustomerAgeingAnalysisExport($record), 'customerageinganalysis.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Customer Unpaid Invoice Report
    public function customerUnpaidInvoice(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('due_date', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('due_date', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->select('*', DB::raw('DATEDIFF(CURDATE(), due_date) as ageing_days'))
                ->with('customer:id,institution_name', 'salesOrder:id,orderNo');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new CustomerUnpaidInvoiceExport($record), 'customerunpaidinvoice.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Sales By Customer Report
    public function salesByCustomer(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('due_date', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('due_date', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->select('*', DB::raw('DATEDIFF(CURDATE(), due_date) as ageing_days'))
                ->with([
                    'customer:id,institution_name',
                    'salesOrder:id,orderNo',
                    'salesOrder.orderDetails:id,order_id,productQuantity,pricePerUnit,estimatedPrice,product_id',
                    'salesOrder.orderDetails.product'
                ]);

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new SalesByCustomerExport($record), 'salesbycustomer.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Sales By Location Report
    public function salesByLocation(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('due_date', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('due_date', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->select('*', DB::raw('DATEDIFF(CURDATE(), due_date) as ageing_days'))
                ->with([
                    'customer:id,institution_name',
                    'salesOrder:id,orderNo',
                    'salesOrder.orderDetails:id,order_id,productQuantity,pricePerUnit,estimatedPrice,product_id',
                    'salesOrder.orderDetails.product'
                ]);

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new SalesByLocationExport($record), 'salesbylocation.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Sales By Product Report
    public function salesByProduct(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinSalesInvoice::when($search_param, function ($query) use ($search_param) {
                return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                    ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            })->when($sort_by === "date_ascending", function ($query) {
                return $query->orderBy('due_date', 'ASC');
            })->when($sort_by === "date_descending", function ($query) {
                return $query->orderBy('due_date', 'DESC');
            })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->select('*', DB::raw('DATEDIFF(CURDATE(), due_date) as ageing_days'))
                ->with([
                    'customer:id,institution_name',
                    'salesOrder:id,orderNo',
                    'salesOrder.orderDetails:id,order_id,productQuantity,pricePerUnit,estimatedPrice,product_id',
                    'salesOrder.orderDetails.product'
                ]);

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new SalesByProductExport($record), 'salesbyproduct.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Sales By Product Report
    public function salesByProfitCenter(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;
            $profitCenters = [];

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $salesInvoice = FinSalesInvoice::whereNotNull('fin_section_id')
                ->when($search_param, function ($query) use ($search_param) {
                    return $query->where('sales_InvoiceId', 'LIKE', '%' . $search_param)
                        ->orWhereRelation('customer', 'institution_name', 'LIKE', '%' . $search_param . '%');
                })->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
                })->when($sort_by === "date_ascending", function ($query) {
                    return $query->orderBy('due_date', 'ASC');
                })->when($sort_by === "date_descending", function ($query) {
                    return $query->orderBy('due_date', 'DESC');
                })
                ->when($status, function ($query) use ($status) {
                    return $query->where('status', $status);
                })->with('account.accountEntries', 'profitCenter')->get();

            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);

            $totalRevenueCYDebitAmount = 0;
            $totalRevenueCYCreditAmount = 0;

            $totalCOGSCYDebitAmount = 0;
            $totalCOGSCYCreditAmount = 0;

            $totalOtherIncomeCYDebitAmount = 0;
            $totalOtherIncomeCYCreditAmount = 0;

            $totalOperatingExpensesCYDebitAmount = 0;
            $totalOperatingExpensesCYCreditAmount = 0;

            $totalIncomeTaxExpensesCYDebitAmount = 0;
            $totalIncomeTaxExpensesCYCreditAmount = 0;

            // Iterate over the salesInvoice of
            foreach ($salesInvoice as $invoice) {
                foreach ($invoice->account->accountEntries as $entry) {
                    // Check if the entry has a profit center
                    if ($invoice->profitCenter) {
                        $profitCenterId = $invoice->profitCenter->sectionID;
                        $profitCenterName = $invoice->profitCenter->name;
                    } else {
                        // Handle the case when the profit center is null
                        $profitCenterId = null;
                        $profitCenterName = "--";
                    }
                    // Store profit center information in an array
                    $profitCenters[$profitCenterId] = $profitCenterName;

                    $entryDate = Carbon::parse($entry->date);

                    if ($invoice->account->subCategory->slug == 'sales') {
                        if ($entryDate->between($startDate, $endDate)) {
                            // Current Year Totals
                            $totalRevenueCYDebitAmount += $entry->debit_amount;
                            $totalRevenueCYCreditAmount += $entry->credit_amount;
                        }
                    } elseif ($invoice->account->subCategory->slug == 'cost-of-sales') {
                        if ($entryDate->between($startDate, $endDate)) {
                            // Current Year Totals
                            $totalCOGSCYDebitAmount += $entry->debit_amount;
                            $totalCOGSCYCreditAmount += $entry->credit_amount;
                        }
                    } elseif ($invoice->account->subCategory->slug == 'other-income') {
                        if ($entryDate->between($startDate, $endDate)) {
                            // Current Year Totals
                            $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                            $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                        }
                    } elseif ($invoice->account->accountCategory->slug == 'operating-expenses') {
                        if ($entryDate->between($startDate, $endDate)) {
                            // Current Year Totals
                            $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                            $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                        }
                    } elseif ($invoice->account->subCategory->slug == 'income-tax-expense') {
                        if ($entryDate->between($startDate, $endDate)) {
                            // Current Year Totals
                            $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                            $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                        }
                    }
                }
            }

            /**
             * Revenue
             */
            $overallRevenueAccountType = "asset";
            list($entryTypeCY, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);

            $revenueCYAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);


            /**
             * COGS
             */
            $overallCOGSAccountType = "expense";
            list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);

            $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
            $grossProfitCY = $revenueCYAmount - $cogsCYAmount;

            /**
             * Other Income
             */
            $overallOtherIncomeAccountType = "revenue";
            list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);

            $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);


            /**
             * Operating Expenses
             */
            $overallOperatingExpensesAccountType = "expense";
            list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);

            $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);

            $operatingProfitCY = $grossProfitCY - $operatingExpensesCYAmount;

            $profitOrLossBeforeTaxCY = $operatingProfitCY;

            /**
             * Income Tax Expense
             */
            $overallIncomeTaxExpensesAccountType = "expense";
            list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);

            $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);

            $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;


            $record = [];

            // dd($profitCenters);

            foreach ($profitCenters as $profitCenterId => $profitCenterName) {

                $record[] = [
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "sales",
                        'name' => "Revenue",
                        'total' => $revenueCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "cost-of-sales",
                        'name' => "Cost of Sales",
                        'total' => $cogsCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "gross-profit",
                        'name' => "Gross Profit",
                        'total' => $grossProfitCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "other-income",
                        'name' => "Other Income",
                        'total' => $otherIncomeCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "operating-expenses",
                        'name' => "Operating Expenses",
                        'total' => $operatingExpensesCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "operating-profit",
                        'name' => "Operating Profit",
                        'total' => $operatingProfitCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "profit-loss-before-tax",
                        'name' => "Profit / (loss) before tax",
                        'total' => $profitOrLossBeforeTaxCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "income-tax-expense",
                        'name' => "Income Tax Expense",
                        'total' => $incomeTaxExpensesCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "",
                        'name' => "Profit / (loss) after tax",
                        'total' => $profitOrLossAfterTaxCY
                    ]
                ];
            }


            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                // $record = $record->get();
                return Excel::download(new SalesByProfitCenterExport($record), 'salesbyprofitcenter.xlsx');
            } else {
                // $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    private function determineCreditOrDebitAccountType($accountType, $closingDebit, $closingCredit)
    {
        $typeMapping = [
            "expense" => "debit",
            "asset" => "debit",
            "liability" => "credit",
            "equity" => "credit",
            "income" => "credit", //or revenue
        ];

        if (isset($typeMapping[$accountType])) {
            $entryType = $typeMapping[$accountType];
            if ($entryType === "debit") {
                // If entry type is debit
                if ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                } elseif ($closingCredit > $closingDebit) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                }
            } else {
                // If entry type is credit
                if (
                    $closingCredit > $closingDebit
                ) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                } elseif ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                }
            }
        } else {
            $entryType = "unknown";
            $closingCredit = 0.00;
            $closingDebit = 0.00;
        }

        return [$entryType, $closingDebit, $closingCredit];
    }
}
