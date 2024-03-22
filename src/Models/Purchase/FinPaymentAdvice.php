<?php

namespace SbscPackage\Finance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinPaymentAdvice extends Model
{
    use HasFactory;
    
    protected $guarded = ['id'];
    protected $table = 'fin_payment_advices';

    public function paymentInvoice(){
        return $this->belongsTo(FinPaymentAdvice::class, 'payment_advice_id');
    }

    public function vendor()
    {
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\Vendor")){
            return $this->belongsTo(Vendor::class, 'vendor_id');
        }else{
            return null;
        }
    }
}
