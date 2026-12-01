<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FinPaymentAdvice extends Model
{
    use HasFactory;
    
    protected $guarded = ['id'];
    protected $table = 'fin_payment_advices';

    public function paymentAdviceInvoice(){
        return $this->hasMany(FinPaymentAdviceInvoice::class, 'payment_advice_id');
    }

    public function staff(){
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function vendor()
    {
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\Vendor")){
            return $this->belongsTo(\SbscPackage\Procurement\Models\ProcurementVendor\Vendor::class, 'vendor_id');
        }else{
            return null;
        }
    }
}
