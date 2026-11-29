<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Banking\FinBank;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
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
