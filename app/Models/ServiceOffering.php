<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceOffering extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'service_module_id',
        'service_component_id',
        'code',
        'name',
        'description',
        'sort_order',
        'is_available',
        'is_other',
        'metadata',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_available' => 'boolean',
        'is_other' => 'boolean',
        'metadata' => 'array',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(ServiceModule::class, 'service_module_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(ServiceComponent::class, 'service_component_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
