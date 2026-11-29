<?php

namespace Damoscky\AccountingFinance\Models\Sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;

class FinSalesReceiptInvoice extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function salesReceipt()
    {
        return $this->belongsTo(FinSalesReceipt::class, 'sales_receipt_id');
    }

    public function salesInvoice()
    {
        return $this->belongsTo(FinSalesInvoice::class, 'sales_invoice_id');
    }
}
