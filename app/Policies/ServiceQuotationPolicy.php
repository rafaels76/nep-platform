<?php

namespace App\Policies;

use App\Models\ServiceQuotation;
use App\Models\User;

class ServiceQuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isInternalStaff()
            || $user->can('cotizaciones.ver')
            || $user->can('cotizaciones.gestionar');
    }

    public function view(User $user, ServiceQuotation $quotation): bool
    {
        if ($user->isInternalStaff()) {
            return true;
        }

        if (! $user->can('cotizaciones.ver')) {
            return false;
        }

        return $user->companies()->where('companies.id', $quotation->company_id)->exists();
    }

    public function manage(User $user): bool
    {
        return $user->isInternalStaff()
            || $user->can('cotizaciones.gestionar')
            || $user->can('cotizaciones.crear');
    }

    public function approve(User $user): bool
    {
        return $user->isInternalStaff() || $user->can('cotizaciones.aprobar');
    }

    public function issue(User $user): bool
    {
        return $user->isInternalStaff() || $user->can('cotizaciones.emitir');
    }

    public function accept(User $user, ServiceQuotation $quotation): bool
    {
        if (! $user->can('cotizaciones.aceptar')) {
            return false;
        }

        if ($user->isInternalStaff()) {
            return true;
        }

        return $user->companies()->where('companies.id', $quotation->company_id)->exists();
    }
}
