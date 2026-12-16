<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequestSelection extends Model
{
    use HasUlids;

    protected $fillable = [
        'service_request_id',
        'service_offering_id',
        'family_code',
        'family_name',
        'module_code',
        'module_name',
        'component_code',
        'component_name',
        'service_code',
        'service_name',
        'scope',
        'norm_code',
        'norm_name',
        'edition_label',
        'clause_code',
        'clause_title',
        'assistance_type',
        'document_class',
        'details',
        'snapshot',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(ServiceOffering::class, 'service_offering_id');
    }

    public function scopeLabel(): ?string
    {
        return CatalogOption::labelFor('alcance', $this->scope);
    }

    public function assistanceTypeLabel(): ?string
    {
        return CatalogOption::labelFor('tipo_asistencia', $this->assistance_type);
    }

    public function documentClassLabel(): ?string
    {
        return CatalogOption::labelFor('clase_documento', $this->document_class);
    }
}
