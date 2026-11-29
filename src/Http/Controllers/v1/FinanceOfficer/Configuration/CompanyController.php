<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Configuration\CompanyReportExport;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Illuminate\Support\Str;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Company\CreateCompanyRequest;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Company\UpdateCompanyRequest;

class CompanyController extends BaseController
{
    public function all(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.company.configuration')){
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
            $records =  FinCompany::withCount(['sections'])
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('companyID', 'LIKE', '%' . $searchParam . '%')
                        ->orWhere('name', 'LIKE', '%' . $searchParam . '%');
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
                ->when($filterBy, function ($query) use ($filterBy){
                    if($filterBy === "active") {
                        return $query->where('status', 'Active');
                    }elseif ($filterBy === "inactive") {
                        return $query->where('status', 'Inactive');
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
                return Excel::download(new CompanyReportExport($records), 'companyreportdata.xlsx');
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
            $record =  FinCompany::get();

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function create(CreateCompanyRequest $request)
    {    
         
        if(!auth()->user()->hasPermission('create.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();

            if ($request->logo != null) {
                $logoUrl = FileUploadHelper::singleStringFileUpload($request->logo, "Logo");
            }else{
                $logoUrl = null;
            }
            
            $uniqueID = UniqueIDHelper::generateCompanyID();               //$this->generateInvoiceID();
            $record = FinCompany::create([
                'companyID' => $request->companyID ?? $uniqueID,
                'name' => $request->name,
                'email' => $request->email,
                'slug' => Str::slug($request->name),
                "tax_number" => $request->tax_number,
                'phone_number' => $request->phone_number,
                'tag_line' => $request->tag_line,
                'rc_number' => $request->rc_number,
                'address' => $request->address,
                'currency' => $request->currency,
                'symbol' => $request->symbol,
                'logo' => $logoUrl,
                'created_by' => $staff->id,
            ]);
            
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCompany",
                'action' => "Create",
                'log_name' => "Company created successfully",
                'description' => "Company created successfully by {$staff->lastname} {$staff->firstname}",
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

    public function update(UpdateCompanyRequest $request, $id)
    {
        if(!auth()->user()->hasPermission('edit.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinCompany::find($id);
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
                'email' => $request->email,
                "tax_number" => $request->tax_number,
                'phone_number' => $request->phone_number,
                'tag_line' => $request->tag_line,
                'rc_number' => $request->rc_number,
                'address' => $request->address,
                'currency' => $request->currency,
                'symbol' => $request->symbol,
                'logo' => $logoUrl,
                'created_by' => $staff->id,
            ]);

    
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCompany",
                'action' => "Update",
                'log_name' => "Company updated Successfully",
                'description' => "Company updated successfully by {$staff->lastname} {$staff->firstname}",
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
        if(!auth()->user()->hasPermission('view.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try{
            $record = FinCompany::with(['sections', 'staff'])->where('id', $id)->first();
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
        if(!auth()->user()->hasPermission('manage.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
            $staff = UserMgtHelper::userInstance();
            
            $record = FinCompany::find($id);

            if (!$record) {
                return JsonResponser::send(false, "Record not found.", null, 200);
            }

            if($record->is_default === "True"){
                return JsonResponser::send(false, "Yu cannot delete a default company.", null, 200);
            }

            $deleteRecord = optional($record)->delete();

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCompany",
                'action' => "Delete",
                'log_name' => "Company deleted successfully",
                'description' => "Company deleted successfully by {$staff->lastname} {$staff->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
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
        if(!auth()->user()->hasPermission('manage.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinCompany::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 400);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'status' => "Active",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCompany",
                'action' => "Activate",
                'log_name' => "Company activated Successfully",
                'description' => "Company activated successfully by {$staff->lastname} {$staff->firstname}",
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
        if(!auth()->user()->hasPermission('manage.financeofficer.company.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinCompany::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 400);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'status' => "Inactive",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinCompany",
                'action' => "Deactivate",
                'log_name' => "Company deactivated successfully",
                'description' => "Company deactivated successfully by {$staff->lastname} {$staff->firstname}",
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
}
