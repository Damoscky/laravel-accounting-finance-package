<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Banking\FinBank;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;

class FinPurchaseInvoicePayment extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function profitCenter()
    {
        return $this->belongsTo(FinSection::class, 'profit_section_id');
    }

    public function purchaseInvoicePaymentGroup()
    {
        return $this->belongsTo(FinPurchaseReturnGroup::class, 'purchase_invoice_payment_group_id');
    }

    public function bank()
    {
        return $this->belongsTo(FinBank::class, 'bank_id');
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function vendor()
    {
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\Vendor")){
            return $this->belongsTo(\SbscPackage\Procurement\Models\ProcurementVendor\Vendor::class, 'vendor_id');
        }else{
            return null;
        }
    }

    public function chartofaccount()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'account_id');
    }
}
