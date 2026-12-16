<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceRequestAttachmentController extends Controller
{
    public function __invoke(ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->service_request_id === $serviceRequest->id, 404);

        $user = auth()->user();

        abort_unless(
            $user->isAdmin() || $user->can('solicitudes.ver'),
            403
        );

        if (! $user->isAdmin()) {
            $company = $user->activeCompany();

            abort_unless($company && $serviceRequest->company_id === $company->id, 404);
        }

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
