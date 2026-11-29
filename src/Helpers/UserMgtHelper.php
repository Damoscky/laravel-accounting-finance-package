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


    public static function checkUserRole($roleSlugsToCheck)
    {
        $user = Auth::user();

        // $roleSlugsToCheck = ['admin', 'editor', 'manager']; //sample

        // Check if the user has the role with the specified slug
        return $user->roles->pluck('slug')->intersect($roleSlugsToCheck)->isNotEmpty() ? true : false;
    }

}
