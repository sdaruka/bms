<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class StaffSalary extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'user_id',
        'base_salary',
        'type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
