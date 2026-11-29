<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Procurement\Models\ProcurementVendor\VendorPayment;

class FinPaymentAdviceInvoice extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $table = 'fin_payment_advice_invoices';

    public function paymentAdvice(){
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
