<?php

namespace Damoscky\AccountingFinance\Models\Budget;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;

class FinBudget extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function category()
    {
        return $this->belongsTo(FinBudgetCategory::class, 'budget_category_id');
    }

    public function chartOfAccount()
    {
        return $this->belongsTo(FinChartOfAccount::class, 'account_id');
    }

    public function financeAccountEntries()
    {
        return $this->hasManyThrough(FinAccountEntry::class, FinChartOfAccount::class, 'account_id', 'id');
    }

    
}
