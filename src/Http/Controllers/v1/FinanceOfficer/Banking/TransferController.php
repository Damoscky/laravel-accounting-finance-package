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

class TransferController extends BaseController
{
    //All Transfers
    public function allAccountTransfers(Request $request)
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
        $userCompanyId = UserMgtHelper::userCompanyInstance();


        try{
            $records = FinAccountTransfer::with('fromAccount', 'toAccount', 'staff')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->whereHas('staff', function($query) use ($searchParam) {
                        return $query->where('firstname', 'LIKE', '%' . $searchParam . '%')
                            ->orWhere('lastname', 'LIKE', '%' . $searchParam . '%');
                    });
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('transferID', 'desc');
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
                })->where('company_id', $userCompanyId);
            
            if($request->export){
                $records = $records->get();

                if ($records->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                return Excel::download(new FinAccountTransfersReportExport($records), 'accounttransfersreportdata.xlsx');
            }

            $records = $records->paginate(10);

            return JsonResponser::send(false, $records->count() . ' Record(s) Available', $records);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }

    }

    //Create Transfer
    public function createTransfer(Request $request)
    {
        $validate = $this->validateTransfers($request);
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;
        $userCompanyId = UserMgtHelper::userCompanyInstance();

        DB::beginTransaction();
        try {

            $transferId = $this->generateSecondId();

            $date = date('Y-m-d');
            
            //create journal entry
            $journalEntry = FinJournalEntry::create([
                'date' => $date,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'info' => 'FinAccountTransfer'
            ]);

            $transfer = FinAccountTransfer::create([
                'journal_entry_id' =>  $journalEntry->id,
                'from_account_id' =>  $request->from_account_id,
                'to_account_id' =>  $request->to_account_id,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'transferID' => $transferId,
                'transaction_date' => $request->transaction_date,
                'amount' => $request->amount,
                'description' => $request->description,
                'referenceID' => $request->referenceID,
                'profit_center_id' => $request->profit_center_id,
                'staff_id' => $userId
            ]);


            // doubleEntry($journalEntryID, $date, $debitAccountID, $creditAccountID, $key, $amount, $description, $reference, $profitCenter)
            $accountEntryHelperData = [
                'journalEntryId' => $journalEntry->id, 
                'date' => $request->transaction_date,
                'fromAccount' => $request->from_account_id,
                'toAccount' => $request->to_account_id,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'amount' => $request->amount,
                'financeTransactionDescription' => $request->description,
                'financeTransactionreferenceID' => $request->referenceID, 
                'profitCenterId' => $request->profit_center_id
            ];

            
            $accountEntries = AccountEntriesTransactionHelper::doubleEntry($accountEntryHelperData);

            if(!$accountEntries){
                return JsonResponser::send(true, "Error recording Financial Profit Center Transaction.", null, 200);
            }
            
            $createJournalEntrySettings = FinJournalEntrySetting::create([
                'journal_entry_id' => $journalEntry->id,
                'is_recurring' => 0,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'reoccurring_option' => "none",
                'reoccurring_figure' => null, //1 to any integer number
                'reoccurring_period' => null, //days, months or years
                'reoccurring_start_date' =>  null,
                'reoccurring_schedule_date' => null,
                'reoccurring_due_date' =>  null,
                'is_draft' => 0,
                'is_published' => 1,
                'issued_by' => $userId,
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $transfer->id,
                'action_type' => "Models\FinAccountTransfer",
                'action' => 'Create',
                'log_name' => "Finance Account Transfer created successfully",
                'description' => "Finance Account Transfer created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Finance Account Transfer created successfully!', $transfer, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    //View Transfer
    public function show($id)
    {
        try {
            $record = FinAccountTransfer::with('fromAccount', 'toAccount', 'staff')->find($id);
            if (is_null($record)) {
                return JsonResponser::send(true, 'Record Not Found', null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successully!', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    //Update Transfer Record
    public function updateTransfer(Request $request, $id)
    {
        $validate = $this->validateTransfers($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, "Internal server error", $validate->errors()->all());
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $record = FinAccountTransfer::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            DB::beginTransaction();

        $record->update([
            'from_account_id' =>  $request->from_account_id,
            'to_account_id' =>  $request->to_account_id,
            'transaction_date' => $request->transaction_date,
            'amount' => $request->amount,
            'description' => $request->description,
            'referenceID' => $request->referenceID,
            'profit_center_id' => $request->profit_center_id,
            'staff_id' => $userId
        ]);

            //Get journal entry info so as to delete all account entries with that info
            $getJournalEntryInfo = FinJournalEntry::where("id", $record->journal_entry_id)->first();
            $accountEntries = FinAccountEntry::where("journal_entry_id", $getJournalEntryInfo->id)->get();
            $accountEntries->each(function ($entry) {
                $entry->delete();
            });

            // doubleEntry($journalEntryID, $date, $debitAccountID, $creditAccountID, $key, $amount, $description, $reference, $profitCenter)
            $accountEntryHelperData = [
            'journalEntryId' => $getJournalEntryInfo->id, 
            'date' => $request->transaction_date,
            'fromAccount' => $request->from_account_id,
            'toAccount' => $request->to_account_id,
            'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
            'amount' => $request->amount,
            'financeTransactionDescription' => $request->description,
            'financeTransactionreferenceID' => $request->referenceID, 
            'profitCenterId' => $request->profit_center_id
        ];

        $accountEntries = AccountEntriesTransactionHelper::doubleEntry($accountEntryHelperData);
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinAccountTransfer",
                "action" => "Update",
                'log_name' => "Finance Account Transfer updated successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} updated Account Transfer successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Finance Account Transfer updated successfully", $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
     

    //Delete Transfer
    public function deleteTransfer($id)
    {
        try {
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;
     
            $record = FinAccountTransfer::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            $journalEntryID = $record->journal_entry_id;


            $getJournalEntryInfo = FinJournalEntry::find($journalEntryID);
            $getJournalEntryInfo->journalEntrySettings()->delete(); // Delete associated Entry Settings
            $getJournalEntryInfo->accountEntries()->delete(); // Delete associated accountEntries

            $getJournalEntryInfo->profitCenterTransaction()->delete(); // Delete associated profit center records
            $getJournalEntryInfo->delete(); // delete the JournalEntry itself
            $record->delete();

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinAccountTransfer",
                "action" => "Delete",
                'log_name' => "Finance Account Transfer deleted successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Account Transfer successfully",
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

    private function validateTransfers(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'from_account_id' => 'required',
                'to_account_id' => 'required',
                'transaction_date' => 'required',
                'referenceID' => 'nullable',
                'amount' => 'required',
                'description' => 'nullable',
            ];
        } else {
            $rules = [
                'from_account_id' => 'required',
                'to_account_id' => 'required',
                'transaction_date' => 'required',
                'referenceID' => 'nullable',
                'amount' => 'required',
                'description' => 'nullable',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    function generateSecondId()
    {
        $latestRecord = FinAccountTransfer::latest()->first(); 
        $latestId = $latestRecord ? $latestRecord->id : 0;
        $newId = 'TRANS-' . str_pad($latestId + 1, 7, '0', STR_PAD_LEFT);
        return $newId;
    }
}