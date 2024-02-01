<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Banking;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Exports\Accounting\ChartOfAccountExport;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Interfaces\FinAccountSubCategoryInterface;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;
use SbscPackage\Finance\Models\Banking\FinAccountTransaction;
use SbscPackage\Finance\Responser\JsonResponser;

class TransactionController extends BaseController
{
    public function index(Request $request)
    {

        $today = Carbon::today();
        $sevenDaysAgo = Carbon::now()->subDays(7);
        $yesterdayStartDate = Carbon::yesterday()->startOfDay();
        $yesterdayEndDate = Carbon::yesterday()->endOfDay();


        $searchParam = $request->search_param;
        $status = $request->status;

        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $export = $request->export;
        $recordSearchParam = $request->searchByDate;


        if ($recordSearchParam == "1day") {
            $carbonDateFilter = Carbon::now()->subdays(1);
        } elseif ($recordSearchParam == "7days") {
            $carbonDateFilter = Carbon::now()->subdays(7);
        } elseif ($recordSearchParam == "30days") {
            $carbonDateFilter = Carbon::now()->subdays(30);
        } elseif ($recordSearchParam == "3months") {
            $carbonDateFilter = Carbon::now()->subMonth(3);
        } elseif ($recordSearchParam == "12months") {
            $carbonDateFilter = Carbon::now()->subMonth(12);
        } else {
            $carbonDateFilter = false;
        }
        

        try {
            $totalTransactions = FinAccountTransaction::whereHas('account.subCategory', function ($query) {
                $query->where('slug', "cash-and-bank");
            })->where('created_at', '>=', $carbonDateFilter)->count();
            

            $todayTransactions = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })->whereDate('created_at', Carbon::today())->count();

