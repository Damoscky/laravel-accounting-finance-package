<?php

namespace SbscPackage\Finance\Http\Controllers\v1;

use Illuminate\Routing\Controller as BaseController;
use SbscPackage\Finance\Models\Configuration\FinSection;
use SbscPackage\Manufacturing\Responser\JsonResponser;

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
}
