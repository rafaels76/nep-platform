<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('solicitudes.ver');
    }

    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->can('solicitudes.ver')) {
            return false;
        }

        $company = $user->activeCompany();

        return $company !== null && $serviceRequest->company_id === $company->id;
    }

    public function create(User $user): bool
    {
        return $user->can('solicitudes.crear') && $user->activeCompany() !== null;
    }

    public function manage(User $user): bool
    {
        return $user->can('solicitudes.gestionar');
    }
}
