<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $guarded = [];
    protected $hidden = ['password'];

    public function plan() { return $this->belongsTo(Plan::class); }
    public function company() { return $this->belongsTo(Company::class); }
}
