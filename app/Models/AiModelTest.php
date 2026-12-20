<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\BelongsToCompany;

class AiModelTest extends Model
{
    use HasFactory, BelongsToCompany;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'company_id',
        'model_name',
        'model_provider',
        'image_path',
        'image_url',
        'input_parameters',
        'raw_response',
        'extracted_data',
        'confidence_score',
        'status',
        'error_message',
        'processing_time_ms',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_parameters' => 'array',
            'raw_response' => 'array',
            'extracted_data' => 'array',
            'confidence_score' => 'decimal:2',
            'processing_time_ms' => 'integer',
        ];
    }

    /**
     * Get the user that owns this AI model test.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for a specific model name.
     */
    public function scopeModel($query, string $modelName)
    {
        return $query->where('model_name', $modelName);
    }

    /**
     * Scope for completed tests.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get the extracted measurements as a readable array.
     */
    public function getMeasurementsAttribute(): array
    {
        return (array) $this->extracted_data;
    }
}
