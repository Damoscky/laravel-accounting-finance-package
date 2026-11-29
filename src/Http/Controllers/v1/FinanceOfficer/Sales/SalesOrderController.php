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
use Damoscky\AccountingFinance\Models\Sales\FinReceipt;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;

// use SbscPackage\Inventory\Exports\ReportExport;


class SalesOrderController extends BaseController
{
    //stats
    public function stats(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.orders')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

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

        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Order::orderBy('created_at')->value('created_at');
        $endDate = Carbon::parse($request->end_date);

        (!is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        try {
            if (class_exists(Order::class)) {
                $salesOrderTotalValue = Order::when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum("totalPrice");
            } else {
                $salesOrderTotalValue = "N/A";
            }

            if (class_exists(Order::class)) {
                $salesOrderIssued = Order::when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->count();
            } else {
                $salesOrderIssued = "N/A";
            }

            if (class_exists(Order::class)) {
                $salesOrderNotInvoiceValue = Order::doesntHave('salesInvoice')
                    ->when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })
                    ->sum('totalPrice');
            } else {
                $salesOrderNotInvoiceValue = 'N/A';
            }

            $outstandingInvoicesAmount = FinSalesInvoice::when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum("amount_due");

            $paidInvoicesAmount = FinSalesInvoice::when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum("amount_paid");

            $data = [
                'salesOrderTotalValue' => $salesOrderTotalValue,
                'salesOrderIssued' => $salesOrderIssued,
                'salesOrderNotInvoice' => $salesOrderNotInvoiceValue,
                'outstandingInvoicesAmount' => $outstandingInvoicesAmount,
                'paidInvoicesAmount' => $paidInvoicesAmount,
            ];

            return JsonResponser::send(false, 'Record(s) found successfully.', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all sales order
    public function allOrders(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.orders')) {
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

        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Order::orderBy('created_at')->value('created_at');
        $endDate = Carbon::parse($request->end_date);

        (!is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        try {
            if (class_exists(Order::class)) {
                $record =  Order::with(['customer'])
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('orderNo', 'LIKE', '%' . $searchParam . '%')
                            ->orWhereHas("customer", function ($query) use ($searchParam) {
                                $query->where("institution_name", 'LIKE', '%' . $searchParam . '%');
                            });
                    })
                    ->when($sortBy, function ($query) use ($sortBy) {
                        if ($sortBy === "alphabetically") {
                            return $query->orderBy('orderNo', 'ASC');
                        } elseif ($sortBy === "old_to_new") {
                            return $query->orderBy('id', 'ASC');
                        } else {
                            return $query->orderBy('id', 'DESC');
                        }
                    })
                    ->when($dateSearchParams, function ($query) use ($startDate, $endDate) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    });

                $record = $export ? $record->get() : $record->paginate(10);

                if ($record->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                if ($export) {
                    return Excel::download(new SalesOrderReportExport($record), 'customersreportdata.xlsx');
                }

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } else {
                return JsonResponser::send(true, "Please install order management module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //single customer
    public function singleOrder(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.orders')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $download = $request->download;
            $sendMail = $request->send_mail;

            if (class_exists(Order::class)) {
                $record =  Order::with(['customer', 'user', 'orderDetails'])->find($id);

                if (is_null($record)) {
                    return JsonResponser::send(true, "Record(s) not found.", null, 200);
                }

                if ($download) {
                } elseif ($sendMail) {
                }

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } else {
                return JsonResponser::send(true, "Please install crm module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    //all sales order No Pagination
    public function allOrdersNotPaginate()
    {
        if (!auth()->user()->hasPermission('view.financeofficer.sales.orders')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            if (class_exists(Order::class)) {
                $record =  Order::all();

                return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
            } else {
                return JsonResponser::send(true, "Please install order management module.", null, 200);
            }
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }
}
