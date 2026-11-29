<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Localisation\LocalisationRequest;
use Damoscky\AccountingFinance\Models\Configuration\FinLocalisationSettings;

class LocalisationController extends BaseController
{
   

    public function index()
    {
        if(!auth()->user()->hasPermission('view.financeofficer.localisation.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            $record = FinLocalisationSettings::first();

            if(is_null($record)){
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function create(LocalisationRequest $request)
    {       
        if(!auth()->user()->hasPermission('manage.financeofficer.localisation.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();

            $record = FinLocalisationSettings::first();
            if(!$record){
                $record = FinLocalisationSettings::create([
                    'fiscal_year_start' => $request->fiscal_year_start,
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'year_denotes' => $request->year_denotes,
                    'timezone' => $request->timezone,
                    'date_format' => $request->date_format,
                    'date_separator' => $request->date_separator,
                    'percent_position' => $request->percent_position,
                    'discount_location' => $request->discount_location,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinLocalisationSettings",
                    'action' => "Create",
                    'log_name' => "Localisation Settings created successfully",
                    'description' => "Localisation Settings created successfully by {$staff->lastname} {$staff->firstname}",
                ];
            }else{
                $record->update([
                    'fiscal_year_start' => $request->fiscal_year_start,
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'year_denotes' => $request->year_denotes,
                    'timezone' => $request->timezone,
                    'date_format' => $request->date_format,
                    'date_separator' => $request->date_separator,
                    'percent_position' => $request->percent_position,
                    'discount_location' => $request->discount_location,
                    'staff_id' => $staff->id
                ]);

                $dataToLog = [
                    'causer_id' => $staff->id,
                    'action_id' => $record->id,
                    'action_type' => "Models\FinLocalisationSettings",
                    'action' => "Update",
                    'log_name' => "Localisation Settings updated successfully",
                    'description' => "Localisation Settings updated successfully by {$staff->lastname} {$staff->firstname}",
                ];
            }

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinLocalisationSettings",
                'action' => "Create",
                'log_name' => "Localisation Settings created successfully",
                'description' => "Localisation Settings created successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Record(s) created successfully.', $record, 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }


}
