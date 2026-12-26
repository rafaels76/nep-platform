<?php

namespace App\Http\Controllers;

use App\Models\CaseAttachment;
use App\Models\OperationalCase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseAttachmentController extends Controller
{
    public function __invoke(OperationalCase $case, CaseAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->case_id === $case->id, 404);

        $user = auth()->user();

        abort_unless($user->can('casos.ver'), 403);

        abort_unless(
            $user->isAdmin() || OperationalCase::visibleTo($user)->whereKey($case->id)->exists(),
            404
        );

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
