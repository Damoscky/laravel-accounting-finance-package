<?php

namespace Damoscky\AccountingFinance\Models\Budget;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;

class FinBudgetCategory extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function budgets()
    {
        return $this->hasMany(FinBudget::class, 'budget_category_id');
    }

    public function financeAccountEntries()
    {
        return $this->hasManyThrough(FinAccountEntry::class, FinChartOfAccount::class);
    }
}
