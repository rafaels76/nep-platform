<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceContract extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id',
        'service_request_id',
        'service_quotation_id',
        'operational_case_id',
        'reference',
        'status',
        'accepted_version',
        'terms',
        'accepted_at',
        'starts_at',
        'created_by',
    ];

    protected $casts = [
        'accepted_version' => 'integer',
        'terms' => 'array',
        'accepted_at' => 'datetime',
        'starts_at' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'service_quotation_id');
    }

    public function operationalCase(): BelongsTo
    {
        return $this->belongsTo(OperationalCase::class, 'operational_case_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'reference', 'accepted_version'])
            ->logOnlyDirty()
            ->useLogName('service_contract')
            ->dontSubmitEmptyLogs();
    }
}
