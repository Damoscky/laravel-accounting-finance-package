<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinReconciliationTransactionModule extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    protected $table = 'fin_reconciliation_trans_mod_discrepancies';

    public function reconciliationMain()
    {
        return $this->belongsTo(FinReconciliationMain::class, 'reconciliation_id');
    }
}
