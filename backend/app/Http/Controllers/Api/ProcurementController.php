<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProcurementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProcurementController extends Controller
{
    public function __construct(
        private ProcurementService $procurementService
    ) {}

    // ============================================
    // PURCHASE REQUESTS
    // ============================================

    public function createPR(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'requested_date' => 'required|date',
            'required_by_date' => 'nullable|date|after:requested_date',
            'priority' => 'required|in:low,normal,high,urgent',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit' => 'required|string',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['requested_by'] = $request->user()->id;

        $pr = $this->procurementService->createPurchaseRequest($validated);

        return response()->json([
            'success' => true,
            'message' => 'Purchase request created',
            'data' => $pr,
        ], 201);
    }

    public function approvePR(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string',
        ]);

        $result = $this->procurementService->approvePurchaseRequest(
            $id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot approve purchase request',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase request approved',
        ]);
    }

    public function convertPRtoPO(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
        ]);

        $po = $this->procurementService->convertPRtoPO($id, $validated['supplier_id']);

        return response()->json([
            'success' => true,
            'message' => 'Purchase request converted to PO',
            'data' => $po,
        ]);
    }

    // ============================================
    // PURCHASE ORDERS
    // ============================================

    public function createPO(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'po_date' => 'required|date',
            'delivery_date' => 'nullable|date|after:po_date',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit' => 'required|string',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['created_by'] = $request->user()->id;

        $po = $this->procurementService->createPurchaseOrder($validated);

        return response()->json([
            'success' => true,
            'message' => 'Purchase order created',
            'data' => $po,
        ], 201);
    }

    public function approvePO(string $id, Request $request): JsonResponse
    {
        $result = $this->procurementService->approvePurchaseOrder($id, $request->user()->id);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot approve purchase order',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase order approved',
        ]);
    }

    public function sendPO(string $id): JsonResponse
    {
        $result = $this->procurementService->sendPOToSupplier($id);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot send unapproved purchase order',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase order sent to supplier',
        ]);
    }

    // ============================================
    // GOODS RECEIPT
    // ============================================

    public function createGRN(Request $request, string $poId): JsonResponse
    {
        $validated = $request->validate([
            'received_date' => 'required|date',
            'delivery_note_number' => 'nullable|string',
            'vehicle_number' => 'nullable|string',
            'driver_name' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.received_quantity' => 'required|numeric|min:0',
        ]);

        $validated['received_by'] = $request->user()->id;

        $grn = $this->procurementService->createGoodsReceipt($poId, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Goods receipt created',
            'data' => $grn,
        ], 201);
    }

    public function completeInspection(Request $request, string $grnId): JsonResponse
    {
        $validated = $request->validate([
            'result' => 'required|in:passed,failed',
            'notes' => 'nullable|string',
        ]);

        $result = $this->procurementService->completeInspection(
            $grnId,
            $validated['result'],
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Inspection completed',
        ]);
    }

    // ============================================
    // DASHBOARD
    // ============================================

    public function dashboard(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $data = $this->procurementService->getDashboardData($tenantId);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
