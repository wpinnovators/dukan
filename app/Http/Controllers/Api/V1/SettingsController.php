<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    /**
     * Business settings (any signed-in staff member can read them).
     */
    public function show(): JsonResponse
    {
        return response()->json(['data' => Setting::allValues()]);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        Setting::store($request->settings());

        return response()->json(['data' => Setting::allValues()]);
    }
}
