<?php

namespace Damoscky\AccountingFinance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;

class FinJournalEntrySetting extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(FinJournalEntry::class, 'journal_entry_id');
    }
}
