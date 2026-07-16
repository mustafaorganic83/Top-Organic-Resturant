<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WaitingListService;
use App\Models\WaitingList;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WaitingListController extends Controller
{
    public function __construct(
        protected WaitingListService $waitingListService
    ) {}

    /**
     * Get waiting list
     */
    public function index(Request $request): JsonResponse
    {
        $query = WaitingList::where('branch_id', $request->branch_id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'waiting');
        }

        $entries = $query->orderBy('position')->get();

        return response()->json([
            'success' => true,
            'data' => $entries,
        ]);
    }

    /**
     * Get queue status
     */
    public function status(Request $request): JsonResponse
    {
        $status = $this->waitingListService->getQueueStatus($request->branch_id);

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    /**
     * Add to waiting list
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|uuid',
            'restaurant_id' => 'required|uuid',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'party_size' => 'required|integer|min:1|max:50',
            'area_preference' => 'nullable|in:indoor,outdoor,vip,any',
            'special_requests' => 'nullable|string',
            'send_sms' => 'nullable|boolean',
        ]);

        try {
            $entry = $this->waitingListService->addToWaitingList($validated);

            return response()->json([
                'success' => true,
                'message' => 'Added to waiting list successfully',
                'data' => $entry,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add to waiting list',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark as ready
     */
    public function ready(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => 'nullable|uuid',
        ]);

        try {
            $entry = $this->waitingListService->markAsReady($id, $validated['table_id'] ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Marked as ready and customer notified',
                'data' => $entry,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark as ready',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark as seated
     */
    public function seat(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => 'required|uuid',
        ]);

        try {
            $entry = $this->waitingListService->markAsSeated($id, $validated['table_id']);

            return response()->json([
                'success' => true,
                'message' => 'Customer seated successfully',
                'data' => $entry,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to seat customer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove from waiting list
     */
    public function remove(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|in:left,no_show',
        ]);

        try {
            $entry = $this->waitingListService->removeFromWaitingList($id, $validated['reason'] ?? 'left');

            return response()->json([
                'success' => true,
                'message' => 'Removed from waiting list',
                'data' => $entry,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove from waiting list',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
