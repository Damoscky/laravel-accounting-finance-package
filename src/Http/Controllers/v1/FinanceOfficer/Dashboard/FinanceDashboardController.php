<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Dashboard;

use Carbon\Carbon;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\FinanceAdminDashboardSetting;
use Damoscky\AccountingFinance\Models\Purchase\FinPaymentAdvice;
use Damoscky\AccountingFinance\Models\Purchase\FinPaymentAdviceInvoice;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Models\Purchase\FinPurchaseInvoicePayment;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use SbscPackage\Hrms\Models\PayrollDetails;
use SbscPackage\Manufacturing\Models\Bom;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;

class FinanceDashboardController extends BaseController
{

    public function salesOverview(Request $request)
    {
        try {
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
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

            $totalSales = 0;
            $costOfsales = 0;

            if (class_exists("\SbscPackage\Ordermanagement\Models\OrderManagement\Order")) {
                $totalSales = Order::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum('totalPrice');
            }

            if (class_exists("\SbscPackage\Manufacturing\Models\Bom")) {
                $costOfsales = Bom::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum('total_cost');
            }

            $grossProfit = $totalSales - $costOfsales;

            $monthNames = [
                1 => 'January',
                2 => 'February',
                3 => 'March',
                4 => 'April',
                5 => 'May',
                6 => 'June',
                7 => 'July',
                8 => 'August',
                9 => 'September',
                10 => 'October',
                11 => 'November',
                12 => 'December',
            ];

            // Initialize $monthlyData as an empty array
            $monthlyData = [];

            $allMonths = collect(range(1, 12))->map(function ($month) {
                return [
                    'month' => $month,
                    'totalSales' => 0,
                    'costOfsales' => 0,
                    'grossProfit' => 0,
                ];
            });

            // If $monthlyData is not empty, merge its data with $allMonths
            if (!empty($monthlyData)) {
                foreach ($allMonths as &$monthData) {
                    $month = $monthData['month'];
                    if (isset($monthlyData[$month])) {
                        $monthData = array_merge($monthData, $monthlyData[$month]);
                    }
                }
            }

            $mergedMonthlyData = $allMonths->map(function ($monthData) use ($monthNames) {
                $monthData['monthName'] = $monthNames[$monthData['month']];
                $monthData['grossProfit'] = $monthData['totalSales'] - $monthData['costOfsales'];
                return $monthData;
            });

            $data = [
                'totalSales' => $totalSales,
                'costOfsales' => $costOfsales,
                'grossProfit' => $grossProfit,
                'monthlyData' => $mergedMonthlyData,
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function salesReceivable(Request $request)
    {
        try {
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
            $dateFilter = $request->date_filter;
            $currentDate = Carbon::now();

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

            $totalReceivablesOutstanding = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->groupBy(DB::raw('MONTH(created_at)'))
                ->sum('amount_due');

            $amountDueForCollection = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where('due_date', '<', $currentDate)
                ->sum('amount_due');

            $monthNames = [
                1 => 'January',
                2 => 'February',
                3 => 'March',
                4 => 'April',
                5 => 'May',
                6 => 'June',
                7 => 'July',
                8 => 'August',
                9 => 'September',
                10 => 'October',
                11 => 'November',
                12 => 'December',
            ];

            // Initialize monthly data with default values
            $allMonths = collect(range(1, 12))->map(function ($month) {
                return [
                    'month' => $month,
                    'totalReceivablesOutstanding' => 0,
                    'amountDueForCollection' => 0,
                ];
            });

            // Group the monthly data by month
            $monthlyData = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->selectRaw('MONTH(created_at) as month, SUM(amount_due) as totalReceivablesOutstanding')
                ->groupBy(DB::raw('MONTH(created_at)'))
                ->get()
                ->keyBy('month');

            // Update the monthly data with actual values
            $allMonths->transform(function ($monthData, $month) use ($monthlyData) {
                $monthData['totalReceivablesOutstanding'] = $monthlyData->has($month) ? $monthlyData[$month]->totalReceivablesOutstanding : 0;
                return $monthData;
            });

            // Add month names to the data
            $allMonths->transform(function ($monthData) use ($monthNames) {
                $monthData['monthName'] = $monthNames[$monthData['month']];
                return $monthData;
            });

            // Remove the "month" key from the final data
            $allMonths = $allMonths->values();

            $data = [
                'currentDate' => $currentDate,
                'totalReceivablesOutstanding' => $totalReceivablesOutstanding,
                'amountDueForCollection' => $amountDueForCollection,
                'monthlyData' => $allMonths, // Convert to values array
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function supplierAnalytics(Request $request)
    {
        try {
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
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

            $totalPurchase = FinPurchaseInvoicePayment::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum('invoice_amount');

            $inventoryValuationCost = FinPurchaseInvoicePayment::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum('invoice_amount');

            $totalPayableOutstanding = FinPurchaseInvoicePayment::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->groupBy(DB::raw('MONTH(created_at)'))
                ->sum('amount_due');

            $amountDueForPayment = FinPurchaseInvoicePayment::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum('amount_to_pay');

            $monthNames = [
                1 => 'January',
                2 => 'February',
                3 => 'March',
                4 => 'April',
                5 => 'May',
                6 => 'June',
                7 => 'July',
                8 => 'August',
                9 => 'September',
                10 => 'October',
                11 => 'November',
                12 => 'December',
            ];

            $allMonths = collect(range(1, 12))->map(function ($month) {
                return [
                    'month' => $month,
                    'totalPurchase' => 0,
                    'inventoryValuationCost' => 0,
                    'totalPayableOutstanding' => 0,
                    'amountDueForPayment' => 0,
                ];
            });

            $monthlyData = FinPurchaseInvoicePayment::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(invoice_amount) as totalPurchase'),
                DB::raw('SUM(invoice_amount) as inventoryValuationCost'),
                DB::raw('SUM(amount_due) as totalPayableOutstanding'),
                DB::raw('SUM(amount_to_pay) as amountDueForPayment')
            )
                ->groupBy('month')
                ->get();

            $monthlyData = $monthlyData->keyBy('month')->toArray();

            $mergedMonthlyData = $allMonths->map(function ($monthData) use ($monthlyData) {
                $month = $monthData['month'];
                return array_merge($monthData, $monthlyData[$month] ?? []);
            });

            $mergedMonthlyData->transform(function ($monthData) use ($monthNames) {
                $monthData['monthName'] = $monthNames[$monthData['month']];
                return $monthData;
            });

            $data = [
                'totalPurchase' => $totalPurchase,
                'inventoryValuationCost' => $inventoryValuationCost,
                'totalPayableOutstanding' => $totalPayableOutstanding,
                'amountDueForPayment' => $amountDueForPayment,
                'monthlyData' => $mergedMonthlyData // Convert to values array
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function workingCapitalAnalytics(Request $request)
    {
        try {
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
            $dateFilter = $request->date_filter;
            $currentDate = Carbon::now();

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

            if (class_exists("\SbscPackage\Ordermanagement\Models\OrderManagement\Order")) {
                $salesValueOfInventory = Order::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum('totalPrice');
            }

            $customerDebtDueForCollection = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->where('due_date', '<', $currentDate)
                ->sum('amount_due');

            $totalsCashAndBankBalances = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', 'cash-and-bank');
            })->when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum('opening_balance');

            $amountDueForPayment = FinPurchaseInvoicePayment::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->sum('amount_due');

            $netWorkingCapital = 0;

            $data = [
                'salesValueOfInventory' => $salesValueOfInventory,
                'customerDebtDueForCollection' => $customerDebtDueForCollection,
                'totalsCashAndBankBalances' => $totalsCashAndBankBalances,
                'amountDueForPayment' => $amountDueForPayment,
                'netWorkingCapital' => $netWorkingCapital
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function payrollOverview(Request $request)
    {
        try {
            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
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

            if (class_exists("\SbscPackage\Ordermanagement\Models\OrderManagement\Order")) {
                $totalPayroll = PayrollDetails::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum('employee_gross_pay');

                $totalNetCalendar = PayrollDetails::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->sum('net_payment');

                $totalEmployee = PayrollDetails::when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                    ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                        return $query->where('created_at', '>=', $carbonDateFilter);
                    })->count('staff_id');
            }

            $monthNames = [
                1 => 'January',
                2 => 'February',
                3 => 'March',
                4 => 'April',
                5 => 'May',
                6 => 'June',
                7 => 'July',
                8 => 'August',
                9 => 'September',
                10 => 'October',
                11 => 'November',
                12 => 'December',
            ];

            $allMonths = collect(range(1, 12))->map(function ($month) {
                return [
                    'month' => $month,
                    'totalPayroll' => 0,
                    'totalNetCalendar' => 0,
                    'totalEmployee' => 0,
                ];
            });

            $monthlyData = PayrollDetails::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(employee_gross_pay) as totalPayroll'),
                DB::raw('SUM(net_payment) as totalNetCalendar'),
                DB::raw('COUNT(staff_id) as totalEmployee')
            )
                ->groupBy('month')
                ->get();

            $monthlyData = $monthlyData->keyBy('month')->toArray();

            $mergedMonthlyData = $allMonths->map(function ($monthData) use ($monthlyData) {
                $month = $monthData['month'];
                return array_merge($monthData, $monthlyData[$month] ?? []);
            });

            $mergedMonthlyData->transform(function ($monthData) use ($monthNames) {
                $monthData['monthName'] = $monthNames[$monthData['month']];
                return $monthData;
            });

            $data = [
                'totalPayroll' => $totalPayroll,
                'totalNetCalendar' => $totalNetCalendar,
                'totalEmployee' => $totalEmployee,
                'monthlyData' => $mergedMonthlyData
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function paymentOverviewCustomer(Request $request)
    {
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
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
            $totalPaymentReceived = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum("amount_paid");

            $totalReceivables = FinSalesInvoice::where("status", "!=", "Paid")
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum("amount_due");

            $totalOverdueReceivables = FinSalesInvoice::where('created_at', '>=', Carbon::now()->subdays(30))->sum("amount_due");

            $topCustomerOutstandingPayment = FinSalesInvoice::with('customer')
                ->select('customer_id', DB::raw('SUM(amount_due) AS total_overdue'))
                ->groupBy('customer_id')
                ->orderByDesc('total_overdue')
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->limit(5)
                ->get();

            $topOverdueReceivables = FinSalesInvoice::with('customer')
                ->select('customer_id', DB::raw('SUM(amount_due) AS total_overdue'))
                ->groupBy('customer_id')
                ->orderByDesc('total_overdue')
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->limit(5)
                ->get();


            $data = [
                'totalPaymentReceived' => number_format((float)$totalPaymentReceived, 2, '.', ''),
                'totalReceivables' => number_format((float)$totalReceivables, 2, '.', ''),
                'totalOverdueReceivables' => number_format((float)$totalOverdueReceivables, 2, '.', ''),
                'topCustomerOutstandingPayment' => $topCustomerOutstandingPayment,
                'topOverdueReceivables' => $topOverdueReceivables
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function vendorPaymentOverview(Request $request)
    {
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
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
            $totalFulfilledPayment = FinPurchaseInvoicePayment::where("payment_status", "=", "Paid")
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum("invoice_amount");

            $totalPayable = FinPurchaseInvoicePayment::where("payment_status", "!=", "Paid")
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum("amount_due");

            $totalOverduePayables = FinPurchaseInvoicePayment::where("payment_status", "=", "Overdue")
                ->select('vendor_id', DB::raw('SUM(amount_due) AS total_overdue'))
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->sum("amount_due");

            $topUnpaidVendors = FinPaymentAdviceInvoice::select(
                'fin_payment_advices.vendor_id',
                'vendors.business_name',
                DB::raw('SUM(fin_payment_advice_invoices.amount_to_be_paid) as totalUnpaid')
            )
                ->join('fin_payment_advices', 'fin_payment_advices.id', '=', 'fin_payment_advice_invoices.payment_advice_id')
                ->join('vendors', 'fin_payment_advices.vendor_id', '=', 'vendors.id')
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(fin_payment_advice_invoices.created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('fin_payment_advice_invoices.created_at', '>=', $carbonDateFilter);
                })
                ->groupBy('fin_payment_advices.vendor_id', 'vendors.business_name')
                ->orderBy('totalUnpaid', 'desc')
                ->limit(5)
                ->get();


            $topOverduePayment = FinPaymentAdviceInvoice::select(
                'fin_payment_advices.vendor_id',
                'vendors.business_name',
                DB::raw('SUM(fin_payment_advice_invoices.amount_due) as totalOverDue')
            )
                ->join('fin_payment_advices', 'fin_payment_advices.id', '=', 'fin_payment_advice_invoices.payment_advice_id')
                ->join('vendors', 'fin_payment_advices.vendor_id', '=', 'vendors.id')
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(fin_payment_advice_invoices.created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('fin_payment_advice_invoices.created_at', '>=', $carbonDateFilter);
                })
                ->groupBy('fin_payment_advices.vendor_id', 'vendors.business_name')
                ->orderBy('totalOverDue', 'desc')
                ->limit(5)
                ->get();

            $data = [
                'totalFulfilledPayment' => $totalFulfilledPayment,
                'totalPayable' => $totalPayable,
                'totalOverduePayables' => $totalOverduePayables,
                'topUnpaidVendors' => $topUnpaidVendors,
                'topOverduePayment' => $topOverduePayment,
            ];

            return JsonResponser::send(false, 'Record(s) founds successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    public function dashboardProfile()
    {
        try {
            $currentUserInstance = auth()->user();
            $userId = $currentUserInstance->id;

            $record = FinanceAdminDashboardSetting::where("user_id", $userId)->first();

            if (!$record) {
                return JsonResponser::send(false, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function createDashboardSetting(Request $request)
    {
        $currentUserInstance = auth()->user();
        $userId = $currentUserInstance->id;

        try {
            DB::beginTransaction();

            $createRecord = FinanceAdminDashboardSetting::updateOrCreate(
                [
                    'user_id' => $userId
                ],
                [
                    'salesoverview' => $request->salesoverview,
                    'supplieroverview' => $request->supplieroverview,
                    'workingcapitaloverview' => $request->workingcapitaloverview,
                    'payrolloverview' => $request->payrolloverview,
                    'top5' => $request->top5
                ]
            );

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $createRecord->id,
                'action_type' => "Models\FinanceAdminDashboardSetting",
                'action' => "Update",
                'log_name' => "Dashboard Settings updated successfully",
                'description' => "Dashboard Settings updated successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Dashboard Settings updated successfully.', $createRecord, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }
}
