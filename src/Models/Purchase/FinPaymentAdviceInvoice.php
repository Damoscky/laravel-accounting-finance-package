<?php

namespace SbscPackage\Finance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinPaymentAdviceInvoice extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function paymentInvoice(){
        return $this->belongsTo(FinPaymentAdvice::class, 'payment_advice_id');
    }

    public function vendorInvoice(){
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\VendorPayment")){
            return $this->belongsTo(VendorPayment::class, 'invoice_id');
        }else{
            return null;
        }
        
    }
}
