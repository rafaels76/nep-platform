<?php

namespace App\Models;

use App\Enums\QuotationRoute;
use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceQuotation extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id',
        'service_request_id',
        'operational_case_id',
        'parent_quotation_id',
        'reference',
        'version',
        'status',
        'route',
        'title',
        'service_family_code',
        'service_module_code',
        'contact_name',
        'contact_role',
        'contact_email',
        'contact_phone',
        'need_objective',
        'scope',
        'exclusions',
        'expected_results',
        'client_inputs',
        'dependencies',
        'controls_review',
        'team_responsibilities',
        'start_condition',
        'duration',
        'end_condition',
        'participation_supervision',
        'availability_conditions',
        'modality',
        'valid_until',
        'currency',
        'tax_rate',
        'advance_pct',
        'collection_term_days',
        'balance_terms',
        'fiscal_treatment',
        'confidentiality_ip',
        'changes_cancellation',
        'start_conditions',
        'limits_excess',
        'reimbursables',
        'billing_method',
        'commercial_supplement',
        'alternate_base_price',
        'price_justification',
        'discount_usd',
        'coordination_pct',
        'other_charges_pct',
        'reference_sale_total',
        'honorarios_total',
        'direct_costs_total',
        'indirect_costs_total',
        'base_price',
        'net_price',
        'total_cost',
        'estimated_result',
        'margin_on_sale',
        'markup_on_cost',
        'tax_amount',
        'client_total',
        'advance_amount',
        'balance_amount',
        'calculation_status',
        'calculation_notes',
        'economic_rationale',
        'checks',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at',
        'issued_by',
        'issued_at',
        'accepted_at',
        'rejected_at',
        'cancelled_at',
        'snapshot',
    ];

    protected $attributes = [
        'status' => 'borrador',
        'route' => 'directa',
        'currency' => 'USD',
        'tax_rate' => 0,
        'advance_pct' => 0.5,
        'coordination_pct' => 0.05,
        'other_charges_pct' => 0.02,
        'collection_term_days' => 30,
        'calculation_status' => 'revisar',
    ];

    protected $casts = [
        'status' => QuotationStatus::class,
        'route' => QuotationRoute::class,
        'version' => 'integer',
        'collection_term_days' => 'integer',
        'tax_rate' => 'decimal:4',
        'advance_pct' => 'decimal:4',
        'coordination_pct' => 'decimal:4',
        'other_charges_pct' => 'decimal:4',
        'commercial_supplement' => 'decimal:2',
        'alternate_base_price' => 'decimal:2',
        'discount_usd' => 'decimal:2',
        'reference_sale_total' => 'decimal:2',
        'honorarios_total' => 'decimal:2',
        'direct_costs_total' => 'decimal:2',
        'indirect_costs_total' => 'decimal:2',
        'base_price' => 'decimal:2',
        'net_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'estimated_result' => 'decimal:2',
        'margin_on_sale' => 'decimal:4',
        'markup_on_cost' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'client_total' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'valid_until' => 'date',
        'approved_at' => 'datetime',
        'issued_at' => 'datetime',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'calculation_notes' => 'array',
        'checks' => 'array',
        'snapshot' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function operationalCase(): BelongsTo
    {
        return $this->belongsTo(OperationalCase::class, 'operational_case_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_quotation_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_quotation_id');
    }

    public function professionalLines(): HasMany
    {
        return $this->hasMany(QuotationProfessionalLine::class, 'quotation_id')->orderBy('sort_order');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(QuotationCost::class, 'quotation_id')->orderBy('sort_order');
    }

    public function directCosts(): HasMany
    {
        return $this->costs()->where('type', 'directo');
    }

    public function indirectCosts(): HasMany
    {
        return $this->costs()->where('type', 'indirecto');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(QuotationDeliverable::class, 'quotation_id')->orderBy('sort_order');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(QuotationMilestone::class, 'quotation_id')->orderBy('sort_order');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(QuotationApproval::class, 'quotation_id')->orderBy('decided_at');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(QuotationAcceptance::class, 'quotation_id')->orderBy('decided_at');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(ServiceContract::class, 'service_quotation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'title',
                'version',
                'valid_until',
                'approved_by',
                'accepted_at',
                'client_total',
                'net_price',
            ])
            ->logOnlyDirty()
            ->useLogName('quotation')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => 'Cotización creada',
                'updated' => 'Cotización actualizada',
                'deleted' => 'Cotización eliminada',
                default => $eventName,
            })
            ->dontSubmitEmptyLogs();
    }

    /**
     * Aislamiento por empresa. El personal interno (admin/OP03/Dirección) ve todas.
     */
    public function scopeVisibleTo(Builder $query, User $user, ?Company $company = null): Builder
    {
        if ($user->isInternalStaff()) {
            return $query;
        }

        $company ??= $user->activeCompany();

        if (! $company) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('company_id', $company->id);
    }

    public function displayReference(): string
    {
        return $this->reference.' · v'.$this->version;
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null
            && $this->valid_until->isPast()
            && ! $this->valid_until->isToday();
    }

    public function allChecksPassed(): bool
    {
        $checks = $this->checks ?? [];

        foreach (array_keys(self::REQUIRED_CHECKS) as $key) {
            if (empty($checks[$key])) {
                return false;
            }
        }

        return true;
    }

    public const REQUIRED_CHECKS = [
        'technical_base' => 'Base técnica y alcance verificados',
        'capacity' => 'Capacidad y competencias confirmadas (OP02/OP04/OP05)',
        'costs_no_duplication' => 'Parámetros, costos y no duplicidad verificados',
        'fiscal_margin' => 'Fiscalidad, liquidez y margen revisados',
        'contractual_conditions' => 'Condiciones contractuales revisadas',
    ];
}
