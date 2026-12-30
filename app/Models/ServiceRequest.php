<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceRequest extends Model
{
    use HasUlids, SoftDeletes, LogsActivity;

    protected $fillable = [
        'company_id',
        'created_by',
        'reference',
        'title',
        'status',
        'free_text',
        'filters',
        'snapshot',
        'request_hash',
        'converted_case_id',
        'reviewed_by',
        'reviewed_at',
        'converted_at',
        'status_reason',
    ];

    protected $attributes = [
        'status' => 'recibido',
    ];

    protected $casts = [
        'status' => ServiceRequestStatus::class,
        'filters' => 'array',
        'snapshot' => 'array',
        'reviewed_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function convertedCase(): BelongsTo
    {
        return $this->belongsTo(OperationalCase::class, 'converted_case_id');
    }

    public function selections(): HasMany
    {
        return $this->hasMany(ServiceRequestSelection::class)->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ServiceRequestAttachment::class)->orderBy('created_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(ServiceQuotation::class)->orderByDesc('version');
    }

    public function latestQuotation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServiceQuotation::class)->latestOfMany('version');
    }

    public function contract(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServiceContract::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'title', 'converted_case_id', 'reviewed_by', 'status_reason'])
            ->logOnlyDirty()
            ->useLogName('service_request')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'updated' => 'Solicitud actualizada',
                'deleted' => 'Solicitud eliminada',
                default => $eventName,
            })
            ->dontSubmitEmptyLogs();
    }

    /**
     * Aislamiento por empresa. El administrador global puede ver todas.
     */
    public function scopeVisibleTo(Builder $query, User $user, ?Company $company = null): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $company ??= $user->activeCompany();

        if (! $company) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('company_id', $company->id);
    }

    public function isConverted(): bool
    {
        return $this->converted_case_id !== null
            || $this->status === ServiceRequestStatus::Convertido;
    }

    public function canBeConverted(): bool
    {
        if ($this->isConverted() || $this->status === ServiceRequestStatus::Descartado) {
            return false;
        }

        if (in_array($this->status, [
            ServiceRequestStatus::EnCotizacion,
            ServiceRequestStatus::CotizacionRechazada,
        ], true)) {
            return false;
        }

        $latestQuotation = $this->relationLoaded('latestQuotation')
            ? $this->latestQuotation
            : $this->latestQuotation()->first();

        // Si existe una cotización OP03, la conversión solo procede cuando la
        // versión vigente fue aceptada por el cliente (y su contrato formalizado).
        if ($latestQuotation) {
            if ($latestQuotation->status === QuotationStatus::Aceptada) {
                return $this->status === ServiceRequestStatus::CotizacionAceptada;
            }

            if ($latestQuotation->status->isActive()) {
                return false;
            }

            // Cotización cancelada/reemplazada/vencida: solo procede la ruta
            // directa heredada si la solicitud volvió a estado clasificado.
            return $this->status === ServiceRequestStatus::Clasificado;
        }

        // Ruta directa heredada: requerimientos sin cotización pueden convertirse
        // manualmente por OP04, conforme al flujo previo del MVP.
        return true;
    }
}
