<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Exports\Report\Inventory\InventoryActivityExport;
use Damoscky\AccountingFinance\Exports\Report\Inventory\ProductListCodeExport;
use Damoscky\AccountingFinance\Exports\Report\Inventory\ProductListExport;
use SbscPackage\Inventory\Models\InventoryProduct;
use SbscPackage\Inventory\Models\InventoryProductDailyReport;

class InventoryReportController extends BaseController
{
    // Product List Report
    public function productList(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $filter = $request->filterByDivision;
            $division = $request->division;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
            if (class_exists("\SbscPackage\Inventory\Models\InventoryProduct")) {
                $record = InventoryProduct::where('division_id', $division)
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->where('product_name', 'LIKE', '%' . $search_param)
                            ->orWhere('productID', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    })->when($filter, function ($query) use ($filter) {
                        return $query->whereRelation('division_id', $filter);
                    });

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new ProductListExport($record), 'productlistreport.xlsx');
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

    // Inventory Activity Report
    public function activityReport(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $product = $request->productID;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Inventory\Models\InventoryProductDailyReport")) {
                $record = InventoryProductDailyReport::where('product_id', $product)
                    ->when($search_param, function ($query) use ($search_param) {
                        return $query->where('product_name', 'LIKE', '%' . $search_param)
                            ->orWhere('product_code', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    });

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new InventoryActivityExport($record), 'inventoryactivityreport.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
                return NULL;
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    // Product List Code Report
    public function productListCode(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            if (class_exists("\SbscPackage\Inventory\Models\InventoryProduct")) {
                $record = InventoryProduct::when($search_param, function ($query) use ($search_param) {
                        return $query->where('product_name', 'LIKE', '%' . $search_param)
                            ->orWhere('product_code', 'LIKE', '%' . $search_param);
                    })->when($dateSearchParams, function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                    })->when($sort_by === "date_ascending", function ($query) {
                        return $query->orderBy('created_at', 'ASC');
                    })->when($sort_by === "date_descending", function ($query) {
                        return $query->orderBy('created_at', 'DESC');
                    });

                if (is_null($record)) {
                    return JsonResponser::send(false, "Record not found", null, 200);
                }

                if (isset($request->export)) {
                    $record = $record->get();
                    return Excel::download(new ProductListCodeExport($record), 'productlistcodereport.xlsx');
                } else {
                    $record = $record->orderBy('id', 'DESC')->paginate(10);
                    return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
                }
                return NULL;
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}
