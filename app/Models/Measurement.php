<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


use App\Traits\BelongsToCompany;


class Measurement extends Model
{
        use HasFactory, BelongsToCompany;

    protected $fillable = ['company_id', 'name'];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_measurement');
    }
}
