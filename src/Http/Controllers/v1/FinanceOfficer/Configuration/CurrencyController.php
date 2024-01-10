<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Configuration;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SbscPackage\Finance\Models\Configuration\FinCompany;
use SbscPackage\Finance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Exports\Configuration\CurrencyReportExport;
use SbscPackage\Finance\Helpers\FileUploadHelper;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UniqueIDHelper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Http\Requests\Configuration\Company\CreateCompanyRequest;
use SbscPackage\Finance\Http\Requests\Configuration\Company\UpdateCompanyRequest;
use SbscPackage\Finance\Models\Configuration\FinCurrency;

class CurrencyController extends BaseController
{
    public function all(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $searchParam = $request->search_param;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        $sortBy = $request->sort_by;
        $filterBy = $request->filter_by;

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

        $dateSearchParams = (!is_null($request->start_date) && !is_null($request->end_date)) ? true : false;

        try {
            $records =  FinCurrency::when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($sortBy, function ($query) use ($sortBy){
                    if($sortBy === "alphabetically") {
                        return $query->orderBy('name', 'ASC');
                    }elseif ($sortBy === "old_to_new") {
                        return $query->orderBy('id', 'ASC');
                    }elseif ($sortBy === "new_to_old") {
                        return $query->orderBy('id', 'DESC');
                    }else{
                        return $query->orderBy('id', 'DESC');
                    }
                })
                ->when($dateSearchParams, function($query) use($request){
                    $startDate =  Carbon::parse($request->start_date);
                    $endDate =  Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->orderBy("id", "DESC");

            if($records->get()->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
            
            if($export){
                $records = $records->get();
                return Excel::download(new CurrencyReportExport($records), 'currencyreportdata.xlsx');
            }else{
                $records = $records->paginate(10);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $records, 200);
        } catch (\Throwable $error) {
            logger($error);
         return JsonResponser::send(true, $error->getMessage(), [], 500);
        }
    }

    public function allNotPaginated()
    {
        try {
            $record =  FinCurrency::get();

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function create(Request $request)
    {    
         
        if(!auth()->user()->hasPermission('create.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCurrency($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors(), 400);
        }

        try {
            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();
            
            $uniqueID = UniqueIDHelper::generateCompanyID(); //$this->generateInvoiceID();
            $record = FinCurrency::create([
                'name' => $request->name,
                'code' => $request->code,
                "rate_name" => $request->rate_name,
                "automated_configuration" => true,
                "manual_rate" => true,
                'precision' => $request->precision,
                'symbol' => $request->symbol,
                'symbol_position' => $request->symbol_position,
                'decimal_mark' => $request->decimal_mark,
                'thousands_separator' => $request->thousands_separator,
                'automated_configuration' => $request->automated_configuration,
                'currency' => $request->currency,
                'currency_rate' => $request->currency_rate,
                'staff_id' => $staff->id,
            ]);
            
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCurrency",
                'action' => "Create",
                'log_name' => "Currency created successfully",
                'description' => "Currency created successfully by {$staff->lastname} {$staff->firstname}",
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

    public function update(Request $request, $id)
    {
        if(!auth()->user()->hasPermission('edit.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        $validate = $this->validateCurrency($request);

        if ($validate->fails()) {
            return JsonResponser::send(true, $validate->errors()->first(), $validate->errors(), 400);
        }

        try {
            DB::beginTransaction();

            $record = FinCurrency::find($id);
            if (!$record) {
                return JsonResponser::send(true, 'Record(s) not found.', null, 200);
            }

            $staff = UserMgtHelper::userInstance();

            if ($request->logo != null) {
                $logoUrl = FileUploadHelper::singleStringFileUpload($request->logo, "Logo");
            }else{
                $logoUrl = $record->logo;
            }

            $record->update([
                'name' => $request->name,
                'code' => $request->code,
                "rate_name" => $request->rate_name,
                'precision' => $request->precision,
                'symbol' => $request->symbol,
                'symbol_position' => $request->symbol_position,
                'decimal_mark' => $request->decimal_mark,
                'thousands_separator' => $request->thousands_separator,
                'automated_configuration' => $request->automated_configuration,
                'currency' => $request->currency,
                'currency_rate' => $request->currency_rate,
            ]);

    
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCurrency",
                'action' => "Update",
                'log_name' => "Currency updated Successfully",
                'description' => "Currency updated successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Record(s) updated successfully.', $record, 201);
        } catch (\Throwable $th) {
            logger($th);
            DB::rollBack();
            return JsonResponser::send(true, 'Internal server error.', $th->getMessage(), 500);
        }
    }

    public function show($id)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try{
            $record = FinCurrency::with(['staff'])->where('id', $id)->first();
            if (!$record) {
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function delete($id)
    {
        if(!auth()->user()->hasPermission('manage.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
            $staff = UserMgtHelper::userInstance();
            
            $record = FinCurrency::find($id);

            if (!$record) {
                return JsonResponser::send(false, "Record not found.", null, 200);
            }

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCurrency",
                'action' => "Delete",
                'log_name' => "Currency deleted successfully",
                'description' => "Currency deleted successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);

            $deleteRecord = optional($record)->delete();

            DB::commit();
            
            return JsonResponser::send(false, 'Record(s) deleted successfully.', null, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error.', $error->getMessage(), 500);
        }
    }

    public function activate($id)
    {
        if(!auth()->user()->hasPermission('manage.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinCurrency::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 400);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'is_active' => "True",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCurrency",
                'action' => "Activate",
                'log_name' => "Currency activated Successfully",
                'description' => "Currency activated successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Record(s) activated successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function deactivate($id)
    {
        if(!auth()->user()->hasPermission('manage.financeofficer.currency.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinCurrency::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 400);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'is_active' => "False",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCurrency",
                'action' => "Deactivate",
                'log_name' => "Currency deactivated successfully",
                'description' => "Currency deactivated successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Record(s) deactivated successfully!', $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    /**
     * Validate Category Request
     */
    public function validateCurrency(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'name' => 'required|unique:fin_currencies,name,' . $request->id . ",id",
                'code' => 'required|unique:fin_currencies,code,' . $request->id . ",id",
                'rate_name' => 'required',
                'precision' => 'required',
                'symbol' => 'required',
                'symbol_position' => 'required',
                'decimal_mark' => 'required',
                'thousands_separator' => 'required',
                'currency' => 'required',
                'currency_rate' => 'required',
            ];
        } else {
            $rules = [

                'name' => 'required|unique:fin_currencies,name,',
                'code' => 'required|unique:fin_currencies,code,',
                'rate_name' => 'required',
                'precision' => 'required',
                'symbol' => 'required',
                'symbol_position' => 'required',
                'decimal_mark' => 'required',
                'thousands_separator' => 'required',
                'currency' => 'required',
                'currency_rate' => 'required',
            ];
        }

        $validateCategory = Validator::make($request->all(), $rules);
        return $validateCategory;
    }
}
