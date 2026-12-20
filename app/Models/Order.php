<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class Order extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'order_number',
        'order_date',
        'user_id',
        'assignedto',
        'tailor_id',
        'delivery_date',
        'discount',
        'received',
        'design_charge',
        'total_amount',
        'remarks',
        'status',
        'submitted_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function artisan()
    {
        return $this->belongsTo(User::class, 'assignedto');
    }

    public function tailor()
    {
        return $this->belongsTo(User::class, 'tailor_id');
    }

    public function customergroup()
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    public function submittedByUser()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'Pending Approval';
    }

    public function isRejected(): bool
    {
        return $this->status === 'Rejected';
    }

    public function isCustomerSubmitted(): bool
    {
        return !is_null($this->submitted_by);
    }
}
