<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\InventoryAdjustmentApproval;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\InventoryAdjustmentApproval\PackagingExport;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Interfaces\InventoryAdjustmentStatusInterface;
use SbscPackage\Inventory\Models\InventoryAdjustment;

class PackagingController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            if (class_exists("\SbscPackage\Inventory\Models\InventoryAdjustment")) {
                $record = InventoryAdjustment::where('company', 'packaging')
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->where('adjustmentID', 'LIKE', '%' . $search_param)
                            ->orWhere('adjustment_type', 'LIKE', '%' . $search_param)
                            ->orWhereRelation('product', 'product_name', 'LIKE', '%' . $search_param);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    })
                    ->when($status, function ($query) use ($status) {
                        return $query->where('approval_status', $status);
                    })
                    ->with('product');

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if ($request->export == true) {
                    $record = $record->get();
                    return Excel::download(new PackagingExport($record), 'iaapackaging.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
            }
            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function stats()
    {
        try {
            if (class_exists("\SbscPackage\Inventory\Models\InventoryAdjustment")) {

                $allAdjustmentApprovals = InventoryAdjustment::where('company', 'packaging')->count();
                $pendingAdjustmentApprovals = InventoryAdjustment::where('company', 'packaging')->where("approval_status", "Pending")->count();
                $approvedAdjustmentApprovals = InventoryAdjustment::where('company', 'packaging')->where("approval_status", "Approved")->count();
                $declinedAdjustmentApprovals = InventoryAdjustment::where('company', 'packaging')->where("approval_status", "Delclined")->count();

                $data = [
                    'allAdjustmentApprovals' => $allAdjustmentApprovals,
                    'pendingAdjustmentApprovals' => $pendingAdjustmentApprovals,
                    'approvedAdjustmentApprovals' => $approvedAdjustmentApprovals,
                    'declinedAdjustmentApprovals' => $declinedAdjustmentApprovals,
                ];
                return JsonResponser::send(false, "Record found successfully", $data, 200);
            }else{
                $data = [
                    'allAdjustmentApprovals' => 'N/A',
                    'pendingAdjustmentApprovals' => 'N/A',
                    'approvedAdjustmentApprovals' => 'N/A',
                    'declinedAdjustmentApprovals' => 'N/A',
                ];
                return JsonResponser::send(false, "Record found successfully", $data, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function show($id)
    {
        try {
            if (class_exists("\SbscPackage\Inventory\Models\InventoryAdjustment")) {
                $record = InventoryAdjustment::where('id', $id)
                    ->with('product', 'category', 'subCategory', 'staff', 'approvedBy')->first();

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                return JsonResponser::send(false, "Record found successfully", $record, 200);
            }
            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function approve($id)
    {
        try {
            $currentUserInstance = UserMgtHelper::userInstance();
            if (class_exists("\SbscPackage\Inventory\Models\InventoryAdjustment")) {
                $record = InventoryAdjustment::where('id', $id)->first();

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                $record->update([
                    "approval_status" => InventoryAdjustmentStatusInterface::APPROVED
                ]);

                $dataToLog = [
                    'causer_id' => $currentUserInstance->id,
                    'action_id' => $record->id,
                    'action' => "Create",
                    'action_type' => "Models\InventoryAdjustment",
                    'log_name' => "Inventory Adjustment Renewable approved Successfully",
                    'description' => "Inventory Adjustment Renewable approved Successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
                ];

                ProcessAuditLog::storeAuditLog($dataToLog);

                return JsonResponser::send(false, "Record updated successfully", $record, 200);
            }
            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function decline($id)
    {
        try {
            $currentUserInstance = UserMgtHelper::userInstance();
            if (class_exists("\SbscPackage\Inventory\Models\InventoryAdjustment")) {
                $record = InventoryAdjustment::where('id', $id)->first();

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                $record->update([
                    "approval_status" => InventoryAdjustmentStatusInterface::DECLINED
                ]);

                $dataToLog = [
                    'causer_id' => $currentUserInstance->id,
                    'action_id' => $record->id,
                    'action' => "Create",
                    'action_type' => "Models\InventoryAdjustment",
                    'log_name' => "Inventory Adjustment Renewable approved Successfully",
                    'description' => "Inventory Adjustment Renewable approved Successfully by {$currentUserInstance->lastname} {$currentUserInstance->firstname}",
                ];

                ProcessAuditLog::storeAuditLog($dataToLog);

                return JsonResponser::send(false, "Record updated successfully", $record, 200);
            }
            return NULL;
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}
