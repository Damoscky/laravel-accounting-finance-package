<?php

namespace Damoscky\AccountingFinance\Helpers;

use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Illuminate\Support\Facades\DB;

class AccountEntriesTransactionHelper
{
    
    public static function doubleEntry($accountEntryHelperData)
    {
       //type => expense
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;
       
        try {
            DB::beginTransaction();

            // create account debit entry for account
            $debitEntry = FinAccountEntry::create([
                'journal_entry_id' => $accountEntryHelperData['journalEntryId'],
                'date' => $accountEntryHelperData['date'],
                'account_id' => $accountEntryHelperData['fromAccount'],
                'company_id' => $accountEntryHelperData['company_id'],
                'amount' => $accountEntryHelperData['amount'],
                'reference' => $accountEntryHelperData['financeTransactionreferenceID'],
                'description' => $accountEntryHelperData['financeTransactionDescription'],
                'debit_amount' => $accountEntryHelperData['amount'],
                'credit_amount' => null,
                'profit_center_id' => $accountEntryHelperData['profitCenterId'],
                'staff_id' => $userId,
            ]);

            // create account credit entry for account
            $creditEntry = FinAccountEntry::create([
                'journal_entry_id' => $accountEntryHelperData['journalEntryId'],
                'date' => $accountEntryHelperData['date'],
                'account_id' => $accountEntryHelperData['toAccount'],
                'company_id' => $accountEntryHelperData['company_id'],
                'amount' => $accountEntryHelperData['amount'],
                'reference' => $accountEntryHelperData['financeTransactionreferenceID'],
                'description' => $accountEntryHelperData['financeTransactionDescription'],
                'debit_amount' => null,
                'credit_amount' => $accountEntryHelperData['amount'],
                'profit_center_id' => $accountEntryHelperData['profitCenterId'],
                'staff_id' => $userId,
            ]);
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $accountEntryHelperData['journalEntryId'],
                'action_type' => "Models\FinJournalEntry",
                'action' => 'Create',
                'log_name' => "Finance Journal Entry created successfully",
                'description' => "Finance Journal Entry transaction created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return true;
        } catch (\Throwable $th) {
            logger($th);
            return false;
        }
    }
}
