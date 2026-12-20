<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentGatewaySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'gateway_name',
        'is_active',
        'is_default',
        'credentials',
        'webhook_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'credentials' => 'encrypted:array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
