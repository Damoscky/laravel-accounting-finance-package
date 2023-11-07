<?php

namespace SbscPackage\Finance\Helpers;

use SbscPackage\Finance\Models\Configuration\FinCompany;

class UniqueIDHelper
{
    public static function generatePaddedId($latestId, $digits = 7)
    {
        $latestId++;
        return str_pad($latestId, $digits, '0', STR_PAD_LEFT);
    }

    public static function generateCompanyID()
	{
	    $latestRecord = FinCompany::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->productID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'P-' . str_pad($latestId, 7, '0', STR_PAD_LEFT);
            $existingRecord = FinCompany::where('companyID', $newId)->first();
        } while ($existingRecord);
        
        return $newId;
	}

    // public static function generateConfiguredInvoiceID()
	// {
    //     $settings = FinanceInvoiceSettings::first();
    //     $prefix = $settings->number_prefix ?? "INV-";
    //     $no_of_digits = $settings->number_of_digits ?? 7;

    //     $latestRecord = Invoice::latest()->first();
    //     $latestId = $latestRecord ? intval(substr($latestRecord->invoiceID, strlen($prefix))) : 0;

    //     do {
    //         $latestId = self::generatePaddedId($latestId, $no_of_digits);
    //         $newId = $prefix . $latestId;
    //         $existingRecord = Invoice::where('invoiceID', $newId)->first();
    //     } while ($existingRecord);

    //     return $newId;
	// }

   

  
}