            $yesterdayTransactions = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })->whereBetween('created_at', [$yesterdayStartDate, $yesterdayEndDate])->count();

            $differenceYesterdayAndTodayFinanceAccountTransaction = $todayTransactions - $yesterdayTransactions;
            if($yesterdayTransactions != 0){
                $todayFinanceAccountTransactionPercentageChange = ($differenceYesterdayAndTodayFinanceAccountTransaction / $yesterdayTransactions) * 100;
            }else{
                if ($todayTransactions > 0) {
                    $todayFinanceAccountTransactionPercentageChange = 100; 
                } elseif ($todayTransactions < 0) {
                    $todayFinanceAccountTransactionPercentageChange = -100;
                } else {
                    $todayFinanceAccountTransactionPercentageChange = 0;
                }
            }
            
            $todayFinanceAccountTransactionPercentageChangeDecimalPlace = number_format((float)$todayFinanceAccountTransactionPercentageChange, 1, '.', '');

            //Total Revenue Value
            $allTransactionsRevenueValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Income")
                ->where('created_at', '>=', $carbonDateFilter)
                ->sum('amount');

            $allTransactionsRevenueCount = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Income")
                ->where('created_at', '>=', $carbonDateFilter)
                ->count();

            $todayTransactionsRevenueValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Income")
                ->whereDate('created_at', Carbon::today())
                ->sum('amount');

            $yesterdayTransactionsRevenueValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Income")
                ->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])
                ->sum('amount');

            $differenceYesterdayAndTodayFinanceAccountTransactionRevenueValue = $todayTransactionsRevenueValue - $yesterdayTransactionsRevenueValue;
            if($yesterdayTransactionsRevenueValue != 0){
                $todayFinanceAccountTransactionRevenueValuePercentageChange = ($differenceYesterdayAndTodayFinanceAccountTransactionRevenueValue / $yesterdayTransactionsRevenueValue) * 100;
            }else{
                if ($todayTransactionsRevenueValue > 0) {
                    $todayFinanceAccountTransactionRevenueValuePercentageChange = 100; 
                } elseif ($todayTransactionsRevenueValue < 0) {
                    $todayFinanceAccountTransactionRevenueValuePercentageChange = -100;
                } else {
                    $todayFinanceAccountTransactionRevenueValuePercentageChange = 0;
                }
            }
            
            $todayFinanceAccountTransactionRevenueValuePercentageChangeDecimalPlace = number_format((float)$todayFinanceAccountTransactionRevenueValuePercentageChange, 1, '.', '');



            //Total Expense Value
            $allTransactionsExpenseValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Expense")
                ->where('created_at', '>=', $carbonDateFilter)
                ->sum('amount');
            
            $allTransactionsExpenseCount = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Expense")
                ->whereDate('created_at', '>=', $carbonDateFilter)
                ->count();

            $todayTransactionsExpenseValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Expense")
                ->whereDate('created_at', Carbon::today())
                ->sum('amount');

            $yesterdayTransactionsExpenseValue = FinAccountTransaction::
                whereHas('account.subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where("type", "Expense")
                ->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])
                ->sum('amount');

            $differenceYesterdayAndTodayFinanceAccountTransactionExpenseValue = $todayTransactionsExpenseValue - $yesterdayTransactionsExpenseValue;
            if($yesterdayTransactionsExpenseValue != 0){
                $todayFinanceAccountTransactionExpenseValuePercentageChange = ($differenceYesterdayAndTodayFinanceAccountTransactionExpenseValue / $yesterdayTransactionsExpenseValue) * 100;
            }else{
                if ($todayTransactionsExpenseValue > 0) {
                    $todayFinanceAccountTransactionExpenseValuePercentageChange = 100; 
                } elseif ($todayTransactionsExpenseValue < 0) {
                    $todayFinanceAccountTransactionExpenseValuePercentageChange = -100;
                } else {
                    $todayFinanceAccountTransactionExpenseValuePercentageChange = 0;
                }
            }
            
            $todayFinanceAccountTransactionExpenseValuePercentageChangeDecimalPlace = number_format((float)$todayFinanceAccountTransactionExpenseValuePercentageChange, 1, '.', '');


            //Opening account Balance
            $allAccountOpeningBalanceValue = FinChartOfAccount::
                whereHas('subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->where('created_at', '>=', $carbonDateFilter)
                ->sum('opening_balance');
            
            $allAccountOpeningBalanceCount = FinChartOfAccount::
                whereHas('subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->whereDate('created_at', '>=', $carbonDateFilter)
                ->count();

            $todayCashandBankValue = FinChartOfAccount::
                whereHas('subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->whereDate('created_at', Carbon::today())
                ->sum('opening_balance');

            $yesterdayCashandBankValue = FinChartOfAccount::
                whereHas('subCategory', function ($query) {
                    $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
                })
                ->whereDate('created_at', [$yesterdayStartDate, $yesterdayEndDate])
                ->sum('opening_balance');

            $differenceYesterdayAndTodayCashAndBankeValue = $todayCashandBankValue - $yesterdayCashandBankValue;
            if($yesterdayTransactionsExpenseValue != 0){
                $todayFinanceCashAndBankValuePercentageChange = ($differenceYesterdayAndTodayCashAndBankeValue / $yesterdayTransactionsExpenseValue) * 100;
            }else{
                if ($todayCashandBankValue > 0) {
                    $todayFinanceCashAndBankValuePercentageChange = 100; 
                } elseif ($todayCashandBankValue < 0) {
                    $todayFinanceCashAndBankValuePercentageChange = -100;
                } else {
                    $todayFinanceCashAndBankValuePercentageChange = 0;
                }
            }
            
            $todayFinanceCashAndBankValuePercentageChangeDecimalPlace = number_format((float)$todayFinanceCashAndBankValuePercentageChange, 1, '.', '');

            $transaction = FinChartOfAccount::whereHas('subcategory', function ($query) {
                $query->where('slug', FinAccountSubCategoryInterface::CASH_AND_BANK);
            })->when($alphabetically, function ($query) {
                    return $query->orderBy('account_number', 'asc');
                })->when($dateOldToNew, function ($query) {
                    return $query->orderBy('created_at', 'asc');
                })->when($dateNewToOld, function ($query) {
                    return $query->orderBy('created_at', 'desc');
                })->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })->paginate(10);

            if ($transaction->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            if ($export) {
                return Excel::download(new ChartOfAccountExport(['record' => $transaction]), 'chartofaccountreportdata.xlsx');
            }
    
            $data = [
                'transaction' => $transaction,
                'totalTransactions' => $totalTransactions,
                'todayFinanceAccountTransactionPercentageChangeDecimalPlace' => $todayFinanceAccountTransactionPercentageChangeDecimalPlace,
                'allTransactionsRevenueValue' => $allTransactionsRevenueValue,
                'todayFinanceAccountTransactionRevenueValuePercentageChangeDecimalPlace' => $todayFinanceAccountTransactionRevenueValuePercentageChangeDecimalPlace,
                'allTransactionsExpenseValue' => $allTransactionsExpenseValue,
                'todayFinanceAccountTransactionExpenseValuePercentageChangeDecimalPlace' => $todayFinanceAccountTransactionExpenseValuePercentageChangeDecimalPlace,
                'allAccountOpeningBalanceValue' => $allAccountOpeningBalanceValue,
                'todayFinanceCashAndBankValuePercentageChangeDecimalPlace' => $todayFinanceCashAndBankValuePercentageChangeDecimalPlace,
                'allTransactionsRevenueCount' => $allTransactionsRevenueCount,
                'allTransactionsExpenseCount' => $allTransactionsExpenseCount,
            ];

            return JsonResponser::send(false, "Record(s) found successfully", $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    
    

}