<?php

namespace SbscPackage\Finance\Helpers;

use SbscPackage\Finance\Models\ProfitCenterTransaction;
use SbscPackage\Finance\Responser\JsonResponser;
use Illuminate\Support\Facades\DB;

class ProfitCenterHelper
{

    //all transactions
    public static function createProfitCenterTransaction($profit_center_id, $amount, $journal_entry_id, $date, $staff_id, $type)
    { 
       //type => expense, cost, sales and revenue
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        DB::beginTransaction();
        try {
            $profitCenterTransaction = ProfitCenterTransaction::create([
                    'profit_center_id' => $profit_center_id,
                    'journal_entry_id' => $journal_entry_id,
                    'type' => $type, 
                    'amount' => $amount,
                    'date' => $date,
                    'created_by' => $staff_id
            ]);
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $profitCenterTransaction->id,
                'action_type' => "Models\ProfitCenterTransaction",
                'log_name' => "Profit Center transaction created successfully",
                'description' => "Profit Center transaction created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Profit Center transaction created successfully!', $profitCenterTransaction, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }
}
