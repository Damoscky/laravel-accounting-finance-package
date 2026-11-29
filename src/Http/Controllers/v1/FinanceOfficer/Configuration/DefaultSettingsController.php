<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Localisation\LocalisationRequest;
use Damoscky\AccountingFinance\Models\Configuration\FinDefaultSetting;
use Damoscky\AccountingFinance\Models\Configuration\FinLocalisationSettings;

class DefaultSettingsController extends BaseController
{
   

    public function index()
    {
        if(!auth()->user()->hasPermission('view.financeofficer.defaultsettings.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinDefaultSetting::first();

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function create(Request $request)
    {       
        if(!auth()->user()->hasPermission('manage.financeofficer.defaultsettings.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateRequest($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors(), 400);
        }

        try {
            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();

            $record = FinDefaultSetting::first();
            if(!$record){
                $record = FinDefaultSetting::create([
                    'account' => $request->account,
                    'currency' => $request->currency,
                    'income_catgory' => $request->income_catgory,
                    'expense_category' => $request->expense_category,
                    'tax' => $request->tax,
                    'language' => $request->language,
                    'record_per_page' => $request->record_per_page,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinDefaultSetting",
                    'action' => "Create",
                    'log_name' => "Default Settings created successfully",
                    'description' => "Default Settings created successfully by {$staff->lastname} {$staff->firstname}",
                ];
            }else{
                $record->update([
                    'account' => $request->account,
                    'currency' => $request->currency,
                    'income_catgory' => $request->income_catgory,
                    'expense_category' => $request->expense_category,
                    'tax' => $request->tax,
                    'language' => $request->language,
                    'record_per_page' => $request->record_per_page,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinDefaultSetting",
                    'action' => "Update",
                    'log_name' => "Default Settings updated successfully",
                    'description' => "Default Settings updated successfully by {$staff->lastname} {$staff->firstname}",
                ];
            }

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Record(s) created successfully.', $record, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    /**
    * Validate Settings Request
    */
    public function validateRequest(Request $request)
    {
       
        $rules = [
            'account' => 'required',
            'currency' => 'required',
            'income_catgory' => 'required',
            'expense_category' => 'required',
            'tax' => 'required',
            'language' => 'required',
            'language' => 'required',
            'record_per_page' => 'required',
        ];

        $validateCategory = Validator::make($request->all(), $rules);
        return $validateCategory;
    }

}
