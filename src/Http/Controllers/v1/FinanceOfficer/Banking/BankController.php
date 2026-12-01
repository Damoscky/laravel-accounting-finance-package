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
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Models\Banking\FinBank;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountSubCategory;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class BankController extends BaseController
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $status = $request->status;

        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $export = $request->export;
        $dateFilter = $request->date_filter;

        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        if ($dateFilter == "1day") {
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

        try {
            $records = FinChartOfAccount::with("accountType:id,name", "accountCategory:id,name", "subCategory:id,name")->whereHas('subCategory', function ($query) {
                $query->where('slug', 'cash-and-bank');
            })
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('name', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('account_number', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('old_account_number', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('account_number', 'asc');
                })->when($dateOldToNew, function ($query) {
                    return $query->orderBy('created_at', 'asc');
                })->when($dateNewToOld, function ($query) {
                    return $query->orderBy('created_at', 'desc');
                })->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                });

            $records = $export ? $records->get() : $records->paginate(10);

            if($request->export){
                if ($records->isEmpty()) {
                    return JsonResponser::send(true, "Record not found.", null, 200);
                }

                return Excel::download(new ChartOfAccountExport(['record' => $records]), 'chartofaccountreportdata.xlsx');
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $records, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    // public function index(Request $request)
    // {

    //     if(!auth()->user()->hasPermission('view.financeofficer.bank.banking')){
    //         return JsonResponser::send(true, "Permission Denied :(", [], 401);
    //     }

    //     $searchParam = $request->search_param;
    //     $status = $request->status;

    //     $alphabetically = $request->alphabetically;
    //     $dateOldToNew = $request->date_old_to_new;
    //     $dateNewToOld = $request->date_new_to_old;
    //     $export = $request->export;

    //     try {
    //         $records = FinBank::when($searchParam, function ($query) use($searchParam) {
    //             return $query->where('account_name', 'LIKE', '%'. $searchParam . '%');
    //         })->when($alphabetically, function ($query) {
    //             return $query->orderBy('account_name', 'asc');
    //         })->when($dateOldToNew, function ($query) {
    //             return $query->orderBy('created_at', 'asc');
    //         })->when($dateNewToOld, function ($query) {
    //             return $query->orderBy('created_at', 'desc');
    //         })->when($status, function ($query) use ($status) {
    //             return $query->where('is_active', $status);
    //         });

    //         if(isset($export)){
    //             return Excel::download(new BankExport($records->all()), 'bankreportdata.xlsx');
    //         }

    //         $records = $records->paginate(10);

    //         return JsonResponser::send(false, 'Record(s) found successfully', $records, 200);

    //     } catch (\Throwable $error) {
    //         logger($error);
    //         return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
    //     }

    // }

    public function allBanksNotPaginated()
    {
        try {
            $record = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', 'cash-and-bank');
            })->get();

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // public function allBanksNotPaginated(){

    //     try {
    //         $record = FinBank::get();

    //         if ($record->isEmpty()) {
    //             return JsonResponser::send(true, 'Record not found', null, 200);
    //         }
    //         return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
    //     } catch (\Throwable $th) {
    //         logger($th);
    //      return JsonResponser::send(true, $th->getMessage(), [], 500);
    //     }
    // }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('create.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCreateBank($request);
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;
        $userCompanyId = UserMgtHelper::userCompanyInstance();

        try {
            DB::beginTransaction();
            $getSubCategoryInfo = FinAccountSubCategory::where("slug", "cash-and-bank")->first();
            if (is_null($getSubCategoryInfo)) {
                return JsonResponser::send(true, "Record(s) not found", null, 200);
            }

            $lastAccount = FinChartOfAccount::where('account_sub_category_id', $getSubCategoryInfo->id)->latest()->first();
            // if ($lastAccount) {
            //     // Increment the last number in the account number
            //     $lastNumber = (int) substr($lastAccount->account_number, -4);
            //     $accountNumber = $getSubCategoryInfo->ref_code . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            // } else {
            //     // No existing account, set the initial account number to '0001'
            //     $accountNumber = $getSubCategoryInfo->ref_code . '0001';
            // }


            if ($lastAccount) {
                $lastNumber = (int) substr($lastAccount->account_number, -4);
            } else {
                $lastNumber = 0;
            }

            do {
                $lastNumber++;
                $accountNumber = $getSubCategoryInfo->ref_code . str_pad($lastNumber, 4, '0', STR_PAD_LEFT);
                $existingRecord = FinChartOfAccount::where('account_number', $accountNumber)->first();
            } while ($existingRecord);


            $coa = FinChartOfAccount::create([
                'account_type_id' =>  $getSubCategoryInfo->account_type_id,
                'account_category_id' =>  $getSubCategoryInfo->account_category_id,
                'account_sub_category_id' =>  $getSubCategoryInfo->id,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'account_number' => $accountNumber,
                'currency' => $request->currency,
                'description' => $request->description,
                'reference_code' => $request->reference_code,
                'balance_date' => $request->balance_date,
                'opening_balance' => $request->opening_balance ?? 0.00,
                'edited_by' => $userId
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $coa->id,
                'action' => "Create",
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account created successfully",
                'description' => "Account created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Account created successfully!', $coa, 200);
        } catch (\Throwable $th) {
            DB::rollback();
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    // public function store(Request $request)
    // {

    //     if(!auth()->user()->hasPermission('create.financeofficer.bank.banking')){
    //         return JsonResponser::send(true, "Permission Denied :(", [], 401);
    //     }

    //     $validate = $this->validateBankRequest($request);

    //     if ($validate->fails()) {
    //         return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
    //     }

    //     try {

    //         DB::beginTransaction();

    //         $userInstance = UserMgtHelper::userInstance();
    //         $userId = $userInstance->id;

    //         $record = FinBank::create([
    //             'account_number' => $request->account_number,
    //             'account_name' => $request->account_name,
    //             'bank_name' => $request->bank_name,
    //             'currency' => $request->currency,
    //             'opening_balance' => $request->opening_balance,
    //             'created_by' => $userId,
    //             'opening_balance_date' => $request->opening_balance_date,
    //         ]);

    //         $dataToLog = [
    //             'causer_id' => $userId,
    //             'action_id' => $record->id,
    //             'action_type' => "Models\FinBank",
    //             'action' => 'Create',
    //             'log_name' => "Bank created successfully",
    //             'description' => "Bank created successfully by {$userInstance->lastname} {$userInstance->firstname}",
    //         ];

    //         ProcessAuditLog::storeAuditLog($dataToLog);
    //         DB::commit();
    //         return JsonResponser::send(false, 'Bank created successfully!', $record, 200);

    //     } catch (\Throwable $th) {
    //         logger($th);
    //         DB::rollBack();
    //         return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
    //     }
    // }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('edit.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCreateBank($request);
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $record = FinChartOfAccount::where('id', $id)->first();
        if (is_null($record)) {
            return JsonResponser::send(true, 'Record not found', null, 200);
        }

        if ($record->is_default == 1) {
            return JsonResponser::send(true, 'You cannot update a system account.', null, 400);
        }

        $checkIfRecordExist = FinChartOfAccount::where("name", $request->name)->where("reference_code", $request->reference_code)->where("id", "!=", $id)->first();
        if ($checkIfRecordExist) {
            return JsonResponser::send(true, 'Name or Reference Code already exist', null, 200);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $record->update([
                'name' => $request->name,
                'currency' => $request->currency,
                'description' => $request->description,
                'reference_code' => $request->reference_code,
                'opening_balance' => $request->opening_balance ?? 0.00,
                'edited_by' => $userId
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action' => 'Update',
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account updated successfully",
                'description' => "Account updated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Account updated successfully!', $record, 200);
        } catch (\Throwable $th) {
            DB::rollback();
            logger($th);
            return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }


    // public function update(Request $request, $id)
    // {
    //     if (!auth()->user()->hasPermission('edit.financeofficer.bank.banking')) {
    //         return JsonResponser::send(true, "Permission Denied :(", [], 401);
    //     }

    //     $validate = $this->validateCreateBank($request);

    //     if ($validate->fails()) {
    //         return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
    //     }

    //     try {

    //         DB::beginTransaction();

    //         $record = FinChartOfAccount::where('id', $id)->first();

    //         if (is_null($record)) {
    //             return JsonResponser::send(true, 'Record(s) not found', [], 400);
    //         }

    //         $userInstance = UserMgtHelper::userInstance();
    //         $userId = $userInstance->id;

    //         $record->update([
    //             'account_number' => $request->account_number,
    //             'account_name' => $request->account_name,
    //             'bank_name' => $request->bank_name,
    //             'currency' => $request->currency,
    //             'opening_balance' => $request->opening_balance,
    //             'opening_balance_date' => $request->opening_balance_date,
    //         ]);

    //         $dataToLog = [
    //             'causer_id' => $userId,
    //             'action_id' => $record->id,
    //             'action_type' => "Models\FinBank",
    //             'action' => 'Update',
    //             'log_name' => "Bank updated successfully",
    //             'description' => "Bank updated successfully by {$userInstance->lastname} {$userInstance->firstname}",
    //         ];

    //         ProcessAuditLog::storeAuditLog($dataToLog);
    //         DB::commit();
    //         return JsonResponser::send(false, 'Bank updated successfully!', $record, 200);
    //     } catch (\Throwable $th) {
    //         logger($th);
    //         DB::rollBack();
    //         return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
    //     }
    // }

    public function activate($id)
    {
        if (!auth()->user()->hasPermission('manage.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinChartOfAccount::find($id);

            if (is_null($record)) {
                return JsonResponser::send(true, 'Record(s) not found', [], 400);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->update([
                'is_active' => true,
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinBank",
                'action' => 'Update',
                'log_name' => "Bank activated successfully",
                'description' => "Bank activated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bank activated successfully!', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function deactivate($id)
    {
        if (!auth()->user()->hasPermission('manage.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {

            DB::beginTransaction();

            $record = FinChartOfAccount::find($id);

            if (is_null($record)) {
                return JsonResponser::send(true, 'Record(s) not found', [], 400);
            }

            if ($record->is_default == 1) {
                return JsonResponser::send(true, 'You cannot deactivate a system account.', null, 400);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->update([
                'is_active' => false,
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinBank",
                'action' => 'Update',
                'log_name' => "Bank activated successfully",
                'description' => "Bank activated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bank activated successfully!', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function delete($id)
    {
        if (!auth()->user()->hasPermission('delete.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record = FinChartOfAccount::find($id);

            if (is_null($record)) {
                return JsonResponser::send(true, 'Record not found', [], 400);
            }

            if ($record->is_default == 1) {
                return JsonResponser::send(true, 'You cannot delete a system account.', null, 400);
            }

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinBank",
                'action' => 'Delete',
                'log_name' => "Bank deleted successfully",
                'description' => "Bank deleted successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);

            $record->delete();

            return JsonResponser::send(false, 'Record deleted successfully', [], 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }


    public function show($id)
    {
        if (!auth()->user()->hasPermission('view.financeofficer.bank.banking')) {
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinChartOfAccount::with("accountType", "accountCategory", "subCategory")->whereHas('subCategory', function ($query) {
                $query->where('slug', 'cash-and-bank');
            })->find($id);

            if (is_null($record)) {
                return JsonResponser::send(true, 'Record not found', null, 400);
            }
            return JsonResponser::send(false, 'Record found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    /**
     * Validate Bank Request
     */
    private function validateCreateBank(Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'description' => 'nullable',
            'opening_balance' => 'required',
            'reference_code' => 'required',
            'currency' => 'required',
        ];

        $messages = [
            'name.required' => 'The name field is required.',
            'name.string' => 'The name must be a string.',
            'opening_balance.required' => 'The opening balance field is required.',
            'reference_code.required' => 'The reference code field is required.',
            'currency.required' => 'The currency field is required.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);
        return $validator;
    }

    // public function validateBankRequest(Request $request)
    // {
    //     if ($request->isMethod('put')) {
    //         $rules = [
    //             'account_number' => 'required|unique:fin_banks,account_number,' . $request->id . ",id",
    //             'account_name' => 'required',
    //             'bank_name' => 'required',
    //             'currency' => 'required',
    //             'opening_balance' => 'required',
    //             'opening_balance_date' => 'required',
    //         ];
    //     } else {
    //         $rules = [
    //             'account_number' => 'required|unique:fin_banks,account_number,',
    //             'account_name' => 'required',
    //             'bank_name' => 'required',
    //             'currency' => 'required',
    //             'opening_balance' => 'required',
    //             'opening_balance_date' => 'required',
    //         ];
    //     }

    //     $validate = Validator::make($request->all(), $rules);
    //     return $validate;
    // }

}
