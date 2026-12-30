<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationApproval extends Model
{
    use HasUlids;

    protected $fillable = [
        'quotation_id',
        'user_id',
        'quotation_version',
        'decision',
        'authority',
        'comments',
        'checks',
        'decided_at',
    ];

    protected $casts = [
        'quotation_version' => 'integer',
        'checks' => 'array',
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
        return $this->decision === 'aprobada' ? 'Aprobada' : 'Rechazada';
    }
}
