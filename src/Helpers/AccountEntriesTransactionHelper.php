<?php

namespace SbscPackage\Finance\Helpers;

use SbscPackage\Finance\Models\Accounting\FinAccountEntry;
use SbscPackage\Finance\Responser\JsonResponser;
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
                'journal_entry_id' => $accountEntryHelperData['journalEntryID'],
                'date' => $accountEntryHelperData['date'],
                'account_id' => $accountEntryHelperData['debitAccountID'],
                'amount' => $accountEntryHelperData['amount'],
                'reference' => $accountEntryHelperData['reference'],
                'description' => $accountEntryHelperData['description'],
                'debit_amount' => $accountEntryHelperData['amount'],
                'credit_amount' => null,
                'profit_center_id' => $accountEntryHelperData['profitCenterId'],
                'staff_id' => $userId,
            ]);

            // create account credit entry for account
            $creditEntry = FinAccountEntry::create([
                'journal_entry_id' => $accountEntryHelperData['journalEntryID'],
                'date' => $accountEntryHelperData['date'],
                'account_id' => $accountEntryHelperData['debitAccountID'],
                'amount' => $accountEntryHelperData['amount'],
                'reference' => $accountEntryHelperData['reference'],
                'description' => $accountEntryHelperData['description'],
                'debit_amount' => null,
                'credit_amount' => $accountEntryHelperData['amount'],
                'profit_center_id' => $accountEntryHelperData['profitCenterId'],
                'staff_id' => $userId,
            ]);
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $accountEntryHelperData['journalEntryID'],
                'action_type' => "Models\FinJournalEntry",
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
