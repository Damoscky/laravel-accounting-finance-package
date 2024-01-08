<?php

namespace SbscPackage\Finance\Helpers;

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

}
