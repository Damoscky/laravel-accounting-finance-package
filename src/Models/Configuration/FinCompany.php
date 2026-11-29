<?php

namespace Damoscky\AccountingFinance\Models\Configuration;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FinCompany extends Model
{
    use HasFactory;
    
    protected $guarded = ['id'];
    protected $with = ["staff"];

    public function staff()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections()
    {
        return $this->hasMany(FinSection::class, 'company_id');
    }
}
