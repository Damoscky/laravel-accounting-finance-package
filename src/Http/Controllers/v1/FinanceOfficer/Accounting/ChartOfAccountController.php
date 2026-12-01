<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Accounting;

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
use Damoscky\AccountingFinance\Models\Accounting\FinAccountCategory;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountSubCategory;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountType;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class ChartOfAccountController extends BaseController
{

    public function allChartOfAccount(Request $request)
    {
        $searchParams = $request->search_param;
        $alphabeticalSearchParams = $request->alphabetically;
        $oldToNewSearchParams = $request->date_old_to_new;
        $newToOldSearchParams = $request->date_new_to_old;
        $status = $request->status;
        $export = $request->export;
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

        $currentYear = date('Y');
        $previousYear = $currentYear - 1;

        try {
            $records = FinChartOfAccount::with('accountType', 'accountCategory', 'subCategory')
                ->withCount([
                    'accountEntries as debit_amount' => function ($query) use ($previousYear, $currentYear) {
                        $query->select(DB::raw('SUM(debit_amount)'))
                            ->whereYear('date', $previousYear)
                            ->orWhereYear('date', $currentYear);
                    },
                    'accountEntries as credit_amount' => function ($query) use ($previousYear, $currentYear) {
                        $query->select(DB::raw('SUM(credit_amount)'))
                            ->whereYear('date', $previousYear)
                            ->orWhereYear('date', $currentYear);
                    }
                ])
                ->where(function ($query) use ($previousYear, $currentYear) {
                    $query->whereHas('accountEntries', function ($subQuery) use ($previousYear, $currentYear) {
                        $subQuery->whereYear('date', $previousYear)
                            ->orWhereYear('date', $currentYear);
                    })
                    ->orWhereDoesntHave('accountEntries');
                })
                ->when($searchParams, function ($query) use ($searchParams) {
                    return $query->where('name', 'LIKE', '%' . $searchParams . '%')
                        ->orWhere('account_number', $searchParams);
                })
                ->when($alphabeticalSearchParams, function ($query) {
                    return $query->orderBy('name', 'ASC');
                })
                ->when($oldToNewSearchParams, function ($query) {
                    return $query->orderBy('id', 'ASC');
                })
                ->when($newToOldSearchParams, function ($query) {
                    return $query->orderBy('id', 'DESC');
                })
                ->when($status, function ($query) use ($status) {
                    return $query->where('is_active', $status);
                })
                ->when($dateSearchParams, function($query) use($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                });
                
                if ($export) {
                    $records = $records->get();
                }else{
                    $records = $records->paginate(10);
                }

                if ($records->isEmpty()) {
                    return JsonResponser::send(true, 'Record(s) not found', null, 200);
                }
    
                // Calculate the balances for both years using transform
                $records->transform(function ($account) use ($previousYear, $currentYear) {
                    $previousYearBalance = $this->calculateYearlyBalance($account->id, $previousYear);
                    $currentYearBalance = $this->calculateYearlyBalance($account->id, $currentYear);
                
                    $account->previous_year_balance = $previousYearBalance;
                    $account->current_year_balance = $currentYearBalance;
                
                    return $account;
                });
                
            
                if($export){
                    return Excel::download(new ChartOfAccountExport($records), 'chartofaccountreportdata.xlsx');
                }

            return JsonResponser::send(false, 'Record(s) found successfully', $records, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    private function calculateYearlyBalance($accountId, $year)
    {
        $debitSum = FinAccountEntry::where('account_id', $accountId)
            ->whereYear('date', $year)
            ->sum('debit_amount');

        $creditSum = FinAccountEntry::where('account_id', $accountId)
            ->whereYear('date', $year)
            ->sum('credit_amount');

        return $debitSum - $creditSum;
    }

    public function store(Request $request)
    {
        $validate = $this->validateCOARequest($request);
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        $userCompanyId = UserMgtHelper::userCompanyInstance();

        DB::beginTransaction();
        try {
            $checkIfNameExists = FinChartOfAccount::where("name", $request->name)->first();
            if($checkIfNameExists){
                return JsonResponser::send(true, "Name already exists.", null, 400);
            }

            $getSubCategoryInfo = FinAccountSubCategory::where("id", $request->account_sub_category_id)->first();
            if (is_null($getSubCategoryInfo)){
                return JsonResponser::send(true, "Invalid account type selected", null, 200);
            }

            $checkIfNameAndSubCategoryExist = FinChartOfAccount::where("account_sub_category_id", $getSubCategoryInfo->id)->where("name", $request->name)->first();
            if ($checkIfNameAndSubCategoryExist){
                return JsonResponser::send(true, "Name already exists for selected account type.", null, 200);
            }

            // I maintained the way Juwon did for Persians

            $lastAccount = FinChartOfAccount::where('account_sub_category_id', $getSubCategoryInfo->id)->latest()->first();
            if ($lastAccount) {
                // Increment the last number in the account number
                $lastNumber = (int) substr($lastAccount->account_number, -4);
                $accountNumber = $getSubCategoryInfo->ref_code . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            } else {
                // No existing account, set the initial account number to '0001'
                $accountNumber = $getSubCategoryInfo->ref_code . '0001';
            }
            // The above account Number/Id was gotten from Persians


            $coa = FinChartOfAccount::create([
                'account_type_id' =>  $getSubCategoryInfo->account_type_id,
                'account_category_id' =>  $getSubCategoryInfo->account_category_id,
                'account_sub_category_id' =>  $getSubCategoryInfo->id,
                'company_id' => isset($userCompanyId) ? $userCompanyId : 1,
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'account_number' => $accountNumber,
                'description' => $request->description,
                'reference_code' => $request->reference_code,
                'opening_balance' => $request->opening_balance,
                'balance_date' => $request->balance_date,
                'edited_by' => $userId
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $coa->id,
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account created successfully",
                'action' => 'Create',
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

    public function update(Request $request, $id)
    {
        $validate = $this->validateCOARequest($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();
            $record = FinChartOfAccount::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', [], 400);
            }

            $getSubCategoryInfo = FinAccountSubCategory::where("id", $request->account_sub_category_id)->first();
            if (is_null($getSubCategoryInfo)){
                return JsonResponser::send(true, "Record(s) not found", null, 200);
            }

            //check db if account_number or reference_code
            $dbCheck = FinChartOfAccount::
                where("account_number", $request->account_number)
                ->orWhere("reference_code", $request->reference_code)
                ->orWhere("name", $request->name)
                ->where('id', '!=', $id)
                ->first();

            if($dbCheck){
                return JsonResponser::send(true, "Account name, number or Reference code already exists for another account", null, 200);
            }


            $record->update([
                'account_type_id' =>  $getSubCategoryInfo->account_type_id,
                'account_category_id' =>  $getSubCategoryInfo->account_category_id,
                'account_sub_category_id' =>  $request->account_sub_category_id,
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'description' => $request->description,
                'reference_code' => $request->reference_code,
                'opening_balance' => $request->opening_balance,
                'edited_by' => $userId
            ]);


            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account updated successfully",
                'action' => 'Update',
                'description' => "{$userInstance->firstname} {$userInstance->lastname} updated  Account successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Account updated successfully", $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    private function validateCOARequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'account_sub_category_id' => 'required|exists:fin_account_sub_categories,id',
                'name' => 'required|unique:fin_chart_of_accounts,name,' . $request->id . ",id",
                'description' => 'nullable',
                'opening_balance' => 'required',
                'balance_date' => 'required',
                'reference_code' => 'required',
            ];
        } else {
            $rules = [
                'account_sub_category_id' => 'required|exists:fin_account_sub_categories,id',
                'name' => 'required|string',
                'description' => 'nullable',
                'opening_balance' => 'required',
                'balance_date' => 'required',
                'reference_code' => 'required',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    public function updateAccount(Request $request, $id)
    {
        $validate = $this->validateStoreCOA($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, "Internal server error", $validate->errors()->all());
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            $record = FinanceChartOfAccount::where('id', $id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', [], 400);
            }

            //check db if account_number or reference_code
            $dbCheck = FinanceChartOfAccount::
                where("account_number", $request->account_number)
                ->where("reference_code", $request->reference_code)
                ->where('id', '!=' ,$id)
                ->first();

            if($dbCheck){
                return JsonResponser::send(true, "Account number or Reference code already exists for an account", null, 200);
            }

            DB::beginTransaction();

            $record->update([
                'name' => $request->name,
                'account_number' => $request->account_number,
                'description' => $request->description,
                // 'reference_code' => $request->reference_code,
                'opening_balance' => $request->opening_balance,
                // 'edited_by' => $userInstance->id
            ]);


            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinanceChartOfAccount",
                'log_name' => "Account updated successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} updated  Account successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Account updated successfully", $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function delete($id)
    {
        try {
            DB::beginTransaction();

            $record = FinChartOfAccount::where('id', $id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', [], 400);
            }

            if($record->is_default == 1){
                return JsonResponser::send(true, 'You cannot delete a default account', [], 400);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->delete();

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account deleted successfully",
                'action' => 'Delete',
                'description' => "{$userInstance->firstname} {$userInstance->lastname} deleted Chart Of Account successfully",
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

    public function activate($id)
    {
        $record = FinChartOfAccount::where('id', $id)->first();

        if(!$record){
            return JsonResponser::send(true, 'Record Not Found', null, 404);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $record->update([
                'is_active' => 1,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account activated Successfully",
                'action' => 'Update',
                'description' => "Account activated Successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Account Activated Successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function deactivate($id)
    {
        $record = FinChartOfAccount::where('id', $id)->first();

        if(!$record){
            return JsonResponser::send(true, 'Record Not Found', null, 404);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $record->update([
                'is_active' => 0,
            ]);

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinChartOfAccount",
                'log_name' => "Account deactivated successfully",
                'action' => 'Update',
                'description' => "Account deactivated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Account Deactivated Successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allChatOfAccountNotPaginated()
    {
        try {
            $record = FinChartOfAccount::select('id', 'name', 'account_number', 'account_type_id', 'account_category_id', 'account_sub_category_id')->with('accountType:id,name', 'accountCategory:id,name', 'subCategory:id,name')->get();
            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allSubCategoriesNotPaginated()
    {
        try {
            $record = FinAccountSubCategory::get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allCategoriesNotPaginated()
    {
        try {
            $record = FinAccountCategory::get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allTypesNotPaginated()
    {
        try {
            $record = FinAccountType::with('accountCategories', 'accountCategories.accountSubCategories')->get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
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
            $record = FinChartOfAccount::with('subCategory', 'accountCategory', 'accountType')->where('id', $id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 400);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function accountAsset()
    {
        try {
            $record = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', "asset");
            })->get();
            
            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    public function accountLiability()
    {
        try {
            $record = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', "liability");
            })->get();
            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 400);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function accountEquity()
    {
        try {
            $record = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', "equity");
            })->get();
            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 400);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function accountIncome()
    {
        try {
            $record = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', "income");
            })->get();
            if(is_null($record)){
                return JsonResponser::send(true, "Record not found", null, 400);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function accountExpense()
    {
        try {
            $record = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', "expense");
            })->get();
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