<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Banking\BankExport;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Models\Banking\FinBank;
use Damoscky\AccountingFinance\Responser\JsonResponser;

class BankController extends BaseController
{
    public function index(Request $request)
    {

        if(!auth()->user()->hasPermission('view.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $status = $request->status;

        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $export = $request->export;

        try {
            $records = FinBank::when($searchParam, function ($query) use($searchParam) {
                return $query->where('account_name', 'LIKE', '%'. $searchParam . '%');
            })->when($alphabetically, function ($query) {
                return $query->orderBy('account_name', 'asc');
            })->when($dateOldToNew, function ($query) {
                return $query->orderBy('created_at', 'asc');
            })->when($dateNewToOld, function ($query) {
                return $query->orderBy('created_at', 'desc');
            })->when($status, function ($query) use ($status) {
                return $query->where('is_active', $status);
            });

            if(isset($export)){
                return Excel::download(new BankExport($records->all()), 'bankreportdata.xlsx');
            }

            $records = $records->paginate(10);

            return JsonResponser::send(false, 'Record(s) found successfully', $records, 200);

        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
        
    }

    public function allBanksNotPaginated(){

        try {
            $record = FinBank::get();

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function store(Request $request)
    {

        if(!auth()->user()->hasPermission('create.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateBankRequest($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        try {
            
            DB::beginTransaction();

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record = FinBank::create([
                'account_number' => $request->account_number,
                'account_name' => $request->account_name,
                'bank_name' => $request->bank_name,
                'currency' => $request->currency,
                'opening_balance' => $request->opening_balance,
                'created_by' => $userId,
                'opening_balance_date' => $request->opening_balance_date,
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinBank",
                'action' => 'Create',
                'log_name' => "Bank created successfully",
                'description' => "Bank created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bank created successfully!', $record, 200);

        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }


    public function update(Request $request, $id)
    {

        if(!auth()->user()->hasPermission('edit.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateBankRequest($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors()->all(), 400);
        }

        try {
            
            DB::beginTransaction();

            $record = FinBank::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record(s) not found', [], 400);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record->update([
                'account_number' => $request->account_number,
                'account_name' => $request->account_name,
                'bank_name' => $request->bank_name,
                'currency' => $request->currency,
                'opening_balance' => $request->opening_balance,
                'opening_balance_date' => $request->opening_balance_date,
            ]);

            $dataToLog = [
                'causer_id' => $userId,
                'action_id' => $record->id,
                'action_type' => "Models\FinBank",
                'action' => 'Update',
                'log_name' => "Bank updated successfully",
                'description' => "Bank updated successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Bank updated successfully!', $record, 200);

        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function activate($id)
    {

        if(!auth()->user()->hasPermission('manage.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            
            DB::beginTransaction();

            $record = FinBank::find($id);

            if(is_null($record)){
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

        if(!auth()->user()->hasPermission('manage.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            
            DB::beginTransaction();

            $record = FinBank::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record(s) not found', [], 400);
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
        if(!auth()->user()->hasPermission('delete.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            $record = FinBank::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', [], 400);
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
        if(!auth()->user()->hasPermission('view.financeofficer.bank.banking')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinBank::find($id);

            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', [], 400);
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
    public function validateBankRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'account_number' => 'required|unique:fin_banks,account_number,' . $request->id . ",id",
                'account_name' => 'required',
                'bank_name' => 'required',
                'currency' => 'required',
                'opening_balance' => 'required',
                'opening_balance_date' => 'required',
            ];
        } else {
            $rules = [
                'account_number' => 'required|unique:fin_banks,account_number,',
                'account_name' => 'required',
                'bank_name' => 'required',
                'currency' => 'required',
                'opening_balance' => 'required',
                'opening_balance_date' => 'required',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    
    

}