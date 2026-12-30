<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationCost extends Model
{
    use HasUlids;

    public const TYPES = [
        'directo' => 'Costo directo',
        'indirecto' => 'Costo indirecto / contingencia',
    ];

    protected $fillable = [
        'quotation_id',
        'sort_order',
        'type',
        'concept',
        'justification_source',
        'quantity',
        'unit_cost_usd',
        'total_usd',
        'control',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'quantity' => 'decimal:2',
        'unit_cost_usd' => 'decimal:2',
        'total_usd' => 'decimal:2',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'quotation_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
