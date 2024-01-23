<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Accounting;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Models\Accounting\FinAccountCategory;
use SbscPackage\Finance\Models\Accounting\FinAccountSubCategory;
use SbscPackage\Finance\Models\Accounting\FinAccountType;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;
use SbscPackage\Finance\Responser\JsonResponser;

class ChartOfAccountController extends BaseController
{

    public function store(Request $request)
    {
        $validate = $this->validateCOARequest($request);
        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        DB::beginTransaction();
        try {

            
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
                'company_id' => $request->company_id,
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
                'action_type' => "Models\FinanceChartOfAccount",
                'log_name' => "Account created successfully",
                'description' => "Account created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Account created successfully!', $coa, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, 'Internal server error', $th->getMessage(), 500);
        }
    }

    private function validateCOARequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'name' => 'required|unique:finance_chart_of_accounts,name,' . $request->id . ",id",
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
                'company_id' => 'required'
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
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
            $record = FinAccountType::get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    

}