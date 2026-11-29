<?php

namespace Damoscky\AccountingFinance\Helpers;

use Damoscky\AccountingFinance\Models\ProfitCenterTransaction;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Models\ProfitCenter\FinProfitCenterTransaction;

class ProfitCenterHelper
{

    //all transactions
    public static function createProfitCenterTransaction($data)
    { 
       //type => expense, cost, sales and revenue
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        DB::beginTransaction();
        try {
            $profitCenterTransaction = FinProfitCenterTransaction::create([
                    'profit_center_id' => $data['profit_center_id'],
                    'journal_entry_id' => $data['journal_entry_id'],
                    'type' => $data['type'], 
                    'amount' => $data['amount'],
                    'date' => $data['date'],
                    'created_by' => $userId
            ]);
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $profitCenterTransaction->id,
                'action_type' => "Models\FinProfitCenterTransaction",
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
