<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinReconciliationBankStatementDiscrepancy extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    protected $table = 'fin_reconciliation_bank_stmt_discrepancies';

    public function reconciliationMain()
    {
        return $this->belongsTo(FinReconciliationMain::class, 'reconciliation_id');
    }
}
