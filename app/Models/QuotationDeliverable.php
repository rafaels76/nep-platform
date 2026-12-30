<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationDeliverable extends Model
{
    use HasUlids;

    protected $fillable = [
        'quotation_id',
        'sort_order',
        'title',
        'acceptance_criteria',
        'accepted_by',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'quotation_id');
    }
}
