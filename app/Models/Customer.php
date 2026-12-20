<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\CustomerCommunication;
use App\Traits\BelongsToCompany;

/**
 * Class Customer
 * @package App\Models
 *
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone_number
 * @property string|null $address
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\CustomerCommunication[] $communications
 */
class Customer extends Model
{
    use HasFactory, BelongsToCompany;
    protected $guarded = [];
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone_number',
        'address',
        'user_id', // Assuming a user_id to link to the user who created it
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the communications for the customer.
     * This defines a one-to-many relationship where a Customer has many CustomerCommunications.
     */
    public function communications()
    {
        return $this->hasMany(CustomerCommunication::class);
    }
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function getBalanceAttribute()
    {
        return $this->user ? $this->user->net_balance : 0.00;
    }
}

