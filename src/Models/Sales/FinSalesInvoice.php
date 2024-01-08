<?php

namespace SbscPackage\Finance\Models\Sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use SbscPackage\Finance\Models\ProfitCenter\FinProfitCenter;

class FinSalesInvoice extends Model
{
    use HasFactory;
    protected $guarded = ['id'];


    protected $casts = [
        'email' => 'array',
    ];

    public function invoiceProducts()
    {
        return $this->hasMany(FinSalesInvoiceProduct::class);
    }

    public function invoicePayment()
    {
        return $this->hasMany(FinSalesInvoicePayment::class);
    }

    public function invoicePaymentWriteOff()
    {
        return $this->hasMany(FinSalesInvoicePaymentWriteOff::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
    
    public function receipts()
    {
        return $this->hasMany(FinReceiptInvoice::class, 'invoice_id');
    }

    public function invoiceHistories()
    {
        return $this->hasMany(FinSalesInvoiceHistory::class);
    }

    public function profitCenter()
    {
        return $this->belongsTo(FinProfitCenter::class, 'profit_center_id');
    }

    public function salesInvoiceAccountEntry()
    {
        return $this->belongsTo(FinSalesInvoiceAccountEntry::class, 'invoice_id');
    }
}
