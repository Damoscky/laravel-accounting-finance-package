<?php

namespace Damoscky\AccountingFinance\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinRemittanceAdviceHistory extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function remittance_advance()
    {
        return $this->belongsTo(FinRemittanceAdvice::class, 'remittance_advice_id');
    }
}
