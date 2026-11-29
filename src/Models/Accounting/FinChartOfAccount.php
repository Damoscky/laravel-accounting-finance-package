<?php

namespace Damoscky\AccountingFinance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Banking\FinAccountTransfer;
use Damoscky\AccountingFinance\Models\Budget\FinBudget;

class FinChartOfAccount extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function subCategory()
    {
        return $this->belongsTo(FinAccountSubCategory::class, 'account_sub_category_id');
    }

    public function accountCategory()
    {
        return $this->belongsTo(FinAccountCategory::class, 'account_category_id');
    }

    public function accountType()
    {
        return $this->belongsTo(FinAccountType::class, 'account_type_id');
    }

    public function accountEntries()
    {
        return $this->hasMany(FinAccountEntry::class, 'account_id');
    }

    public function fromAccount()
    {
        return $this->hasMany(FinAccountTransfer::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->hasMany(FinAccountTransfer::class, 'to_account_id');
    }

    public function budgets()
    {
        return $this->hasMany(FinBudget::class, 'account_id');
    }


}
