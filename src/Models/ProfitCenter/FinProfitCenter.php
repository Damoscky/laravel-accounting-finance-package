<?php

namespace Damoscky\AccountingFinance\Models\ProfitCenter;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;

class FinProfitCenter extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function section()
    {
        return $this->belongsTo(FinSection::class);
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class);
    }
}
