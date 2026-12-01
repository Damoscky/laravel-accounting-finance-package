<?php

namespace Damoscky\AccountingFinance\Models\Banking;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinBankStatement extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
