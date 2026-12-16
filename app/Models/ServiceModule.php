<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceModule extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'service_family_id',
        'code',
        'name',
        'description',
        'sort_order',
        'is_available',
        'filter_config',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'sort_order' => 'integer',
        'filter_config' => 'array',
    ];

    public function family(): BelongsTo
    {
        return $this->belongsTo(ServiceFamily::class, 'service_family_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(ServiceComponent::class)->orderBy('sort_order');
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(ServiceOffering::class)->orderBy('sort_order');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
