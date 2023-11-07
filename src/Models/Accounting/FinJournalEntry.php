<?php

namespace SbscPackage\Finance\Models\Accounting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinJournalEntry extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
}
