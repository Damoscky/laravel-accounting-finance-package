<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinReconciliationMain extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function reconciled()
    {
        return $this->hasMany(FinReconciliationReconciled::class, 'reconciliation_id');
    }

    public function bankTransaction()
    {
        return $this->hasMany(FinReconciliationBankStatementDiscrepancy::class, 'reconciliation_id');
    }

    public function accountingTransaction()
    {
        return $this->hasMany(FinReconciliationTransactionModuleDiscrepancy::class, 'reconciliation_id');
    }
}
