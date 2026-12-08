<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadGroup extends Model
{
    protected $guarded = [];
    public function product() { return $this->belongsTo(Product::class); }
    public function leads() { return $this->hasMany(Lead::class); }
}
