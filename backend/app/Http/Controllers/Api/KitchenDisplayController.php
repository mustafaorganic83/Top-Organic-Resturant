<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KitchenDisplay;
use App\Services\KitchenDisplayService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KitchenDisplayController extends Controller
{
    public function __construct(
        protected KitchenDisplayService $displayService
    ) {}

    /**
     * Register/update kitchen display device
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'device_fingerprint' => 'nullable|string',
            'name' => 'required|string',
            'branch_id' => 'required|uuid|exists:branches,id',
            'assigned_stations' => 'nullable|array',
            'display_mode' => 'nullable|in:all,station,custom',
            'device_type' => 'nullable|string',
            'ip_address' => 'nullable|ip',
        ]);

        $display = KitchenDisplay::updateOrCreate(
            ['device_id' => $validated['device_id']],
            [
                'tenant_id' => tenant('id'),
                'branch_id' => $validated['branch_id'],
                'name' => $validated['name'],
                'device_fingerprint' => $validated['device_fingerprint'] ?? null,
                'assigned_stations' => $validated['assigned_stations'] ?? null,
                'display_mode' => $validated['display_mode'] ?? 'all',
                'device_type' => $validated['device_type'] ?? null,
                'ip_address' => $validated['ip_address'] ?? $request->ip(),
                'is_active' => true,
                'is_online' => true,
                'last_ping_at' => now(),
                'created_by' => auth()->id(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Display registered successfully',
            'data' => $display,
        ]);
    }

    /**
     * Ping (heartbeat) from display
     */
    public function ping(Request $request, string $displayId): JsonResponse
    {
        $display = KitchenDisplay::findOrFail($displayId);
        
        $display->update([
            'is_online' => true,
            'last_ping_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ping received',
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Sync display
     */
    public function sync(Request $request, string $displayId): JsonResponse
    {
        $validated = $request->validate([
            'last_sync_at' => 'nullable|date',
        ]);

        $display = KitchenDisplay::findOrFail($displayId);
        
        $queue = $this->displayService->getQueueForDisplay($displayId, [
            'statuses' => ['pending', 'preparing', 'cooking', 'ready'],
        ]);

        $display->update([
            'last_sync_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'queue' => $queue,
                'server_time' => now()->toIso8601String(),
                'display' => $display,
            ],
        ]);
    }

    /**
     * Update display settings
     */
    public function updateSettings(Request $request, string $displayId): JsonResponse
    {
        $validated = $request->validate([
            'assigned_stations' => 'nullable|array',
            'display_mode' => 'nullable|in:all,station,custom',
            'refresh_interval_seconds' => 'nullable|integer|min:1|max:60',
            'items_per_page' => 'nullable|integer|min:4|max:24',
            'show_completed' => 'nullable|boolean',
            'auto_advance' => 'nullable|boolean',
            'theme' => 'nullable|in:light,dark',
        ]);

        $display = KitchenDisplay::findOrFail($displayId);
        $display->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Settings updated',
            'data' => $display,
        ]);
    }

    /**
     * Deactivate display
     */
    public function deactivate(string $displayId): JsonResponse
    {
        $display = KitchenDisplay::findOrFail($displayId);
        
        $display->update([
            'is_active' => false,
            'is_online' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Display deactivated',
        ]);
    }

    /**
     * Get all displays for branch
     */
    public function index(Request $request): JsonResponse
    {
        $branchId = $request->input('branch_id', auth()->user()->branch_id);
        
        $displays = KitchenDisplay::where('branch_id', $branchId)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $displays,
        ]);
    }

    /**
     * Check for offline displays
     */
    public function checkOffline(Request $request): JsonResponse
    {
        $branchId = $request->input('branch_id', auth()->user()->branch_id);
        $thresholdMinutes = $request->input('threshold_minutes', 5);

        $offlineDisplays = KitchenDisplay::where('branch_id', $branchId)
            ->where('is_active', true)
            ->where(function ($query) use ($thresholdMinutes) {
                $query->where('last_ping_at', '<', now()->subMinutes($thresholdMinutes))
                    ->orWhereNull('last_ping_at');
            })
            ->get();

        // Mark as offline
        foreach ($offlineDisplays as $display) {
            $display->update(['is_online' => false]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'offline_count' => $offlineDisplays->count(),
                'offline_displays' => $offlineDisplays,
            ],
        ]);
    }
}
