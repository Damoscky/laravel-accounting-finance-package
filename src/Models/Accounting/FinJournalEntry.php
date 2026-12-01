<?php

namespace Damoscky\AccountingFinance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Banking\FinAccountTransaction;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\ProfitCenter\FinProfitCenterTransaction;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoiceAccountEntry;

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
