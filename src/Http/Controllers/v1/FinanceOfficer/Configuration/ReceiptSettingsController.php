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
use Damoscky\AccountingFinance\Models\Configuration\FinReceiptSetting;

class ReceiptSettingsController extends BaseController
{
    public function index()
    {
        if(!auth()->user()->hasPermission('view.financeofficer.receipt.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinReceiptSetting::first();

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
        if(!auth()->user()->hasPermission('manage.financeofficer.receipt.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();

            $validate = $this->validateInvoiceSettingRequest($request);

            if ($validate->fails()) {
                return JsonResponser::send(true, $validate->errors()->first(), $validate->errors(), 400);
            }

            $record = FinReceiptSetting::first();

            if(!$record){
                $record = FinReceiptSetting::create([
                    'number_prefix' => $request->number_prefix,
                    'number_digit' => $request->number_digit,
                    'next_number' => $request->next_number,
                    'title' => $request->title,
                    'subheading' => $request->subheading,
                    'address' => $request->address,
                    'phone_number' => $request->phone_number,
                    'email_address' => $request->email_address,
                    'terms_condition' => $request->terms_condition,
                    'footer' => $request->footer,
                    'template' => $request->template,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinReceiptSetting",
                    'action' => "Create",
                    'log_name' => "Receipt Configuration created successfully",
                    'description' => "Receipt Configuration created successfully by {$staff->lastname} {$staff->firstname}",
                ];
            }else{
                $record->update([
                    'number_prefix' => $request->number_prefix,
                    'number_digit' => $request->number_digit,
                    'next_number' => $request->next_number,
                    'payment_terms' => $request->payment_terms,
                    'title' => $request->title,
                    'subheading' => $request->subheading,
                    'address' => $request->address,
                    'phone_number' => $request->phone_number,
                    'email_address' => $request->email_address,
                    'terms_condition' => $request->terms_condition,
                    'footer' => $request->footer,
                    'template' => $request->template,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinReceiptSetting",
                    'action' => "Update",
                    'log_name' => "Receipt Configuration updated successfully",
                    'description' => "Receipt Configuration updated successfully by {$staff->lastname} {$staff->firstname}",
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
     * Validate Invoice Setting Request
     */
    public function validateInvoiceSettingRequest(Request $request)
    {
    
        $rules = [

            'number_prefix' => 'required',
            'number_digit' => 'required',
            'next_number' => 'required',
            'title' => 'required',
            'subheading' => 'required',
            'address' => 'required',
            'phone_number' => 'required',
            'email_address' => 'required',
            'terms_condition' => 'required',
            'footer' => 'required',
            'template' => 'required',
        ];

        $validateCategory = Validator::make($request->all(), $rules);
        return $validateCategory;
    }

}