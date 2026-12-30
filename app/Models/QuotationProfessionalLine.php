<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationProfessionalLine extends Model
{
    use HasUlids;

    public const CATEGORIES = [
        'junior' => 'Junior',
        'intermedio' => 'Intermedio',
        'senior' => 'Senior',
        'critico' => 'Crítico',
    ];

    protected $fillable = [
        'quotation_id',
        'sort_order',
        'specialty',
        'category',
        'activity_period',
        'hours',
        'honorario_usd_hh',
        'tarifa_usd_hh',
        'cost_total',
        'sale_reference_total',
        'availability_evidence',
        'control',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'hours' => 'decimal:2',
        'honorario_usd_hh' => 'decimal:2',
        'tarifa_usd_hh' => 'decimal:2',
        'cost_total' => 'decimal:2',
        'sale_reference_total' => 'decimal:2',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'quotation_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
