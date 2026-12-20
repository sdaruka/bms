<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;
    
    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::created(function ($company) {
            // Initialize default financial accounts for the new company
            app(\App\Services\FinancialService::class)->initializeDefaultAccounts($company);
        });
    }

    protected $fillable = [
        'name',
        'contact_person',
        'address',
        'phone',
        'email',
        'website',
        'tax_id',
        'business_type',
        'logo',
        'subscription_plan',
        'owner_id',
        'is_active',
        'attendance_check_in',
        'attendance_check_out',
        'weekends',
        'overtime_multiplier',
        'company_latitude',
        'company_longitude',
        'company_location_radius',
        'map_provider',
        'google_maps_api_key',
    ];

    public function holidays()
    {
        return $this->hasMany(Holiday::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
