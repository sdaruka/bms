<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalEntry extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected static function booted()
    {
        static::deleting(function ($entry) {
            // Delete associated legacy transactions
            \App\Models\Transaction::where('journal_entry_id', $entry->id)->delete();
            
            // Delete items
            $entry->items()->delete();
        });
    }

    protected $fillable = [
        'company_id',
        'order_id',
        'date',
        'reference_number',
        'description',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(JournalEntryItem::class);
    }
}
