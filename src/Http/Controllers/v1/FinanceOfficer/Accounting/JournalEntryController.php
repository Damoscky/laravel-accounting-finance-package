<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Accounting;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Exports\Accounting\JournalEntryExport;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use Illuminate\Validation\Rule;
use SbscPackage\Finance\Models\Accounting\FinAccountEntry;
use SbscPackage\Finance\Models\Accounting\FinJournalEntry;
use SbscPackage\Finance\Models\Accounting\FinJournalEntrySetting;
use SbscPackage\Finance\Models\ProfitCenter\FinProfitCenterTransaction;
use SbscPackage\Finance\Responser\JsonResponser;

class JournalEntryController extends BaseController
{

    // All Journal Entries
    public function allJournalEntries(Request $request)
    {
        $searchParams = $request->search_param;
        $oldToNewSearchParams = $request->date_old_to_new;
        $newToOldSearchParams = $request->date_new_to_old;
        $export = $request->export;

        try {
            $record = FinJournalEntry::with("accountEntries", "accountEntries.account", "accountEntries.profitCenter")
                ->when($searchParams, function ($query, $searchParams) use ($request) {
                    return $query->whereHas('accountEntries', function($query) use ($searchParams) {
                        return $query->where('credit_amount', $searchParams)
                            ->orWhere('debit_amount', $searchParams);  
                    })
                    ->orwhereHas('accountEntries.accountSubcategory', function($query) use ($searchParams) {
                        return $query->where('name', 'LIKE', '%' . $searchParams . '%')
                            ->orWhere('ref_code', 'LIKE', '%' . $searchParams . '%');  
                    });
                })->when($oldToNewSearchParams, function ($query) {
                    return $query->orderBy('id', 'ASC');
                })->when($newToOldSearchParams, function ($query) {
                    return $query->orderBy('id', 'DESC');
                })->orderBy('created_at', 'DESC')->paginate(10);

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            
            $record->each(function ($entry) {
                $entry->credit_amount_sum = $entry->accountEntries->sum('credit_amount');
                $entry->debit_amount_sum = $entry->accountEntries->sum('debit_amount');
                $entry->total_amount = $entry->credit_amount_sum + $entry->debit_amount_sum;
            });

            if ($export) {
                return Excel::download(new JournalEntryExport($record), 'journalentryreportdata.xlsx');
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function show($id)
    {
        try {
          
          $record = FinJournalEntry::with('journalEntrySettings', 'accountEntries', 'accountEntries.account', 'accountEntries.profitCenter')
            ->where('id', $id)
            ->first();

            if (is_null($record)) {
                return JsonResponser::send(true, "Record not found", null, 200);
            }
    
            $groupedAccountEntries = $record->accountEntries->groupBy('group_number');
    
            $record->accountEntries = $groupedAccountEntries;

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function createJournalFormat(Request $request)
    {
        $validate = $this->validateCreateJournal($request);
     
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $userCompanyId = UserMgtHelper::userCompanyInstance();

        DB::beginTransaction();
        try {
            //create journal entry
            $journalEntry = FinJournalEntry::create([
                'date' => $request->journal_date,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'info' => 'JournalEntry'
            ]);
 
            $totalCreditAmount = 0;
            $totalDebitAmount = 0;

            foreach ($request->accountEntries as $key => $accountEntry) {
                $profitCenter = $accountEntry['profit_center_id']; 
                $debit_amount = $accountEntry['debit_amount']; 
                $credit_amount = $accountEntry['credit_amount']; 

                $accountEntry = FinAccountEntry::create([
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'date' => $request->journal_date,
                    'account_id' => $accountEntry['account_id'],
                    'reference' => $accountEntry['reference'],
                    'description' => $accountEntry['description'],
                    'debit_amount' => $accountEntry['debit_amount'],
                    'credit_amount' => $accountEntry['credit_amount'],
                    'profit_center_id' => $accountEntry['profit_center_id'],
                    'staff_id' => $userId,
                ]);

                if($debit_amount){
                    $amount = $debit_amount;
                    $totalDebitAmount += $debit_amount;
                }else{
                    $amount = $credit_amount;
                    $totalCreditAmount += $credit_amount;
                }
    
                if($request->is_published == 1 && $profitCenter != null){
                    //Expense, Cost, Sales, Revenue (Income)
                    $profitCenterTransactionType = isset($credit_amount) ? "revenue" : "expense";

                    $profitCenterRequest = [
                        'profitCenter' => $profitCenter,
                        'amount' => $amount, 
                        'journalEntryId' => $journalEntry->id, 
                        'journalEntryDate' => $request->journal_date,
                        'userId' => $userId, 
                        'profitCenterTransactionType' => $profitCenterTransactionType
                    ];

                    $createProfitCenterTransaction = $this->createFinanceProfitCenterTransaction($profitCenterRequest);
                    if($createProfitCenterTransaction['erorr'] == true){
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 400);
                    }
                }
            }

            // Check if the credit amount is equal to the debit amount
            if ($totalCreditAmount !== $totalDebitAmount) {
                return JsonResponser::send(true, 'Credit amount is not equal to debit amount', null, 200);
            }


            $recurringOption = (int)$request->is_recurring == 1 ? $request->reoccurring_option : "none";
            if ((int)$request->is_recurring == 1 && $request->reoccurring_option === "custom") {
                $recurringOption = $request->reoccurring_figure . $request->reoccurring_period;
            }
            
           
            $createJournalEntrySettings = FinJournalEntrySetting::create([
                'journal_entry_id' => $journalEntry->id,
                'is_recurring' =>(int)$request->is_recurring == 1 ? 1 : 0,
                'reoccurring_option' => $recurringOption,
                'reoccurring_figure' => (int)$request->is_recurring == 1 && $request->reoccurring_option == 'custom' ? $request->reoccurring_figure : null, //1 to any integer number
                'reoccurring_period' => (int)$request->is_recurring == 1 && $request->reoccurring_option == 'custom' ? $request->reoccurring_period : null, //days, months or years
                'reoccurring_start_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_schedule_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_due_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_due_date : null,
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'issued_by' => $userId,
            ]);

        
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $journalEntry->id,
                'action_type' => "Models\FinAccountEntry",
                'log_name' => "Journal Entry created successfully",
                'description' => "Journal Entry created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Journal Entry created successfully!', $journalEntry, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    private function createFinanceProfitCenterTransaction($data)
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
                    'created_by' => $data['userId']
            ]);
           
            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $profitCenterTransaction->id,
                'action_type' => "Models\FinProfitCenterTransaction",
                'log_name' => "Finance Profit Center transaction created successfully",
                'description' => "Finance Profit Center transaction created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Profit Center transaction created successfully!', $profitCenterTransaction, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    private function validateCreateJournal(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'accountEntries' => 'required|array',
                'accountEntries.*.effect_account_id' => 'required|exists:finance_chart_of_accounts,id',
                'accountEntries.*.affect_account_id' => 'required|exists:finance_chart_of_accounts,id',
                'accountEntries.*.date' => 'required|date',
                'accountEntries.*.vat' => 'nullable',
                'accountEntries.*.amount' => 'required|numeric',
                'accountEntries.*.description' => 'nullable',

                'reoccurring_option' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_start_date' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_due_date' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_figure' => 'nullable',
                'reoccurring_period' => 'nullable',
                'journal_date' => 'required',
            ];
        } else {
            $rules = [
                'accountEntries' => 'required|array',
                'accountEntries.*.effect_account_id' => 'required|exists:finance_chart_of_accounts,id',
                'accountEntries.*.affect_account_id' => 'required|exists:finance_chart_of_accounts,id',
                'accountEntries.*.date' => 'required|date',
                'accountEntries.*.vat' => 'nullable',
                'accountEntries.*.amount' => 'required|numeric',
                'accountEntries.*.description' => 'nullable',
                'reoccurring_option' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_start_date' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_due_date' => Rule::requiredIf(function () use ($request) {
                    return $request->is_recurring === 1;
                }),
                'reoccurring_figure' => 'nullable',
                'reoccurring_period' => 'nullable',
                'journal_date' => 'required',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        
        $validate->after(function ($validator) use ($request) {
            foreach ($request->accountEntries as $key => $accountEntry) {
                if (!is_null($accountEntry['credit_amount']) && !is_null($accountEntry['debit_amount'])) {
                    $validator->errors()->add("accountEntries.{$key}.credit_amount", "Both credit_amount and debit_amount cannot be filled at the same time.");
                    $validator->errors()->add("accountEntries.{$key}.debit_amount", "Both credit_amount and debit_amount cannot be filled at the same time.");
                } elseif (is_null($accountEntry['credit_amount']) && is_null($accountEntry['debit_amount'])) {
                    $validator->errors()->add("accountEntries.{$key}.credit_amount", "Either credit_amount or debit_amount must be filled.");
                    $validator->errors()->add("accountEntries.{$key}.debit_amount", "Either credit_amount or debit_amount must be filled.");
                }
            }
        });
        
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }
    }

}