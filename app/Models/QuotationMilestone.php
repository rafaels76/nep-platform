<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationMilestone extends Model
{
    use HasUlids;

    protected $fillable = [
        'quotation_id',
        'sort_order',
        'name',
        'activity',
        'date_or_condition',
        'responsible',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(ServiceQuotation::class, 'quotation_id');
    }
}
