<?php

namespace SbscPackage\Finance\Models\ProfitCenter;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SbscPackage\Finance\Models\Configuration\FinCompany;
use SbscPackage\Finance\Models\Configuration\FinSection;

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
