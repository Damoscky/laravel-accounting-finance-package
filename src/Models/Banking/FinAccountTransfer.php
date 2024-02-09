<?php

namespace SbscPackage\Finance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;
use SbscPackage\Finance\Models\Accounting\FinJournalEntry;
use App\Models\User;

class FinAccountTransfer extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function journalEntry()
    {
        return $this->belongsTo(FinJournalEntry::class, 'journal_entry_id');
    }

    public function fromAccount()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'to_account_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
