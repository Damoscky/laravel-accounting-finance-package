<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Banking\FinAccountTransfersReportExport;
use Damoscky\AccountingFinance\Helpers\AccountEntriesTransactionHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Interfaces\FinAccountSubCategoryInterface;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntrySetting;
use Damoscky\AccountingFinance\Models\Banking\FinAccountTransfer;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Models\Banking\FinAccountTransaction;

use Damoscky\AccountingFinance\Models\Banking\FinBankStatement;
use Damoscky\AccountingFinance\Models\Banking\FinReconciliationTransactionModuleDiscrepancy;
use Damoscky\AccountingFinance\Models\Banking\FinReconciliationBankStatementDiscrepancy;
use Damoscky\AccountingFinance\Models\Banking\FinReconciliationMain;
use Damoscky\AccountingFinance\Models\Banking\FinReconciliationReconciled;


class AccountReconciliationController extends BaseController
{
    public function dashboardStats(Request $request)
    {
        try {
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

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

    
            $allReconciliation = FinReconciliationMain::where('created_at', '>=', $carbonDateFilter)->count();
            $allReconciliationsByMe = FinReconciliationMain::where("staff_id", $userId)->where('created_at', '>=', $carbonDateFilter)->count();
            $allTReconciliationByOthers = FinReconciliationMain::where("staff_id", '!=', $userId)->where('created_at', '>=', $carbonDateFilter)->count();
          


            $data = [
                'allReconciliation' => $allReconciliation,
                'allReconciliationsByMe' => $allReconciliationsByMe,
                'allTReconciliationByOthers' => $allTReconciliationByOthers,
                
            ];

            return JsonResponser::send(false, 'Record(s) found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }


    public function allAccountReconciliation(Request $request)
    {
        $searchParam = $request->search_param;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $dateFilter = $request->date_filter;
        $transfersByMe = $request->record_by_me;
        $transfersByOthers = $request->record_by_others;
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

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


        try{
            $allReconciliation = FinReconciliationMain::with(['reconciled', 'bankTransaction'])
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('reconciliationID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhereHas('bankTransaction', function($query) use ($searchParam) {
                            return $query->where('referenceID', 'LIKE', '%' . $searchParam . '%');
                        });
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('reconciliationID', 'asc');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('created_at', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('created_at', 'desc');
                })
                ->when($transfersByMe, function ($query) use ($userId){
                    return $query->where("staff_id", $userId);
                })
                ->when($transfersByOthers, function ($query) use ($userId){
                    return $query->where("staff_id", '!=', $userId);
                })
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->orderBy("created_at", "DESC")
                ->paginate(10);

                if ($allReconciliation->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }
            
            return JsonResponser::send(false, $allReconciliation->count() . ' Record(s) Available', $allReconciliation);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allBankStatements(Request $request)
    {
        $searchParam = $request->search_param;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $dateFilter = $request->date_filter;
        $transfersByMe = $request->transfers_by_me;
        $transfersByOthers = $request->trransfers_by_others;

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


        try{
            $allReconciliation = FinBankStatement::with('staff')
                ->whereHas('staff', function($query) use ($searchParam) {
                    return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                    ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('created_at', 'desc');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->when($transfersByMe, function ($query) use ($userId){
                    return $query->where("staff_id", $userId);
                })
                ->when($transfersByOthers, function ($query) use ($userId){
                    return $query->where("staff_id", '!=', $userId);
                })
                ->paginate(10);

                if ($allReconciliation->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }
            
            return JsonResponser::send(false, $allReconciliation->count() . ' Record(s) Available', $allReconciliation);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getDownload()
    {
        return Excel::download(new BankStatementTemplate(), 'bank-statement-template.xlsx');
    }

    public function uploadBankStatement(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls',
        ]);

        if ($validator->fails()) {
            return JsonResponser::send(true, 'Incorrect file format uploaded', []);
        }

        $currentUserInstance = auth()->user();

        try {
            DB::beginTransaction();
            $import = new BankStatementImport;
            Excel::import($import, $request->file);

            $dataToLog = [
                'causer_id' => auth()->user()->id,
                'action_id' => auth()->user()->id,
                'action_type' => "Models\Finance\FinBankStatement",
                'log_name' => "Bank Statement imported Successfully",
                'description' => "Bank Statement imported Successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bank Statement successfully uploaded', null, 200);
        } catch (\Throwable $error) {
            DB::rollback();
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), [], 500);
        }
    }


    public function downloadReconciliationReport($id)
    {

        $singleReconciliation = FinReconciliationMain::with(['reconciled', 'bankTransaction', 'accountingTransaction', 'staff'])->find($id);

        if(is_null($singleReconciliation))
        {
            return JsonResponser::send(true, "Record not found.", null, 200);
        }

        $pdf = Pdf::loadView('purchaseinvoice.account_reconciliation', ['reconciliation' => $singleReconciliation]);

        $filename = 'account_reconciliation.pdf';

        return $pdf->download($filename);
    }
    



    public function reconcileBankStatement(Request $request)
    {
        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
    
    
        $bankStatementEntries = FinBankStatement::whereBetween(DB::raw('DATE(transaction_date)'), [$startDate, $endDate])->get();
        $bankingModuleEntries = FinAccountTransaction::whereBetween(DB::raw('DATE(transaction_date)'), [$startDate, $endDate])->get();
    
        $reconciledEntries = [];
        $discrepancies = [];
        $noDualReflectionEntries = [];
        $discrepancyTransactions = [];
    
        foreach ($bankStatementEntries as $bankStatementEntry) {
            $type = ($bankStatementEntry->withdrawals > 0.00) ? 'Expense' : 'Income';
            $amount = ($bankStatementEntry->withdrawals !== 0.00) ? $bankStatementEntry->withdrawals : $bankStatementEntry->lodgments;
            
            $bankDate = $bankStatementEntry->transaction_date;

            // Find matching banking module entries based on transaction date, reference number, and amount
            $matchingEntries = $bankingModuleEntries
                ->where('type', $type)
                ->where('amount', $amount)
                ->where('transaction_date', $bankDate)
                ->where('referenceID', $bankStatementEntry->referenceID);
    
            // Count the number of matches for each bank statement entry
            $matchCount = $matchingEntries->count();
    
            if ($matchCount === 1) {
                // If only one match is found, it's a normal reconciliation
                $matchingEntry = $matchingEntries->first();
                $reconciledEntries[] = [
                    'bank_statement_entry' => $bankStatementEntry,
                    'finance_account_transaction' => $matchingEntry,
                ];
            } elseif ($matchCount > 1) {
                // If multiple matches are found, it's a dual reflection
                $dualReflections = $matchingEntries->all();
                $dualReflectionEntries[] = [
                    'bank_statement_entry' => $bankStatementEntry,
                    'finance_account_transactions' => $dualReflections,
                ];
            } else {
                // No match found, it's a discrepancy
                $discrepancies[] = [
                    'bank_statement_entry' => $bankStatementEntry,
                    'finance_account_transaction' => null,
                ];
    
                // No dual reflection, add to the list
                $noDualReflectionEntries[] = $bankStatementEntry;
                $discrepancyTransactions = $bankingModuleEntries->whereNotIn('id', $matchingEntries->pluck('id'));
            }

        }
    
        $reconciledEntriesCount = count($reconciledEntries);
        $discrepanciesCount = count($discrepancies);
        $noDualReflectionEntriesCount = count($noDualReflectionEntries);
        $withdrawalsCount = $bankStatementEntries->where('withdrawals', '>', 0)->count();
        $withdrawalsAmountSum = $bankStatementEntries->where('withdrawals', '>', 0)->sum("withdrawals");
    
        $lodgmentsCount = $bankStatementEntries->where('lodgments', '>', 0)->count();
        $lodgmentsAmountSum = $bankStatementEntries->where('lodgments', '>', 0)->sum("lodgments");
    
        $incomeCount = $bankingModuleEntries->where('type', 'Income')->count();
        $incomeSumAmount = $bankingModuleEntries->where('type', 'Income')->sum("amount");
    
        $expenseCount = $bankingModuleEntries->where('type', 'Expense')->count();
        $expenseSumAmount = $bankingModuleEntries->where('type', 'Expense')->sum("amount");
            
        $data = [
            'reconciledEntries' => $reconciledEntries,
            'discrepancies' => $discrepancies,
            'reconciledEntriesCount' => $reconciledEntriesCount,
            'discrepanciesCount' => $discrepanciesCount,
            'bankstatementWithdrawalsCount' => $withdrawalsCount,
            'bankstatementWithdrawalsAmountSum' => $withdrawalsAmountSum,
            'bankstatementLodgmentsCount' => $lodgmentsCount,
            'bankstatementLodgmentsAmountSum' => $lodgmentsAmountSum,
            'bankTransactionIncomeCount' => $incomeCount,
            'bankTransactionIncomeSumAmount' => $incomeSumAmount,
            'bankTransactionExpenseCount' => $expenseCount,
            'bankTransactionExpenseSumAmount' => $expenseSumAmount,
            'differenceCreditAmount' => abs($incomeSumAmount - $lodgmentsAmountSum),
            'differenceDebitAmount' => abs($expenseSumAmount - $withdrawalsAmountSum),
            'noDualReflectionEntries' => $noDualReflectionEntries,
            'noDualReflectionEntriesCount' => $noDualReflectionEntriesCount,
            'discrepancyTransactions' => $discrepancyTransactions,
        ];

        $name = UniqueIDHelper::generateReconciliationMainId();        //$this->generateSecondId();
        $userId = UserMgtHelper::userInstance()->id;

        $mainReconciliation = FinReconciliationMain::create([
            'reconciliationID' => $name,
            'reconciledEntriesCount' => $reconciledEntriesCount,
            'discrepanciesCount' => $discrepanciesCount,
            'bankstatementWithdrawalsCount' => $withdrawalsCount,
            'bankstatementWithdrawalsAmountSum' => $withdrawalsAmountSum,
            'bankstatementLodgmentsCount' => $lodgmentsCount,
            'bankstatementLodgmentsAmountSum' => $lodgmentsAmountSum,
            'bankTransactionIncomeCount' => $incomeCount,
            'bankTransactionIncomeSumAmount' => $incomeSumAmount,
            'bankTransactionExpenseCount' => $expenseCount,
            'bankTransactionExpenseSumAmount' => $expenseSumAmount,
            'differenceCreditAmount' => abs($incomeSumAmount - $lodgmentsAmountSum),
            'differenceDebitAmount' => abs($expenseSumAmount - $withdrawalsAmountSum),
            'noDualReflectionEntriesCount' => $noDualReflectionEntriesCount,
            'staff_id' => $userId,
        ]);

        foreach ($reconciledEntries as $reconciledEntry) {
            FinReconciliationReconciled::create([
                'reconciliation_id' => $mainReconciliation->id,
                'bank_transaction_id' => $reconciledEntry['bank_statement_entry']->id,
                'transaction_date' => $reconciledEntry['bank_statement_entry']->transaction_date,
                'reference_id' => $reconciledEntry['bank_statement_entry']->referenceID,
                'withdrawals' => $reconciledEntry['bank_statement_entry']->withdrawals,
                'lodgments' => $reconciledEntry['bank_statement_entry']->lodgments,
                'value_date' => $reconciledEntry['bank_statement_entry']->value_date,
                
                'account_transaction_id' => $reconciledEntry['finance_account_transaction']->id,
                'account_id' => $reconciledEntry['finance_account_transaction']->account_id,
                'profit_center_id' => $reconciledEntry['finance_account_transaction']->profit_center_id,
                'type' => $reconciledEntry['finance_account_transaction']->type,
            ]);
        }
        // return $discrepancies;
        foreach ($discrepancyTransactions as $transactionModulediscrepancy) {
            FinReconciliationTransactionModuleDiscrepancy::create([
                'reconciliation_id' => $mainReconciliation->id,
                'transaction_id' => $transactionModulediscrepancy['id'],
                'transaction_date' => $transactionModulediscrepancy['transaction_date'],
                'reference_id' => $transactionModulediscrepancy['referenceID'],
                'type' => $transactionModulediscrepancy['type'],
                'amount' => $transactionModulediscrepancy['amount'],
            ]);
        }

        foreach ($discrepancies as $bankstatementdiscrepancy) {
            FinReconciliationBankStatementDiscrepancy::create([
                'reconciliation_id' => $mainReconciliation->id,
                'transaction_id' => $bankstatementdiscrepancy['bank_statement_entry']->id,
                'transaction_date' => $bankstatementdiscrepancy['bank_statement_entry']->transaction_date,
                'reference_id' => $bankstatementdiscrepancy['bank_statement_entry']->referenceID,
                'withdrawals' => $bankstatementdiscrepancy['bank_statement_entry']->withdrawals,
                'lodgments' => $bankstatementdiscrepancy['bank_statement_entry']->lodgments,
                'value_date' => $bankstatementdiscrepancy['bank_statement_entry']->value_date,
            ]);
        }
            
        return JsonResponser::send(false, 'Record(s) processed successfully!', $data, 200);
    }

    public function singleReconcilaition($id)
    {
        try {
            $record = FinReconciliationMain::with(['reconciled', 'bankTransaction', 'accountingTransaction', 'staff'])->find($id);

            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 400);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}