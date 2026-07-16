<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PhysicalCountService;
use App\Models\PhysicalCount;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PhysicalCountController extends Controller
{
    public function __construct(
        protected PhysicalCountService $physicalCountService
    ) {}

    /**
     * List all physical counts
     */
    public function index(Request $request): JsonResponse
    {
        $query = PhysicalCount::with(['warehouse', 'creator'])
            ->where('tenant_id', tenant('id'));

        if ($request->warehouse_id) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        $counts = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $counts,
        ]);
    }

    /**
     * Create new physical count
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|uuid|exists:warehouses,id',
            'type' => 'required|in:full,cycle,spot',
            'count_date' => 'nullable|date',
            'scheduled_date' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*' => 'uuid|exists:inventory_items,id',
            'notes' => 'nullable|string',
        ]);

        $count = $this->physicalCountService->createCount($validated);

        return response()->json([
            'success' => true,
            'message' => 'Physical count created successfully',
            'data' => $count->load('items.inventoryItem'),
        ], 201);
    }

    /**
     * Get physical count details
     */
    public function show(string $id): JsonResponse
    {
        $count = PhysicalCount::with(['warehouse', 'items.inventoryItem', 'creator'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $count,
        ]);
    }

    /**
     * Record counted quantity for item
     */
    public function recordCount(Request $request, string $countId, string $itemId): JsonResponse
    {
        $validated = $request->validate([
            'counted_quantity' => 'required|numeric|min:0',
            'counted_value' => 'nullable|numeric|min:0',
            'variance_reason' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $item = $this->physicalCountService->recordCount($countId, $itemId, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Count recorded successfully',
            'data' => $item,
        ]);
    }

    /**
     * Complete the physical count
     */
    public function complete(string $id): JsonResponse
    {
        $count = $this->physicalCountService->completeCount($id);

        return response()->json([
            'success' => true,
            'message' => 'Physical count completed',
            'data' => $count,
        ]);
    }

    /**
     * Approve and apply adjustments
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'approval_notes' => 'nullable|string',
        ]);

        $count = $this->physicalCountService->approveAndApply($id, $validated['approval_notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Physical count approved and adjustments applied',
            'data' => $count,
        ]);
    }

    /**
     * Get variance report
     */
    public function varianceReport(string $id): JsonResponse
    {
        $report = $this->physicalCountService->generateVarianceReport($id);

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    /**
     * Get items due for cycle count
     */
    public function itemsDueCycleCount(Request $request): JsonResponse
    {
        $warehouseId = $request->input('warehouse_id');
        $days = $request->input('days', 90);

        if (!$warehouseId) {
            return response()->json([
                'success' => false,
                'message' => 'warehouse_id is required',
            ], 400);
        }

        $items = $this->physicalCountService->getItemsDueForCycleCount($warehouseId, $days);

        return response()->json([
            'success' => true,
            'data' => $items,
            'summary' => [
                'total_items' => count($items),
            ],
        ]);
    }
}
