<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatalogOption extends Model
{
    use HasUlids, SoftDeletes;

    public const TYPES = [
        'alcance' => 'Alcance',
        'tipo_asistencia' => 'Tipo de asistencia',
        'clase_documento' => 'Clase de documento',
    ];

    protected $fillable = [
        'type',
        'code',
        'label',
        'sort_order',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public static function optionsFor(string $type): \Illuminate\Support\Collection
    {
        return static::query()
            ->ofType($type)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    public static function labelFor(string $type, ?string $code): ?string
    {
        if (! $code) {
            return null;
        }

        return static::query()
            ->ofType($type)
            ->where('code', $code)
            ->value('label');
    }
}
