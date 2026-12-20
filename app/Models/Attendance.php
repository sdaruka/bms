<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;

class Attendance extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'user_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'late_minutes',
        'overtime_minutes',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
