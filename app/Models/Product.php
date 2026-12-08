<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    public function salePrice() { return $this->offer_price > 0 ? $this->offer_price : $this->price; }
}
