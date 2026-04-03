<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    /**
     * Display a listing of public system settings.
     */
    public function index(): JsonResponse
    {
        $settings = SystemSetting::where('is_public', true)->get();
        
        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Public settings retrieved successfully'
        ]);
    }

    /**
     * Display the specified setting.
     */
    public function show(string $key): JsonResponse
    {
        $setting = SystemSetting::where('key', $key)
            ->where('is_public', true)
            ->first();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'Setting not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $setting,
            'message' => 'Setting retrieved successfully'
        ]);
    }
}
