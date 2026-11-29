<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinRemittanceAdvice extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function vendor()
    {
        if(class_exists("\SbscPackage\Procurement\Models\ProcurementVendor\Vendor")){
            return $this->belongsTo(Vendor::class, 'vendor_id');
        }else{
            return null;
        }
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function remittanceinvoices()
    {
        return $this->belongsToMany(FinRemittanceAdviceInvoice::class, 'remittance_advice_invoices', 'remittance_advice_id', 'purchase_invoice_id');
    }


    public function remittanceHistory()
    {
        return $this->hasMany(FinRemittanceAdviceHistory::class);
    }
}
