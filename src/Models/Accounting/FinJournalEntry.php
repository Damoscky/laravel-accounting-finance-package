<?php

namespace SbscPackage\Finance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Finance\Models\Banking\FinAccountTransaction;
use SbscPackage\Finance\Models\Configuration\FinCompany;
use SbscPackage\Finance\Models\ProfitCenter\FinProfitCenterTransaction;
use SbscPackage\Finance\Models\Sales\FinSalesInvoiceAccountEntry;

class FinJournalEntry extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function journalEntrySettings()
    {
        return $this->hasOne(FinJournalEntrySetting::class, 'journal_entry_id');
    }
    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function accountEntries()
    {
        return $this->hasMany(FinAccountEntry::class, 'journal_entry_id');
    }

    public function financeAccountTransaction()
    {
        return $this->hasMany(FinAccountTransaction::class);
    }

    public function profitCenterTransaction()
    {
        return $this->hasMany(FinProfitCenterTransaction::class, 'journal_entry_id');
    }
    public function salesInvoiceEntries()
    {
        return $this->hasMany(FinSalesInvoiceAccountEntry::class, 'journal_entry_id');
    }
}
