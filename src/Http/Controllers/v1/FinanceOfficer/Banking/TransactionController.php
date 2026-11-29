<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Accounting\ChartOfAccountExport;
use Damoscky\AccountingFinance\Exports\Banking\FinTransactionGroupReportExport;
use Damoscky\AccountingFinance\Exports\Template\FinanceTransactionTemplate;
use Damoscky\AccountingFinance\Helpers\AccountEntriesTransactionHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\ProfitCenterHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Interfaces\FinAccountSubCategoryInterface;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntrySetting;
use Damoscky\AccountingFinance\Models\Banking\FinAccountTransaction;
use Damoscky\AccountingFinance\Models\Banking\FinTransactionGroup;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class TransactionController extends BaseController
{
    public function index(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.bank.transaction')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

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

    public function allFinanceTransactionGroups(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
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

        try{
            $allFinanceTransactionsGroup = FinTransactionGroup::with('financeAccountTransactions', 'financeAccountTransactions.staff')
                ->whereHas('financeAccountTransactions', function($query) use ($searchParam) {
                    return $query->where('transactionID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('referenceID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('name', 'desc');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })->paginate(10);

                if ($allFinanceTransactionsGroup->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }
            
            $allFinanceTransactionsGroup->load(['financeAccountTransactions' => function ($query) {
                $query->select('transaction_group_id')
                    ->selectRaw('SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as revenue_total')
                    ->selectRaw('SUM(CASE WHEN type = "income" THEN 1 ELSE 0 END) as revenue_count')
                    ->selectRaw('SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expense_total')
                    ->selectRaw('SUM(CASE WHEN type = "expense" THEN 1 ELSE 0 END) as expense_count')
                    ->groupBy('transaction_group_id');
            }]);
        
            $allFinanceTransactionsGroup->each(function ($financeTransaction) {
                $income = $financeTransaction->financeAccountTransactions->sum('revenue_total');
                $expense = $financeTransaction->financeAccountTransactions->sum('expense_total');
            
                $totalTransaction = $income + $expense;
                
                $financeTransaction->totalTransaction = $totalTransaction;
            });


            if($request->export){
                return Excel::download(new FinTransactionGroupReportExport($allFinanceTransactionsGroup), 'financetransactionreportdata.xlsx');
            }

            return JsonResponser::send(false, $allFinanceTransactionsGroup->count() . ' Record(s) Available', $allFinanceTransactionsGroup);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }

    }

    public function allFinanceTransactionGroupsV2(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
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

        try{
            $allFinanceTransactionsGroup = FinTransactionGroup::with('financeAccountTransactions', 'financeAccountTransactions.staff')
                ->whereHas('financeAccountTransactions', function($query) use ($searchParam) {
                    return $query->where('transactionID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('referenceID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('name', 'desc');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })->paginate(10);

                if ($allFinanceTransactionsGroup->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }


            if($request->export){
                return Excel::download(new FinTransactionGroupReportExport($allFinanceTransactionsGroup), 'financetransactionreportdata.xlsx');
            }

            return JsonResponser::send(false, $allFinanceTransactionsGroup->count() . ' Record(s) Available', $allFinanceTransactionsGroup);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }

    }

    public function deleteFinanceTransactionGroup($transaction_group_id)
    {
        if(!auth()->user()->hasPermission('delete.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinTransactionGroup::where('id', $transaction_group_id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $getAccountTransactions = FinAccountTransaction::where("transaction_group_id", $record->id)->get();
            if($getAccountTransactions->isEmpty()){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            $journalEntryID = $getAccountTransactions['0']->journal_entry_id;


            $getJournalEntryInfo = FinJournalEntry::find($journalEntryID);
            $getJournalEntryInfo->journalEntrySettings()->delete(); // Delete associated Entry Settings
            $getJournalEntryInfo->accountEntries()->delete(); // Delete associated accountEntries
            $getJournalEntryInfo->profitCenterTransaction()->delete(); // Delete associated profit center records
            $getJournalEntryInfo->delete(); // delete the JournalEntry itself


            $record->financeAccountTransactions()->delete(); //Delete Transaction Group Record and  Transaction Record
            $record->delete();


            $userInstance = UserMgtHelper::userInstance(); 
            $userId = $userInstance->id;

            

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinanceTransactionGroup",
                'action' => 'Delete',
                'log_name' => "Finance Transaction Group deleted successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Finance Transaction Group successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Record deleted successfully", [], 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function deleteSingleFinanceTransaction($id)
    {
        if(!auth()->user()->hasPermission('delete.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;
     
            $record = FinAccountTransaction::where("id", $id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $record->delete();

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinAccountTransaction",
                'action' => 'Delete',
                'log_name' => "Finance Transaction deleted successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Finance Transaction successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Record deleted successfully", [], 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function viewFinanceTransactionGroup($id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $financeTransactionGroup = FinTransactionGroup::with('financeAccountTransactions', 'financeAccountTransactions.staff')->find($id);
            if (is_null($financeTransactionGroup)) {
                return JsonResponser::send(true, 'Record Not Found', null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successully!', $financeTransactionGroup, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function createFinanceTransaction(Request $request)
    {
        if(!auth()->user()->hasPermission('create.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCreateFinanceTransaction($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $userCompanyId = UserMgtHelper::userCompanyInstance();

        // DB::beginTransaction();

        try {
            $journal_date = date('Y-m-d');
            
            //create journal entry
            $journalEntry = FinJournalEntry::create([
                'date' => $journal_date,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'info' => 'FinanceAccountTransaction'
            ]);

            $name = $this->generateSecondId();
            
            //create transaction group
            $transactionGroup = FinTransactionGroup::create([
                'name' => $name,
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'staff_id' => $userId,
            ]);

            $mainBank = $request->bank_account_id;

            foreach ($request->financeTransactions as $key => $financeTransaction) {
                $amount = $financeTransaction['amount'];
                $date = $financeTransaction['transaction_date'];
                $profitCenterId = $financeTransaction['profit_center_id'];
                $type1 = $financeTransaction['type'] == "Deposit" ? "Expense" : "Income";
                $type2 = $financeTransaction['type'] == "Payment" ? "Income" : "Expense";

                $fromAccount = $financeTransaction['type'] == "Deposit" ? $financeTransaction['account_id'] : $mainBank;
                $toAccount = $financeTransaction['type'] == "Payment" ? $financeTransaction['account_id'] : $mainBank;

                $createTransactions = FinAccountTransaction::create([
                    'transaction_group_id' => $transactionGroup->id,
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $financeTransaction['account_id'], 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Deposit" ? "Expense" : "Income", //expense, income
                    'category' => $financeTransaction['type'] == "Deposit" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                $createTransactions2 = FinAccountTransaction::create([
                    'transaction_group_id' => $transactionGroup->id,
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $mainBank, 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Deposit" ? "Income" : "Expense", //expense, income
                    'category' => $financeTransaction['type'] == "Deposit" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                // doubleEntry($journalEntryID, $date, $debitAccountID, $creditAccountID, $amount, $description, $reference, $profitCenterId)
                $accountEntryHelperData = [
                    'journalEntryId' => $journalEntry->id, 
                    'date' => $date,
                    'fromAccount' => $fromAccount,
                    'toAccount' => $toAccount,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'amount' => $amount,
                    'financeTransactionDescription' => $financeTransaction['description'],
                    'financeTransactionreferenceID' => $financeTransaction['referenceID'], 
                    'profitCenterId' => $profitCenterId
                ];

                $accountEntries = AccountEntriesTransactionHelper::doubleEntry($accountEntryHelperData);
                if(!$accountEntries){
                    return JsonResponser::send(true, "Error recording Financial Profit Center Transaction.", null, 200);
                }

                $ProfitCenterHelperData = [
                    'profitCenterId' => $profitCenterId,
                    'amount' => $amount,
                    'journalEntryId' => $journalEntry->id,
                    'date' => $date,
                    'type1' => $type1,
                    'type2' => $type2
                ];

                if($request->is_published == 1 && $profitCenterId != null){
                    $profitCenterTransaction1 = ProfitCenterHelper::createProfitCenterTransaction($ProfitCenterHelperData);
                    if(!$profitCenterTransaction1){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }

                    $profitCenterTransaction2 = ProfitCenterHelper::createProfitCenterTransaction($ProfitCenterHelperData);
                    if(!$profitCenterTransaction2){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }
                }

            }

             $createJournalEntrySettings = FinJournalEntrySetting::create([
                 'journal_entry_id' => $journalEntry->id,
                 'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                 'is_recurring' => 0,
                 'reoccurring_option' => "none",
                 'reoccurring_figure' => null, //1 to any integer number (From Persians)
                 'reoccurring_period' => null, //days, months or years (From Persians)
                 'reoccurring_start_date' =>  null,
                 'reoccurring_schedule_date' => null,
                 'reoccurring_due_date' =>  null,
                 'is_draft' => $request->is_published == 1 ? 0 : 1,
                 'is_published' => $request->is_published,
                 'issued_by' => $userId,
             ]);


           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $transactionGroup->id,
                'action_type' => "Models\FinTransactionGroup",
                'action' => 'Create',
                'log_name' => "Transaction Group created successfully",
                'description' => "Transaction Group created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            // DB::commit();

            return JsonResponser::send(false, 'Transaction Group created successfully!', $transactionGroup, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }


    public function updateFinanceTransactionGroup(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('edit.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCreateFinanceTransaction($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, "Internal server error", $validate->errors()->all());
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;
        $userCompanyId = UserMgtHelper::userCompanyInstance();

        try {
            // DB::beginTransaction();

            $record = FinTransactionGroup::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $transactionGroupUpdate = $record->update([
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'staff_id' => $userId,
            ]);


            $getAccountTransactions = FinAccountTransaction::where("transaction_group_id", $record->id)->get();
            if($getAccountTransactions->isEmpty()){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            $journalEntryID = $getAccountTransactions['0']->journal_entry_id;


            $getJournalEntryInfo = FinJournalEntry::find($journalEntryID);
            $getJournalEntryInfo->accountEntries()->delete(); // Delete associated accountEntries


            $record->financeAccountTransactions()->delete(); //Delete Transaction Record in transaction Group
       

            $mainBank = $request->bank_account_id;

            foreach ($request->financeTransactions as $key => $financeTransaction) {
                $amount = $financeTransaction['amount'];
                $date = $financeTransaction['transaction_date'];
                $profitCenterId = $financeTransaction['profit_center_id'];
                $type1 = $financeTransaction['type'] == "Deposit" ? "Expense" : "Income";
                $type2 = $financeTransaction['type'] == "Payment" ? "Income" : "Expense";

                $fromAccount = $financeTransaction['type'] == "Deposit" ? $financeTransaction['account_id'] : $mainBank;
                $toAccount = $financeTransaction['type'] == "Payment" ? $financeTransaction['account_id'] : $mainBank;


                $createTransactions = FinAccountTransaction::create([
                    'transaction_group_id' => $record->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'journal_entry_id' => $journalEntryID,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $financeTransaction['account_id'], 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Debit" ? "Expense" : "Income", //expense, income
                    'category' => $financeTransaction['type'] == "Expense" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                $createTransactions2 = FinAccountTransaction::create([
                    'transaction_group_id' => $record->id,
                    'journal_entry_id' => $journalEntryID,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $mainBank, 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Debit"  ? "Income" : "Expense", //expense, income
                    'category' => $financeTransaction['type'] == "Expense" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                // doubleEntry($journalEntryID, $date, $debitAccountID, $creditAccountID, $amount, $description, $reference, $profitCenter)
                $accountEntryHelperData = [
                    'journalEntryId' => $journalEntryID, 
                    'date' => $date,
                    'fromAccount' => $fromAccount,
                    'toAccount' => $toAccount,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'amount' => $amount,
                    'financeTransactionDescription' => $financeTransaction['description'],
                    'financeTransactionreferenceID' => $financeTransaction['referenceID'], 
                    'profitCenterId' => $profitCenterId
                ];
                $accountEntries = AccountEntriesTransactionHelper::doubleEntry($accountEntryHelperData);
                if(!$accountEntries){
                    return JsonResponser::send(true, "Error recording Account Entry.", null, 200);
                }

                if($request->is_published == 1 && $profitCenterId != null){
                    $profitCenterHelperData = [
                        'profitCenterId' => $profitCenterId,
                        'amount' => $amount,
                        'journalEntryId' => $journalEntryID,
                        'date' => $date,
                        'type1' => $type1,
                        'type2' => $type2
                    ];
    
                    $profitCenterTransaction1 = ProfitCenterHelper::createProfitCenterTransaction($profitCenterHelperData);
                    if(!$profitCenterTransaction1){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }

                    $profitCenterTransaction2 = ProfitCenterHelper::createProfitCenterTransaction($profitCenterHelperData);
                    if(!$profitCenterTransaction2){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }
                }
            }


            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinTransactionGroup",
                'action' => 'Update',
                'log_name' => "Finance Transaction Group updated successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} updated Finance Transaction Group successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            // DB::commit();
            return JsonResponser::send(false, "Finance Transaction Group updated successfully", $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new FinanceTransactionTemplate(), 'finance-transaction-template.xlsx');
    }

    public function allFinanceTransactionGroupsNotPaginated(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try{
            $allFinanceTransactionGroup = FinTransactionGroup::with('financeAccountTransactions')->get();
            if ($allFinanceTransactionGroup->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $allFinanceTransactionGroup->count() . ' Records(s) Available', $allFinanceTransactionGroup);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }

    }

    public function importTransaction(Request $request)
    {
        if(!auth()->user()->hasPermission('create.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls',
        ]);

        if ($validator->fails()) {
            return JsonResponser::send(true, 'Incorrect file format uploaded', []);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $userCompanyId = UserMgtHelper::userCompanyInstance();

        try {
            $journal_date = date('Y-m-d');
            
            //create journal entry
            $journalEntry = FinJournalEntry::create([
                'date' => $journal_date,
                'info' => 'FinanceAccountTransaction'
            ]);


            $name = $this->generateSecondId();
            
            //create transaction group
            $transactionGroup = FinTransactionGroup::create([
                'name' => $name,
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'staff_id' => $userId,
            ]);

            $mainBank = $request->bank_account_id;

            foreach ($request->financeTransactions as $key => $financeTransaction) {
                $amount = $financeTransaction['amount'];
                $date = $financeTransaction['transaction_date'];
                $profitCenterId = $financeTransaction['profit_center_id'];
                $type1 = $financeTransaction['type'] == "Deposit" ? "Expense" : "Income";
                $type2 = $financeTransaction['type'] == "Payment" ? "Income" : "Expense";

                $fromAccount = $financeTransaction['type'] == "Deposit" ? $financeTransaction['account_id'] : $mainBank;
                $toAccount = $financeTransaction['type'] == "Payment" ? $financeTransaction['account_id'] : $mainBank;

                $createTransactions = FinAccountTransaction::create([
                    'transaction_group_id' => $transactionGroup->id,
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $financeTransaction['account_id'], 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Debit" ? "Expense" : "Income", //expense, income
                    'category' => $financeTransaction['type'] == "Debit" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                $createTransactions2 = FinAccountTransaction::create([
                    'transaction_group_id' => $transactionGroup->id,
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'transaction_date' => $financeTransaction['transaction_date'],
                    'account_id' => $mainBank, 
                    'profit_center_id' => $financeTransaction['profit_center_id'],
                    'transactionID' => $financeTransaction['transactionID'],
                    'referenceID' => $financeTransaction['referenceID'],
                    'description' => $financeTransaction['description'],
                    'type' => $financeTransaction['type'] == "Debit"  ? "Income" : "Expense", //expense, income
                    'category' => $financeTransaction['type'] == "Debit" ? "Other" : "Deposit", 
                    'amount' => $financeTransaction['amount'],
                    'mode_of_payment' => $financeTransaction['mode_of_payment'],
                    'staff_id' => $userId,
                ]);

                // doubleEntry($journalEntryID, $date, $debitAccountID, $creditAccountID, $amount, $description, $reference, $profitCenter)
                $accountEntryHelperData = [
                    'journalEntryId' => $journalEntry->id, 
                    'date' => $date,
                    'fromAccount' => $fromAccount,
                    'toAccount' => $toAccount,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'amount' => $amount,
                    'financeTransactionDescription' => $financeTransaction['description'],
                    'financeTransactionreferenceID' => $financeTransaction['referenceID'], 
                    'profitCenterId' => $profitCenterId
                ];
                $accountEntries = AccountEntriesTransactionHelper::doubleEntry($accountEntryHelperData);
                if(!$accountEntries){
                    return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                }

                if($request->is_published == 1 && $profitCenterId != null){
                    $profitCenterHelperData = [
                        'profitCenterId' => $profitCenterId,
                        'amount' => $amount,
                        'journalEntryId' => $journalEntry->id,
                        'date' => $date,
                        'type1' => $type1,
                        'type2' => $type2
                    ];
                    $profitCenterTransaction1 = ProfitCenterHelper::createProfitCenterTransaction($profitCenterHelperData);
                    if(!$profitCenterTransaction1){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }

                    $profitCenterTransaction2 = ProfitCenterHelper::createProfitCenterTransaction($profitCenterHelperData);
                    if(!$profitCenterTransaction2){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 200);
                    }
                }
            }    
            
             $createJournalEntrySettings = FinJournalEntrySetting::create([
                 'journal_entry_id' => $journalEntry->id,
                 'is_recurring' => 0,
                 'reoccurring_option' => "none",
                 'reoccurring_figure' => null, //1 to any integer number
                 'reoccurring_period' => null, //days, months or years
                 'reoccurring_start_date' =>  null,
                 'reoccurring_schedule_date' => null,
                 'reoccurring_due_date' =>  null,
                 'is_draft' => $request->is_published == 1 ? 0 : 1,
                 'is_published' => $request->is_published,
                 'issued_by' => $userId,
             ]);


            // $import = new BankStatementImport;
            // Excel::import($import, $request->file);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $userInstance->id,
                'action_type' => "Models\Finance\BankStatement",
                'log_name' => "Bank Statement imported Successfully",
                'description' => "Bank Statement imported Successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            return JsonResponser::send(false, 'Bank Statement successfully uploaded', null, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), [], 500);
        }
    }
    
    private function generateSecondId()
    {
        $latestRecord = FinTransactionGroup::latest()->first(); 
        $latestId = $latestRecord ? $latestRecord->id : 0;
        $newId = 'FTG-' . str_pad($latestId + 1, 7, '0', STR_PAD_LEFT);
        return $newId;
    }

    private function validateCreateFinanceTransaction(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'financeTransactions' => 'required|array',
                'financeTransactions.*.account_id' => 'required|exists:fin_chart_of_accounts,id',
                'financeTransactions.*.profit_center_id' => 'required|exists:fin_sections,id',
                'financeTransactions.*.transactionID' => 'nullable',
                'financeTransactions.*.referenceID' => 'nullable',
                'financeTransactions.*.transactionID' => 'nullable',
                'financeTransactions.*.description' => 'nullable',
                'financeTransactions.*.type' => 'nullable',
                'financeTransactions.*.mode_of_payment' => 'nullable',
                'financeTransactions.*.amount' => 'required|numeric',

                'is_published' => 'required',
            ];
        } else {
            $rules = [
                'financeTransactions' => 'required|array',
                'financeTransactions.*.account_id' => 'required|exists:fin_chart_of_accounts,id',
                'financeTransactions.*.profit_center_id' => 'required|exists:fin_sections,id',
                'financeTransactions.*.transactionID' => 'nullable',
                'financeTransactions.*.referenceID' => 'nullable',
                'financeTransactions.*.transactionID' => 'nullable',
                'financeTransactions.*.description' => 'nullable',
                'financeTransactions.*.type' => 'nullable',
                'financeTransactions.*.mode_of_payment' => 'nullable',
                'financeTransactions.*.amount' => 'required|numeric',

                'is_published' => 'required',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    public function publishTransaction($id)
    {

        if(!auth()->user()->hasPermission('manage.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $record = FinTransactionGroup::find($id);

        if (is_null($record)) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $record->update([
                'is_published' => 1,
                'is_draft' => 0,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinTransactionGroup",
                'action' => 'Update',
                'log_name' => "Finance Transaction published successfully",
                'description' => "Finance Transaction published successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Finance Transaction published successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function saveDraft($id)
    {
        if(!auth()->user()->hasPermission('manage.financeofficer.bank.transactions')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }
        $record = FinTransactionGroup::find($id);

        if (is_null($record)) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $record->update([
                'is_published' => 0,
                'is_draft' => 1,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinTransactionGroup",
                'action' => 'Update',
                'log_name' => "Finance Transaction saved as draft successfully",
                'description' => "Finance Transaction saved as draft successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Finance Transaction saved as draft successfully!', $record, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

}