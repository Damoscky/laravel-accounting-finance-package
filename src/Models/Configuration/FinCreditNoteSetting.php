<?php

namespace Damoscky\AccountingFinance\Models\Configuration;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FinCreditNoteSetting extends Model
{
    use HasFactory;
    
    protected $guarded = ['id'];
    
    protected $with = ["staff"];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
