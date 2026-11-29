<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinReconciliationReconciled extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function reconciliationMain()
    {
        return $this->belongsTo(FinReconciliationMain::class, 'reconciliation_id');
    }
}
