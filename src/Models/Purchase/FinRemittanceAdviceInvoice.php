<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinRemittanceAdviceInvoice extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    
    public function purchaseinvoice()
    {
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\VendorPayment")){
            return $this->belongsTo(VendorPayment::class, 'purchase_invoice_id');
        }else{
            return null;
        }
    }
}
