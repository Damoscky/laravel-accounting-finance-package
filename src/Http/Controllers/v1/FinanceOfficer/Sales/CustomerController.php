<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Crm\Models\Institution;
use Damoscky\AccountingFinance\Exports\Sales\CustomerReportExport;
use Damoscky\AccountingFinance\Models\Sales\FinReceipt;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceipt;
use App\Models\User;


class CustomerController extends BaseController
{
    //all customers
    public function allCustomers(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.customers')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $sortBy = $request->sort_by;
        $filterBy = $request->filter_by;

        $carbonDateFilter = match ($dateFilter) {
            "1day" => Carbon::now()->subDays(1),
            "7days" => Carbon::now()->subDays(7),
            "30days" => Carbon::now()->subDays(30),
            "3months" => Carbon::now()->subMonths(3),
            "12months" => Carbon::now()->subMonths(12),
            default => false,
        };

        $startDate = isset($request->start_date) ? Carbon::parse($request->start_date) : User::orderBy('created_at')->value('created_at');
        $endDate = Carbon::parse($request->end_date);

        $dateSearchParams = !is_null($request->start_date) && !is_null($request->end_date);

        try {
            $records = User::whereHas('institutionCustomer', function ($query) {
                $query->where('is_customer', true);
            })
                ->when($searchParam, function ($query) use ($searchParam) {
                    $query->where(function ($query) use ($searchParam) {
                        $query->where("firstname", 'LIKE', '%' . $searchParam . '%')
                            ->orWhere("lastname", 'LIKE', '%' . $searchParam . '%')
                            ->orWhereHas("institutionCustomer", function ($query) use ($searchParam) {
                                $query->where("institution_name", 'LIKE', '%' . $searchParam . '%');
                            });
                    });
                })
                ->when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                    $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($sortBy, function ($query) use ($sortBy) {
                    if ($sortBy === "alphabetically") {
                        $query->orderBy('institutionCustomer.institution_name', 'ASC');
                    } elseif ($sortBy === "old_to_new") {
                        $query->orderBy('id', 'ASC');
                    } elseif ($sortBy === "new_to_old") {
                        $query->orderBy('id', 'DESC');
                    }
                })
                ->when($filterBy, function ($query) use ($filterBy) {
                    if ($filterBy === "Active") {
                        $query->where('status', 'Active');
                    } elseif ($filterBy === "Inactive") {
                        $query->where('status', 'Inactive');
                    }
                });

            if ($export) {
                $records = $records->get();
                return Excel::download(new CustomerReportExport($records), 'customersreportdata.xlsx');
            } else {
                $records = $records->paginate(10);
            }

            return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }


    public function singleCustomer($id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.customers')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = User::whereHas('institutionCustomer', function ($query) {
                return $query->where('is_customer', true);
            })->with([
                'institutionCustomer.orders' => function ($query) {
                    $query->latest()->limit(5);
                },
                'institutionCustomer.salesReceipt' => function ($query) {
                    $query->latest()->limit(5);
                },
                'institutionCustomer.salesInvoice' => function ($query) {
                    $query->latest()->limit(5);
                },
                'institutionCustomer',
                'institutionCustomer.salesInvoice.staff:id,firstname,lastname',
                'institutionCustomer.salesReceipt.staff:id,firstname,lastname',
                'institutionCustomer.salesReceipt.salesReceiptInvoice.salesInvoice:id,sales_InvoiceId'
            ])->find($id);

            // $record =  User::with([
            //     'institutionCustomer', 
            //     'institutionCustomer.orders', 
            //     'institutionCustomer.salesInvoice.staff:id,firstname,lastname', 
            //     'institutionCustomer.salesReceipt.staff:id,firstname,lastname',
            //     'institutionCustomer.salesReceipt.salesReceiptInvoice.salesInvoice:id,sales_InvoiceId'])
            // ->whereHas('institutionCustomer', function($query){
            //     return $query->where('is_customer', true);
            // })->find($id);

            if (is_null($record)) {
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }

            $invoiceTotalValue = FinSalesInvoice::where("customer_id", $id)
                ->sum('total_amount');

            $invoiceAmountPaid = FinSalesInvoice::where("customer_id", $id)
                ->sum('amount_paid');

            $invoiceOutstandingAmount = FinSalesInvoice::where("customer_id", $id)
                ->sum('amount_due');


            $receiptTotalValue = FinSalesReceipt::where("customer_id", $id)
                ->sum('value');

            $receiptIssued = FinSalesReceipt::where("customer_id", $id)
                ->count();



            if (class_exists(Order::class)) {
                $salesOrderTotalValue = Order::where("customer_id", $id)
                    ->sum("totalPrice");
            } else {
                $salesOrderTotalValue = "N/A";
            }

            if (class_exists(Order::class)) {
                $salesOrderIssued = Order::where("customer_id", $id)
                    ->count();
            } else {
                $salesOrderIssued = "N/A";
            }

            $data = [
                'customer' => $record,

                'invoiceTotalValue' => $invoiceTotalValue,
                'invoiceAmountPaid' => $invoiceAmountPaid,
                'invoiceOutstandingAmount' => $invoiceOutstandingAmount,

                'receiptTotalValue' => $receiptTotalValue,
                'receiptIssued' => $receiptIssued,

                'salesOrderTotalValue' => $salesOrderTotalValue,
                'salesOrderIssued' => $salesOrderIssued,
            ];


            return JsonResponser::send(false, 'Record(s) found successfully.', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }
}
