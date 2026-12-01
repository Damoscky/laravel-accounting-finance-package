<?php

namespace Damoscky\AccountingFinance\Helpers;

use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinCreditNoteSetting;
use Damoscky\AccountingFinance\Models\Configuration\FinSalesInvoiceSettings;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Models\Sales\FinCreditNote;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;
use Damoscky\AccountingFinance\Models\Sales\FinSalesReceipt;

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
        $latestId = $latestRecord ? intval(substr($latestRecord->companyID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'C-' . str_pad($latestId, 7, '0', STR_PAD_LEFT);
            $existingRecord = FinCompany::where('companyID', $newId)->first();
        } while ($existingRecord);
        
        return $newId;
	}

    public static function generateSectionID()
	{
	    $latestRecord = FinSection::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->sectionID, 3)) : 0;
        
        do {
            $latestId++;
            $newId = 'SEC' . str_pad($latestId, 4, '0', STR_PAD_LEFT);
            $existingRecord = FinSection::where('sectionID', $newId)->first();
        } while ($existingRecord);
        
        return $newId;
	}

    public static function generateConfiguredInvoiceID()
	{
        $settings = FinSalesInvoiceSettings::first();
        $prefix = $settings->number_prefix ?? "INV-";
        $no_of_digits = $settings->number_of_digits ?? 7;

        $latestRecord = FinSalesInvoice::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->invoiceID, strlen($prefix))) : 0;

        do {
            $latestId = self::generatePaddedId($latestId, $no_of_digits);
            $newId = $prefix . $latestId;
            $existingRecord = FinSalesInvoice::where('sales_InvoiceId', $newId)->first();
        } while ($existingRecord);

        return $newId;
	}


    public static function generateConfiguredReceiptId()
	{
        $prefix = "RPT-";
        $no_of_digits =  7;

        $latestRecord = FinSalesReceipt::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->invoiceID, strlen($prefix))) : 0;

        do {
            $latestId = self::generatePaddedId($latestId, $no_of_digits);
            $newId = $prefix . $latestId;
            $existingRecord = FinSalesReceipt::where('receipt_Id', $newId)->first();
        } while ($existingRecord);

        return $newId;
	}


    public static function generateConfiguredCreditNoteId()
	{
        $settings = FinCreditNoteSetting::first();
        $prefix = $settings->number_prefix ?? "CN-";
        $no_of_digits = $settings->number_of_digits ?? 7;

        $latestRecord = FinCreditNote::latest()->first();
        $latestId = $latestRecord ? intval(substr($latestRecord->creditNoteID, strlen($prefix))) : 0;

        do {
            $latestId = self::generatePaddedId($latestId, $no_of_digits);
            $newId = $prefix . $latestId;
            $existingRecord = FinCreditNote::where('creditNoteID', $newId)->first();
        } while ($existingRecord);

        return $newId;
	} 
}
