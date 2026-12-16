<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NormEdition extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'norm_id',
        'label',
        'year',
        'is_active',
    ];

    protected $casts = [
        'year' => 'integer',
        'is_active' => 'boolean',
    ];

    public function norm(): BelongsTo
    {
        return $this->belongsTo(Norm::class);
    }

    public function clauses(): HasMany
    {
        return $this->hasMany(NormClause::class)->orderBy('sort_order');
    }
}
