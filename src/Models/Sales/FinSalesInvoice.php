<?php

namespace Damoscky\AccountingFinance\Models\Sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Damoscky\AccountingFinance\Models\ProfitCenter\FinProfitCenter;
use SbscPackage\Crm\Models\Institution;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use SbscPackage\Ordermanagement\Models\OrderManagement\Order AS SalesOrder;

class FinSalesInvoice extends Model
{
    use HasFactory;
    protected $guarded = ['id'];


    protected $casts = [
        'email' => 'array',
    ];

    public function invoiceProducts()
    {
        return $this->hasMany(FinSalesInvoiceProduct::class, 'invoice_id');
    }

    public function invoicePayment()
    {
        return $this->hasMany(FinSalesInvoicePayment::class, 'invoice_id');
    }

    public function customer()
    {
        if(class_exists(Institution::class)){
            return $this->belongsTo(Institution::class, 'customer_id');
        }
        return null;
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function salesOrder()
    {
        if(class_exists(SalesOrder::class)){
            return $this->belongsTo(SalesOrder::class, 'sales_order_id');
        }
    }

    public function profitCenter()
    {
        return $this->belongsTo(FinSection::class, 'fin_section_id');
    }

    public function account()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'fin_chart_of_account_id');
    }
    
    public function receipts()
    {
        return $this->hasMany(FinSalesReceiptInvoice::class, 'invoice_id');
    }

    public function invoiceHistories()
    {
        return $this->hasMany(FinSalesInvoiceHistory::class, 'invoice_id');
    }

    public function salesInvoiceAccountEntry()
    {
        return $this->belongsTo(FinSalesInvoiceAccountEntry::class, 'invoice_id');
    }
}
