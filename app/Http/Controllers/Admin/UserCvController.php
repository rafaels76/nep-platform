<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserCvController extends Controller
{
    /**
     * Muestra en línea el CV de un freelancer (solo administrador).
     */
    public function __invoke(User $user): StreamedResponse
    {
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
