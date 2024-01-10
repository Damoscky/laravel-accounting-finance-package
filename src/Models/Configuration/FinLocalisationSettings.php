<?php

namespace SbscPackage\Finance\Models\Configuration;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinLocalisationSettings extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $with = ["staff"];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

}
