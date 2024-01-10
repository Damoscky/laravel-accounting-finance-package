<?php

namespace SbscPackage\Finance\Models\Configuration;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FinSection extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected $with = ["staff", "company"];

    public function staff()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function company()
    {
        return $this->belongsTo(FinCompany::class, 'company_id');
    }
}
