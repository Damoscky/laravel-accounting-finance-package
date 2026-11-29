<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1;

use Illuminate\Routing\Controller as BaseController;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use SbscPackage\Manufacturing\Responser\JsonResponser;
use SbscPackage\Inventory\Models\InventoryProduct;
use SbscPackage\Inventory\Models\InventoryCategory;

class GeneralController extends BaseController
{
    public function profitCenter()
    {
        try {
            $record = FinSection::get();
            return JsonResponser::send(false, "Record found! Successfully!", $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function inventoryProducts()
    {
        try {
            $record = InventoryProduct::select("id", "product_name")->where("status", "Active")->orderBy("product_name", "ASC")->get();
            return JsonResponser::send(false, "Record found! Successfully!", $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function inventoryProductCategories()
    {
        try {
            $record = InventoryCategory::select("id", "name")->where("status", "Active")->orderBy("name", "ASC")->get();
            return JsonResponser::send(false, "Record found! Successfully!", $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }
}
