<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmmMedia extends Model
{
    protected $table = 'smm_media';
    protected $guarded = [];

    public function company() { return $this->belongsTo(Company::class); }
    public function url(): string { return url('/m/' . $this->code); }
    public function fileUrl(): string { return url('/' . $this->path); }
}
