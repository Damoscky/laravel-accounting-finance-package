<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinTransactionGroup extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function financeAccountTransactions()
    {
        return $this->hasMany(FinAccountTransaction::class, 'transaction_group_id');
    }
}
