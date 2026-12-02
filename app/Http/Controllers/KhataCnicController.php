<?php

namespace App\Http\Controllers;

use App\Models\KhataAccount;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a khata customer's CNIC image (front/back) from private storage to authorized staff only.
 */
class KhataCnicController extends Controller
{
    public function __invoke(KhataAccount $khataAccount, string $side): StreamedResponse
    {
        Gate::authorize('view', $khataAccount);

        $path = $khataAccount->getAttribute("cnic_{$side}_path");

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
