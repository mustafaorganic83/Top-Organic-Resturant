<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KitchenTimerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KitchenTimerController extends Controller
{
    public function __construct(
        protected KitchenTimerService $timerService
    ) {}

    /**
     * Create timer
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kitchen_queue_id' => 'required|uuid|exists:kitchen_queue,id',
            'order_item_id' => 'required|uuid|exists:order_items,id',
            'name' => 'required|string',
            'duration_seconds' => 'required|integer|min:1',
            'type' => 'nullable|in:prep,cook,rest,custom',
            'alert_enabled' => 'nullable|boolean',
            'alert_before_seconds' => 'nullable|integer|min:0',
        ]);

        $timer = $this->timerService->createTimer($validated);

        return response()->json([
            'success' => true,
            'message' => 'Timer created',
            'data' => $timer,
        ], 201);
    }

    /**
     * Start timer
     */
    public function start(string $timerId): JsonResponse
    {
        $timer = $this->timerService->startTimer($timerId);

        return response()->json([
            'success' => true,
            'message' => 'Timer started',
            'data' => $timer,
        ]);
    }

    /**
     * Pause timer
     */
    public function pause(string $timerId): JsonResponse
    {
        $timer = $this->timerService->pauseTimer($timerId);

        return response()->json([
            'success' => true,
            'message' => 'Timer paused',
            'data' => $timer,
        ]);
    }

    /**
     * Resume timer
     */
    public function resume(string $timerId): JsonResponse
    {
        $timer = $this->timerService->resumeTimer($timerId);

        return response()->json([
            'success' => true,
            'message' => 'Timer resumed',
            'data' => $timer,
        ]);
    }

    /**
     * Complete timer
     */
    public function complete(string $timerId): JsonResponse
    {
        $timer = $this->timerService->completeTimer($timerId);

        return response()->json([
            'success' => true,
            'message' => 'Timer completed',
            'data' => $timer,
        ]);
    }

    /**
     * Cancel timer
     */
    public function cancel(string $timerId): JsonResponse
    {
        $timer = $this->timerService->cancelTimer($timerId);

        return response()->json([
            'success' => true,
            'message' => 'Timer cancelled',
            'data' => $timer,
        ]);
    }

    /**
     * Get active timers for queue item
     */
    public function getActiveTimers(Request $request, string $queueItemId): JsonResponse
    {
        $timers = $this->timerService->getActiveTimers($queueItemId);

        return response()->json([
            'success' => true,
            'data' => $timers,
        ]);
    }

    /**
     * Get running timers for branch
     */
    public function getRunningTimers(Request $request): JsonResponse
    {
        $branchId = $request->input('branch_id', auth()->user()->branch_id);
        $timers = $this->timerService->getRunningTimers($branchId);

        return response()->json([
            'success' => true,
            'data' => $timers,
        ]);
    }

    /**
     * Add time to timer
     */
    public function addTime(Request $request, string $timerId): JsonResponse
    {
        $validated = $request->validate([
            'additional_seconds' => 'required|integer|min:1',
        ]);

        $timer = $this->timerService->addTime($timerId, $validated['additional_seconds']);

        return response()->json([
            'success' => true,
            'message' => 'Time added to timer',
            'data' => $timer,
        ]);
    }
}
