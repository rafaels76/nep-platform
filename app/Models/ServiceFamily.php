<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceFamily extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'sort_order',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function modules(): HasMany
    {
        return $this->hasMany(ServiceModule::class)->orderBy('sort_order');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
