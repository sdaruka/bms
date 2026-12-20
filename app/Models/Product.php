<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class Product extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'name', 'description'];
    public function rates() {
        return $this->hasMany(ProductRate::class);
    }
    
    public function measurements() {
        return $this->belongsToMany(Measurement::class, 'product_measurement');
    }
    
    public function designs() {
        return $this->hasMany(Design::class);
    }
}
