<?php

namespace SbscPackage\Finance\Models\Budget;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Finance\Models\Accounting\FinAccountEntry;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;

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
