<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use App\Models\User;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Models\ProfitCenter\FinProfitCenter;

class FinAccountTransaction extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function financeTransactionGroup()
    {
        return $this->belongsTo(FinTransactionGroup::class, 'transaction_group_id');
    }

    public function account()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'account_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function profitCenter()
    {
        return $this->belongsTo(FinSection::class, 'profit_center_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(FinJournalEntry::class, 'journal_entry_id');
    }
}
