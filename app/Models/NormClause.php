<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NormClause extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'norm_edition_id',
        'code',
        'title',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function edition(): BelongsTo
    {
        return $this->belongsTo(NormEdition::class, 'norm_edition_id');
    }
}
