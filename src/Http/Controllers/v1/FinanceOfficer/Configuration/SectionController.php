<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Configuration\SectionReportExport;
use Damoscky\AccountingFinance\Helpers\FileUploadHelper;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UniqueIDHelper;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Section\CreateSectionRequest;
use Damoscky\AccountingFinance\Http\Requests\Configuration\Section\UpdateSectionRequest;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;

class SectionController extends BaseController
{
    public function all(Request $request)
    {
        if(!auth()->user()->hasPermission('view.financeofficer.section.configuration')){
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
            $record =  FinSection::with(['company'])
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('sectionID', 'LIKE', '%' . $searchParam . '%')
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

            if (!$record->exists()) {
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
            
            if($export){
                return Excel::download(new SectionReportExport($record->get()), 'sectionreportdata.xlsx');
            }else{
                $record = $record->paginate(10);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function allNotPaginated()
    {
        try {
            $record =  FinSection::get();

            if($record->isEmpty()){
                return JsonResponser::send(true, "Record(s) not found.", null, 200);
            }
    
            return JsonResponser::send(false, 'Record(s) found successfully.', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function create(CreateSectionRequest $request)
    {       
        if(!auth()->user()->hasPermission('manage.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {

            if ($request->logo != null) {
                $logoUrl = FileUploadHelper::singleStringFileUpload($request->logo, "Logo");
            }else{
                $logoUrl = null;
            }

            DB::beginTransaction();
       
            $staff = UserMgtHelper::userInstance();
            
            $uniqueID = UniqueIDHelper::generateSectionID();               //$this->generateInvoiceID();
            $record = FinSection::create([
                'sectionID' => $request->sectionID ?? $uniqueID,
                'name' => $request->name,
                'image' => $logoUrl,
                'company_id' => $request->company_id,
                'description' => $request->description,
                'created_by' => $staff->id,
            ]);
            
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinSection",
                'action' => "Create",
                'log_name' => "Section created successfully",
                'description' => "Section created successfully by {$staff->lastname} {$staff->firstname}",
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

    public function update(UpdateSectionRequest $request, $id)
    {
        if(!auth()->user()->hasPermission('manage.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinSection::find($id);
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
                'sectionID' => $request->sectionID ?? $record->sectionID,
                'name' => $request->name,
                'company_id' => $request->company_id,
                'description' => $request->description,
                'created_by' => $staff->id,
            ]);

    
            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinSection",
                'action' => "Update",
                'log_name' => "Section updated Successfully",
                'description' => "Section updated successfully by {$staff->lastname} {$staff->firstname}",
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
        if(!auth()->user()->hasPermission('view.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try{
            $record = FinSection::with(['company', 'staff'])->where('id', $id)->first();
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
        if(!auth()->user()->hasPermission('manage.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();
            $staff = UserMgtHelper::userInstance();
            
            $record = FinSection::find($id);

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
                'action_type' => "Models\FinSection",
                'action' => "Delete",
                'log_name' => "Section deleted successfully",
                'description' => "Section deleted successfully by {$staff->lastname} {$staff->firstname}",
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
        if(!auth()->user()->hasPermission('manage.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinSection::find($id);
            if(is_null($record)){
                return JsonResponser::send(false, "Record not found.", null, 200);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'status' => "Active",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinSection",
                'action' => "Activate",
                'log_name' => "Section activated Successfully",
                'description' => "Section activated successfully by {$staff->lastname} {$staff->firstname}",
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
        if(!auth()->user()->hasPermission('manage.financeofficer.section.configuration')){
            return JsonResponser::send(true, "Permission Denied :(", [], 401);
        }

        try {
            DB::beginTransaction();

            $record = FinSection::find($id);
            if(is_null($record)){
                return JsonResponser::send(false, "Record not found.", null, 200);
            }

            $staff = UserMgtHelper::userInstance();

            $record->update([
                'status' => "Inactive",
            ]);

            $dataToLog = [
                'causer_id' => $staff->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinSection",
                'action' => "Deactivate",
                'log_name' => "Section deactivated successfully",
                'description' => "Section deactivated successfully by {$staff->lastname} {$staff->firstname}",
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
