<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Notifications\ResetPasswordNotification; 


use \App\Traits\BelongsToCompany;
use \App\Traits\HasFinancialBalance;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, BelongsToCompany, HasFinancialBalance;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'password',
        'phone',
        'role',
        'address',
        'country',
        'country_code',
        'profile_picture',
        'is_active',
        'failed_login_attempts', 
        'locked_until',          
        'customer_group_id', 
        'fcm_token', // Assuming you want to store the FCM token in the user model
        'is_super_admin',
        'attendance_check_in',
        'attendance_check_out',
        'weekends',
        'joining_date',
        'leaving_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'joining_date' => 'date',
            'leaving_date' => 'date',
        ];
    }
    public function orders()
{
    return $this->hasMany(Order::class);
}
 public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }
    public function isAdmin()
{
    return $this->role === 'admin';
}

    public function isStaff()
{
    return $this->role === 'staff';
}

    public function isCustomer()
{
    return $this->role === 'customer';
}

    public function isTailor()
{
    return $this->role === 'tailor';
}

    public function isArtisan()
{
    return $this->role === 'artisan';

}
public function communications()
{
    return $this->hasMany(CustomerCommunication::class, 'user_id');
}

public function loggedCommunications()
{
    return $this->hasMany(CustomerCommunication::class, 'logged_by_user_id');
}
public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }
     
    /**
     * The companies that the user belongs to.
     */
    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_user')->withPivot('role')->withTimestamps();
    }

    /**
     * The current active company.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function customer()
    {

        return $this->hasOne(Customer::class, 'user_id');
    }
     public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
     public function customerTransactions()
    {
        return $this->hasManyThrough(
            Transaction::class,
            Customer::class,
            'user_id',    // on customers table: references users.id
            'customer_id' // on transactions table: references customers.id
        );
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token, $this));
    }

    // Attendance Relationships
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
    
    // Alias for eager loading single day attendance
    public function attendance()
    {
        return $this->hasOne(Attendance::class)->latestOfMany(); 
    }

    // Payroll Relationships
    public function staffSalary()
    {
        return $this->hasOne(StaffSalary::class);
    }

    public function salaryPayments()
    {
        return $this->hasMany(SalaryPayment::class);
    }

    public function getEffectiveCheckInAttribute()
    {
        return $this->attendance_check_in ?? ($this->company->attendance_check_in ?? null);
    }

    public function getEffectiveCheckOutAttribute()
    {
        return $this->attendance_check_out ?? ($this->company->attendance_check_out ?? null);
    }

    public function getEffectiveWeekendsAttribute()
    {
        return $this->weekends ?? ($this->company->weekends ?? 'Sunday');
    }
}
