<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToCompany;

class AiMeasurementAnalysis extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'user_id',
        'company_id',
        'ai_provider_id',
        'model_name',
        'image_paths',
        'image_urls',
        'input_parameters',
        'raw_response',
        'extracted_measurements',
        'confidence_score',
        'status',
        'error_message',
        'is_approved',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'image_paths' => 'array',
        'image_urls' => 'array',
        'input_parameters' => 'array',
        'raw_response' => 'array',
        'extracted_measurements' => 'array',
        'confidence_score' => 'decimal:2',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the user that owns this analysis.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the AI provider used for this analysis.
     */
    public function aiProvider()
    {
        return $this->belongsTo(AiProvider::class);
    }

    /**
     * Get the user who approved this analysis.
     */
    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope for completed analyses.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for approved analyses.
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope for pending approval.
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', 'completed')->where('is_approved', false);
    }
}
