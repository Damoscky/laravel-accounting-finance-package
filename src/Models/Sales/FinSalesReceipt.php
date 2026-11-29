<?php

namespace Damoscky\AccountingFinance\Models\Sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use SbscPackage\Crm\Models\Institution;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;

class FinSalesReceipt extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function profitCenter()
    {
        return $this->belongsTo(FinSection::class, 'fin_section_id');
    }

    public function account()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'fin_chart_of_account_id');
    }

    public function customer()
    {
        if(class_exists(Institution::class)){
            return $this->belongsTo(Institution::class, 'customer_id');
        }
        return null;
    }

    public function salesReceiptInvoice()
    {
        return $this->hasMany(FinSalesReceiptInvoice::class, 'sales_receipt_id');
    }
}
