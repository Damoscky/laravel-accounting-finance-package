<?php

namespace Damoscky\AccountingFinance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinAccountSubCategory extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function accountCategories()
    {
        return $this->hasMany(FinAccountCategory::class, 'account_type_id');
    }

    // public function accountSubCategories()
    // {
    //     return $this->hasMany(FinAccountSubCategory::class, 'account_type_id');
    // }

    public function accountChartOfAccount()
    {
        return $this->hasMany(FinChartOfAccount::class, 'account_type_id'); 
    }
}
