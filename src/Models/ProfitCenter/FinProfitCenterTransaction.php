<?php

namespace Damoscky\AccountingFinance\Models\ProfitCenter;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Accounting\FinJournalEntry;
use App\Models\User;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;

class FinProfitCenterTransaction extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function journalEntry()
    {
        return $this->belongsTo(FinJournalEntry::class, 'journal_entry_id');
    }

    public function account()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'account_id');
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function profitCenter()
    {
        return $this->belongsTo(FinProfitCenter::class, 'profit_center_id');
    }
}
