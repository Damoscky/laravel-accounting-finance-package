<?php

namespace SbscPackage\Finance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;
use SbscPackage\Finance\Models\Banking\FinBank;
use SbscPackage\Finance\Models\Configuration\FinCompany;
use SbscPackage\Finance\Models\Configuration\FinSection;
use App\Models\User;
use SbscPackage\Procurement\Models\ProcurementVendor\Vendor;

class FinPurchaseInvoicePaymentGroup extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function purchaseInvoicePayment()
    {
        return $this->hasMany(FinPurchaseInvoicePayment::class, 'purchase_invoice_payment_group_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

}
