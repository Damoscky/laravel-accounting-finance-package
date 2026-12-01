<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Accounting;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Accounting\JournalEntryExport;
use Damoscky\AccountingFinance\Exports\Accounting\JournalEntryTemplate;
use Damoscky\AccountingFinance\Imports\JournalEntryImportGroup;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Illuminate\Validation\Rule;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntrySetting;
use Damoscky\AccountingFinance\Models\ProfitCenter\FinProfitCenterTransaction;
use Damoscky\AccountingFinance\Responser\JsonResponser;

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
            $record = FinJournalEntry::with("journalEntrySettings", "accountEntries") //"accountEntries.account", "accountEntries.profitCenter"
                ->when($searchParams, function ($query, $searchParams) {
                    return $query->whereHas('accountEntries', function ($query) use ($searchParams) {
                        return $query->where('credit_amount', $searchParams)
                            ->orWhere('debit_amount', $searchParams);
                    })
                        ->orwhereHas('accountEntries.accountSubcategory', function ($query) use ($searchParams) {
                            return $query->where('name', 'LIKE', '%' . $searchParams . '%')
                                ->orWhere('ref_code', 'LIKE', '%' . $searchParams . '%');
                        });
                })->when($oldToNewSearchParams, function ($query) {
                    return $query->orderBy('id', 'ASC');
                })->when($newToOldSearchParams, function ($query) {
                    return $query->orderBy('id', 'DESC');
                })
                ->where('info', 'JournalEntry',)
                ->orderBy('created_at', 'DESC')
                ->paginate(10);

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

    // All Journal Entries
    public function allAccountEntries(Request $request)
    {
        $searchParams = $request->search_param;
        $oldToNewSearchParams = $request->date_old_to_new;
        $newToOldSearchParams = $request->date_new_to_old;
        $export = $request->export;

        try {
            $record = FinAccountEntry::with("account", "profitCenter")
                ->when($searchParams, function ($query, $searchParams) use ($request) {
                    return $query->whereHas('account', function ($query) use ($searchParams) {
                        return $query->where('reference_code', $searchParams);
                    })
                        ->orwhereHas('accountSubcategory', function ($query) use ($searchParams) {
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
                $entry->credit_amount = $entry->sum('credit_amount');
                $entry->debit_amount = $entry->sum('debit_amount');
                $entry->total_amount = $entry->credit_amount + $entry->debit_amount;
            });


            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function show($id)
    {
        try {

            $record = FinJournalEntry::with('journalEntrySettings', 'accountEntries.account', 'accountEntries.profitCenter')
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

    public function createJournalEntry(Request $request)
    {
        $validate = $this->validateCreateJournalRequest($request);

        // if ($validationResult instanceof \Illuminate\Http\JsonResponse) {
        //     return $validationResult;
        // }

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
                    'type' => $credit_amount > 0 ? "revenue" : "expense",
                    'account_id' => $accountEntry['account_id'],
                    'reference' => $accountEntry['reference'],
                    'description' => $accountEntry['description'],
                    'debit_amount' => $accountEntry['debit_amount'],
                    'credit_amount' => $accountEntry['credit_amount'],
                    'profit_center_id' => $accountEntry['profit_center_id'],
                    'staff_id' => $userId,
                ]);

                if ($debit_amount) {
                    $amount = $debit_amount;
                    $totalDebitAmount += $debit_amount;
                } else {
                    $amount = $credit_amount;
                    $totalCreditAmount += $credit_amount;
                }

                if ($request->is_published == 1 && $profitCenter != null) {
                    //Expense, Cost, Sales, Revenue (Income)
                    $profitCenterTransactionType = $credit_amount > 0 ? "revenue" : "expense";

                    $profitCenterRequest = [
                        'profitCenterId' => $profitCenter,
                        'amount' => $amount,
                        'journalEntryId' => $journalEntry->id,
                        'accountId' => $accountEntry->account_id,
                        'companyId' => isset($userCompanyId) ? $userCompanyId : 1,
                        'journalEntryDate' => $request->journal_date,
                        'userId' => $userId,
                        'profitCenterTransactionType' => $profitCenterTransactionType
                    ];

                    $createProfitCenterTransaction = $this->createFinanceProfitCenterTransaction($profitCenterRequest);
                    if (!$createProfitCenterTransaction) {
                        return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 400);
                    }
                }
            }

            // Check if the credit amount is equal to the debit amount
            if ($totalCreditAmount !== $totalDebitAmount) {
                return JsonResponser::send(true, 'Credit amount is not equal to debit amount', null, 200);
            }


            $recurringOption = (int)$request->is_recurring == 1 ? $request->reoccurring_option : "none";
            // if ((int)$request->is_recurring == 1 && $request->reoccurring_option === "custom") {
            //     $recurringOption = $request->reoccurring_figure . $request->reoccurring_period;
            // }


            $createJournalEntrySettings = FinJournalEntrySetting::create([
                'journal_entry_id' => $journalEntry->id,
                'is_recurring' => (int)$request->is_recurring == 1 ? 1 : 0,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'reoccurring_option' => $recurringOption,
                'reoccurring_figure' => (int)$request->is_recurring == 1 ? $request->reoccurring_figure : null, //1 to any integer number
                'reoccurring_period' => (int)$request->is_recurring == 1 ? $request->reoccurring_period : null, //days, months or years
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
                'action' => 'Create',
                'log_name' => "Journal Entry created successfully",
                'description' => "Journal Entry created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Journal Entry created successfully!', $journalEntry, 200);
        } catch (\Throwable $th) {
            DB::rollback();
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    public function updateJournalEntry(Request $request, $journal_entry_id)
    {

        $validate = $this->validateCreateJournalRequest($request);

        // $validationResult = $this->validateCreateJournalRequest($request);

        // if ($validationResult instanceof \Illuminate\Http\JsonResponse) {
        //     return $validationResult;
        // }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        DB::beginTransaction();
        try {
            $journalEntry = FinJournalEntry::where("id", $journal_entry_id)->first();
            if (is_null($journalEntry)) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            //delete all account entries for that journal
            $accountEntries = FinAccountEntry::where("journal_entry_id", $journal_entry_id)->get();
            if ($accountEntries->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            if ($accountEntries->isNotEmpty()) {
                // If records are found, delete them
                $accountEntries->delete();
            }

            $totalCreditAmount = 0;
            $totalDebitAmount = 0;

            foreach ($request->accountEntries as $key => $accountEntry) {
                $profitCenter = $accountEntry['profit_center_id'];
                $debit_amount = $accountEntry['debit_amount'];
                $credit_amount = $accountEntry['credit_amount'];

                $accountEntry = FinAccountEntry::create([
                    'journal_entry_id' => $journalEntry->id,
                    'date' => $request->journal_date,
                    'account_id' => $accountEntry['account_id'],
                    'reference' => $accountEntry['reference'],
                    'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                    'description' => $accountEntry['description'],
                    'debit_amount' => $accountEntry['debit_amount'],
                    'credit_amount' => $accountEntry['credit_amount'],
                    'profit_center_id' => $accountEntry['profit_center_id'],
                    'staff_id' => $userId,
                ]);

                if ($debit_amount) {
                    $amount = $debit_amount;
                    $totalDebitAmount += $debit_amount;
                } else {
                    $amount = $credit_amount;
                    $totalCreditAmount += $credit_amount;
                }

                if ($request->is_published == 1 && $profitCenter != null) {
                    //Expense, Cost, Sales, Revenue
                    $profitCenterTransactionType = $credit_amount > 0 ? "revenue" : "expense";
                    $profitCenterRequest = [
                        'profitCenterId' => $profitCenter,
                        'accountId' => $accountEntry->account_id,
                        'companyId' => isset($userCompanyId) ? $userCompanyId : 1,
                        'amount' => $amount,
                        'journalEntryId' => $journalEntry->id,
                        'journalEntryDate' => $request->journal_date,
                        'userId' => $userId,
                        'profitCenterTransactionType' => $profitCenterTransactionType
                    ];
                    // $updateProfitCenterTransaction = $this->createFinanceProfitCenterTransaction($profitCenterRequest);

                    // if (!$updateProfitCenterTransaction) {
                    //     return JsonResponser::send(true, "Error recording Profit Center Transaction.", null, 400);
                    // }
                }
            }

            // Check if the credit amount is equal to the debit amount
            if ($totalCreditAmount !== $totalDebitAmount) {
                return JsonResponser::send(true, 'Credit amount is not equal to debit amount', null, 200);
            }

            $journalSettings = FinJournalEntrySetting::where("journal_entry_id", $journal_entry_id)->first();
            if ($journalSettings) {
                $journalSettings->each(function ($journalSetting) {
                    $journalSetting->delete();
                });
            }


            $recurringOption = (int)$request->is_recurring == 1 ? $request->reoccurring_option : "none";
            // if ((int)$request->is_recurring == 1 && $request->reoccurring_option === "custom") {
            //     $recurringOption = $request->reoccurring_figure . $request->reoccurring_period;
            // }


            $createJournalEntrySettings = FinJournalEntrySetting::create([
                'journal_entry_id' => $journalEntry->id,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'is_recurring' => (int)$request->is_recurring == 1 ? 1 : 0,
                'reoccurring_option' => $recurringOption,
                'reoccurring_figure' => (int)$request->is_recurring == 1 ? $request->reoccurring_figure : null, //1 to any integer number
                'reoccurring_period' => (int)$request->is_recurring == 1 ? $request->reoccurring_period : null, //days, months or years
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
                'action_type' => "Models\FinJournalEntry",
                'action' => 'Update',
                'log_name' => "Financial Journal Entry updated successfully",
                'description' => "Financial Journal Entry updated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Journal Entry updated successfully!', $journalEntry, 200);
        } catch (\Throwable $th) {
            DB::rollback();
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
                'profit_center_id' => $data['profitCenterId'],
                'journal_entry_id' => $data['journalEntryId'],
                'type' => $data['profitCenterTransactionType'],
                'amount' => $data['amount'],
                'date' => $data['journalEntryDate'],
                'account_id' => $data['accountId'],
                'company_id' => $data['companyId'],
                'created_by' => $data['userId']
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $profitCenterTransaction->id,
                'action_type' => "Models\FinProfitCenterTransaction",
                'action' => 'Create',
                'log_name' => "Finance Profit Center transaction created successfully",
                'description' => "Finance Profit Center transaction created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return true;
        } catch (\Throwable $th) {
            DB::rollback();
            logger($th);
            return false;
        }
    }

    private function validateCreateJournalRequest(Request $request)
    {
        $rules = [
            'accountEntries' => 'required|array',
            'accountEntries.*.account_id' => 'required|exists:fin_chart_of_accounts,id',
            'accountEntries.*.description' => 'nullable',
            'accountEntries.*.profit_center_id' => 'nullable',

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

        $messages = [
            'accountEntries.required' => 'At least one account entry is required.',
            'accountEntries.array' => 'The account entries must be an array.',
            'accountEntries.*.account_id.required' => 'The account ID is required for all entries.',
            'accountEntries.*.account_id.exists' => 'The selected account ID is invalid.',
            'reoccurring_option.required' => 'The reoccurring option is required when is_recurring is 1.',
            'reoccurring_start_date.required' => 'The reoccurring start date is required when is_recurring is 1.',
            'reoccurring_due_date.required' => 'The reoccurring due date is required when is_recurring is 1.',
            'journal_date.required' => 'The journal date is required.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request) {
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

        if ($validator->fails()) {
            return JsonResponser::send(true, $validator->errors()->first(), $validator->errors()->all(), 400);
        }
    }

    public function deleteJournalEntry($journal_entry_id)
    {
        try {
            DB::beginTransaction();

            $record = FinJournalEntry::where('id', $journal_entry_id)->first();
            if (is_null($record)) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            //delete all account entries for that journal
            $accountEntries = FinAccountEntry::where("journal_entry_id", $record->id)->get();
            if ($accountEntries->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $accountEntries->each(function ($accountEntry) {
                $accountEntry->delete();
            });

            //delete any settings
            $journalSettings = FinJournalEntrySetting::where("journal_entry_id", $record->id)->first();
            if (!is_null($journalSettings)) {
                $journalSettings->delete();
            }

            //delete profit center record
            $deleteProfit = $record->profitCenterTransaction()->delete(); //delete profit center transactions


            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->delete();

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinJournalEntry",
                'action' => 'Delete',
                'log_name' => "Journal Entry deleted successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Journal Entry successfully",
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

    public function deleteAccountEntry($account_entry_id)
    {
        try {
            DB::beginTransaction();

            $record = FinAccountEntry::where('id', $account_entry_id)->first();
            if (is_null($record)) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->delete();

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinAccountEntry",
                'action' => 'Delete',
                'log_name' => "Account Entry deleted successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Account Entry successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Account entry deleted successfully", [], 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function publishJournalEntry(Request $request, $journal_entry_id)
    {
        $record = FinJournalEntrySetting::where('journal_entry_id', $journal_entry_id)->first();

        if (is_null($record)) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $recurringOption = (int)$request->is_recurring == 1 ? $request->reoccurring_option : "none";
            // if ((int)$request->is_recurring == 1) {
            //     $recurringOption = $request->reoccurring_figure . $request->reoccurring_period;
            // }

            $record->update([
                'is_published' => 1,
                'is_draft' => 0,

                'is_recurring' => (int)$request->is_recurring == 1 ? 1 : 0,
                'reoccurring_option' => $recurringOption,
                'reoccurring_figure' => (int)$request->is_recurring == 1 ? $request->reoccurring_figure : null, //1 to any integer number
                'reoccurring_period' => (int)$request->is_recurring == 1 ? $request->reoccurring_period : null, //days, months or years
                'reoccurring_start_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_schedule_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_due_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_due_date : null,
                'issued_by' => $userId,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinJournalEntry",
                'action' => 'Update',
                'log_name' => "Journal Entry published successfully",
                'description' => "Journal Entry published successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Journal Entry published successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function saveDraft(Request $request, $journal_entry_id)
    {
        $record = FinJournalEntrySetting::where('journal_entry_id', $journal_entry_id)->first();

        if (!$record) {
            return JsonResponser::send(true, 'Record Not Found', null, 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();


            $recurringOption = (int)$request->is_recurring == 1 ? $request->reoccurring_option : "none";
            // if ((int)$request->is_recurring == 1 && $request->reoccurring_option === "custom") {
            //     $recurringOption = $request->reoccurring_figure . $request->reoccurring_period;
            // }

            $record->update([
                'is_published' => 0,
                'is_draft' => 1,

                'is_recurring' => (int)$request->is_recurring == 1 ? 1 : 0,
                'reoccurring_option' => $recurringOption,
                'reoccurring_figure' => (int)$request->is_recurring == 1 ? $request->reoccurring_figure : null, //1 to any integer number
                'reoccurring_period' => (int)$request->is_recurring == 1 ? $request->reoccurring_period : null, //days, months or years
                'reoccurring_start_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_schedule_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_start_date : null,
                'reoccurring_due_date' => (int)$request->is_recurring == 1 ? $request->reoccurring_due_date : null,
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'issued_by' => $userId,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinJournalEntry",
                'action' => 'Update',
                'log_name' => "Journal Entry saved as draft successfully",
                'description' => "Journal Entry saved as draft successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Journal Entry saved as draft successfully!', $record, 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getDownload()
    {
        return Excel::download(new JournalEntryTemplate(), 'journalentrytemplate.xlsx');
    }

    public function importJournalEntry(Request $request)
    {
        try {
            // Validate the uploaded file
            $validator = Validator::make($request->all(), [
                'file' => 'required|mimes:xlsx,xls',
            ]);
    
            if ($validator->fails()) {
                return JsonResponser::send(true, 'Incorrect file format uploaded', null, 422);
            }

            DB::beginTransaction();

            $currentUserInstance = auth()->user();
            $userCompanyId = UserMgtHelper::userCompanyInstance();

            $import = new JournalEntryImportGroup();
            Excel::import($import, $request->file('file'));

            if (!empty($import->getErrors())) {
                DB::rollBack();
                $firstError = $import->getErrors()[0];
                return JsonResponser::send(true, "An error occurred: $firstError", $import->getErrors(), 422);
            }

            $groupedEntries = $import->getGroupedEntries();

            // Process each group of entries
            foreach ($groupedEntries as $reference => $entries) {
                // Initialize variables to hold totals for validation
                $totalCredit = 0;
                $totalDebit = 0;

                // First, calculate total debit and credit for the group to validate balance
                foreach ($entries as $entry) {
                    $totalDebit += $entry['debit_amount'] ?? 0;
                    $totalCredit += $entry['credit_amount'] ?? 0;
                }

                // Check if totals match, continue to next group if not
                if ($totalCredit !== $totalDebit) {
                    $import->errors[] = "Mismatch in total debit and credit amounts for reference $reference. Total Debit - $totalDebit, Total Credit - $totalCredit";
                    continue; // Skip this group due to mismatch
                }

                // All checks passed, proceed with database writes

                // Create a new journal entry for this group
                $journalEntry = new FinJournalEntry([
                    'date' => now(), // You need to decide how to get the date for the journal entry
                    'info' => 'JournalEntry',
                    'company_id' => $userCompanyId,
                    'staff_id' => $currentUserInstance->id
                ]);
                $journalEntry->save();

                // Create account entries for each row in this group
                foreach ($entries as $row) {
                    // Retrieve or validate related records as needed, e.g., chart of account, profit center
                    $chartOfAccount = FinChartOfAccount::where('account_number', $row['account_number'])->first();
                    if (!$chartOfAccount) {
                        $import->errors[] = "Account number {$row['account_number']} not found.";
                        continue; // Skip this row
                    }

                    $profitCenter = FinSection::where('name', $row['profit_center_id'])->first();
                    if (!$profitCenter) {
                        $import->errors[] = "Profit center ID {$row['profit_center_id']} not found.";
                        continue; // Skip this row
                    }

                    // Proceed to create the account entry
                    $accountEntry = new FinAccountEntry([
                        'journal_entry_id' => $journalEntry->id,
                        'company_id' => $userCompanyId,
                        'date' => now(), 
                        'account_id' => $chartOfAccount->id, 
                        'profit_center_id' => $profitCenter->id,
                        'reference' => $row['reference'],
                        'description' => $row['description'],
                        'debit_amount' => $row['debit_amount'] ?? 0,
                        'credit_amount' => $row['credit_amount'] ?? 0,
                        'staff_id' => $currentUserInstance->id
                    ]);
                    $accountEntry->save();
                }

                $createJournalEntrySettings = FinJournalEntrySetting::create([
                    'journal_entry_id' => $journalEntry->id,
                    'company_id' => $userCompanyId,
                    'is_recurring' => 0,
                    'reoccurring_option' => "none",
                    'reoccurring_figure' => null, //1 to any integer number
                    'reoccurring_period' => null, //days, months or years
                    'reoccurring_start_date' => null,
                    'reoccurring_schedule_date' => null,
                    'reoccurring_due_date' => null,
                    'is_draft' => true,
                    'is_published' => false,
                    'issued_by' => $currentUserInstance->id,
                ]);
            }

            // If there were processing errors, roll back and return them

            if (!empty($import->getErrors())) {
                DB::rollBack();
                $firstError = $import->getErrors()[0];
                return JsonResponser::send(true, "An error occurred: $firstError", $import->getErrors(), 422);
            }

            DB::commit();
            return JsonResponser::send(false, 'Journal Entries successfully uploaded and saved to draft.', null, 200);  
        } catch (ValidationException $e) {
            // This will return the detailed validation errors
            $errors = $e->errors();
            $firstError = '';
            foreach ($errors as $fieldErrors) {
                if (!empty($fieldErrors)) {
                    $firstError = $fieldErrors[0];
                    break; // Break the loop after finding the first error
                }
            }
    
            return JsonResponser::send(true, "Validation errors during import: $firstError", $e->errors(), 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return JsonResponser::send(true, "Unexpected error occurred during import.", [$e->getMessage()], 500);
        }
    }
}
