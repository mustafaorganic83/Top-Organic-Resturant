<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RFQService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RFQController extends Controller
{
    public function __construct(
        private RFQService $rfqService
    ) {}

    /**
     * Get all RFQs
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        
        $query = \App\Models\RFQ::byTenant($tenantId);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $rfqs = $query->with(['items', 'quotations'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $rfqs,
        ]);
    }

    /**
     * Create new RFQ
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'issue_date' => 'required|date',
            'submission_deadline' => 'required|date|after:issue_date',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit' => 'required|string',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['created_by'] = $request->user()->id;

        $rfq = $this->rfqService->createRFQ($validated);

        return response()->json([
            'success' => true,
            'message' => 'RFQ created successfully',
            'data' => $rfq,
        ], 201);
    }

    /**
     * Get RFQ details
     */
    public function show(string $id): JsonResponse
    {
        $rfq = \App\Models\RFQ::with(['items', 'quotations.supplier'])->findOrFail($id);
        $statistics = $this->rfqService->getRFQStatistics($id);

        return response()->json([
            'success' => true,
            'data' => [
                'rfq' => $rfq,
                'statistics' => $statistics,
            ],
        ]);
    }

    /**
     * Issue RFQ to suppliers
     */
    public function issue(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'supplier_ids' => 'required|array|min:1',
            'supplier_ids.*' => 'exists:suppliers,id',
        ]);

        $result = $this->rfqService->issueRFQ($id, $validated['supplier_ids']);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot issue RFQ. Check RFQ status.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'RFQ issued successfully',
        ]);
    }

    /**
     * Submit quotation (from supplier)
     */
    public function submitQuotation(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'submission_date' => 'required|date',
            'valid_until' => 'required|date|after:submission_date',
            'delivery_days' => 'required|integer|min:1',
            'payment_terms' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.rfq_item_id' => 'required|exists:rfq_items,id',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|numeric|min:0',
        ]);

        $quotation = $this->rfqService->submitQuotation($id, $validated['supplier_id'], $validated);

        if (!$quotation) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot submit quotation. RFQ may be closed or supplier not invited.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Quotation submitted successfully',
            'data' => $quotation,
        ], 201);
    }

    /**
     * Compare quotations
     */
    public function compare(string $id): JsonResponse
    {
        $comparison = $this->rfqService->compareQuotations($id);

        return response()->json([
            'success' => true,
            'data' => $comparison,
        ]);
    }

    /**
     * Award RFQ to supplier
     */
    public function award(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
        ]);

        $result = $this->rfqService->awardRFQ($id, $validated['supplier_id']);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot award RFQ. Check status.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'RFQ awarded successfully',
        ]);
    }

    /**
     * Open quotations
     */
    public function open(string $id): JsonResponse
    {
        $result = $this->rfqService->openQuotations($id);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot open quotations. Deadline not reached or RFQ not in issued status.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Quotations opened for review',
        ]);
    }

    /**
     * Cancel RFQ
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string',
        ]);

        $result = $this->rfqService->cancelRFQ($id, $validated['reason']);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel closed RFQ.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'RFQ cancelled',
        ]);
    }
}
