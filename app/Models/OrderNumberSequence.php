<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class OrderNumberSequence extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'last_number',
    ];

    protected $casts = [
        'last_number' => 'integer',
    ];
}
