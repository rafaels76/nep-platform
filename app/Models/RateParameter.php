<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RateParameter extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    public const STATUSES = [
        'referencia' => 'Referencia (no autorizada)',
        'vigente' => 'Vigente',
        'no_autorizado' => 'No autorizado',
    ];

    protected $fillable = [
        'code',
        'label',
        'version',
        'honorario_usd_hh',
        'tarifa_usd_hh',
        'percentage',
        'currency',
        'source',
        'status',
        'effective_from',
        'effective_until',
        'notes',
    ];

    protected $casts = [
        'honorario_usd_hh' => 'decimal:2',
        'tarifa_usd_hh' => 'decimal:2',
        'percentage' => 'decimal:4',
        'effective_from' => 'date',
        'effective_until' => 'date',
    ];

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->orderByDesc('created_at');
    }

    public function isAuthorized(): bool
    {
        return $this->status === 'vigente';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'label', 'version', 'honorario_usd_hh', 'tarifa_usd_hh', 'percentage', 'status'])
            ->logOnlyDirty()
            ->useLogName('rate_parameter')
            ->dontSubmitEmptyLogs();
    }
}
