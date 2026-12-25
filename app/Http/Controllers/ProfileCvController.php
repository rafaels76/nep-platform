<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileCvController extends Controller
{
    /**
     * Muestra en línea el CV del propio freelancer autenticado.
     */
    public function __invoke(): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user->isSpecialist() && $user->hasCv(), 404);

        abort_unless(Storage::disk('local')->exists($user->cv_path), 404);

        return Storage::disk('local')->response(
            $user->cv_path,
            $user->cv_original_name,
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }
}
