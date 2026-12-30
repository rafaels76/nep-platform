<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationAcceptance extends Model
{
    use HasUlids;

    protected $fillable = [
        'quotation_id',
        'user_id',
        'quotation_version',
        'decision',
        'accepted_by_name',
        'accepted_by_position',
        'comments',
        'evidence_path',
        'evidence_original_name',
        'decided_at',
    ];

    protected $casts = [
        'quotation_version' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'quotation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decisionLabel(): string
    {
        return match ($this->decision) {
            'aceptada' => 'Aceptada',
            'rechazada' => 'Rechazada',
            'cambios_solicitados' => 'Cambios solicitados',
            default => $this->decision,
        };
    }
}
