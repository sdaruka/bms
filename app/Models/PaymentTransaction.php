<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class PaymentTransaction extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'invoice_id',
        'company_id',
        'gateway',
        'gateway_order_id',
        'transaction_id',
        'amount',
        'currency',
        'status',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
