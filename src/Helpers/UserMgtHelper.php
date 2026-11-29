<?php

namespace Damoscky\AccountingFinance\Helpers;

use Auth;

class UserMgtHelper
{
    //Get User ID
    public static function userInstance()
    {
        // $currentUserInstance = Auth::user();
        $currentUserInstance = auth()->user();
        $userId = $currentUserInstance->id;
        return $currentUserInstance;
    }

    public static function userCompanyInstance()
    {
        // $currentUserInstance = Auth::user();
        $currentUserInstance = auth()->user();
        $companyId = $currentUserInstance->finCompany->company_id;
        return $companyId;
    }

}
