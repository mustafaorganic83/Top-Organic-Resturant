<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\PurchaseRecommendation;
use App\Models\Product;

class PurchaseRecommendationService extends AIService
{
    protected DemandPredictionService $demandService;

    public function __construct(DemandPredictionService $demandService)
    {
        parent::__construct();
        $this->demandService = $demandService;
    }

    /**
     * Generate purchase recommendations
     */
    public function generateRecommendations(string $tenantId): array
    {
        $lowStockPredictions = $this->demandService->getLowStockPredictions($tenantId);
        $recommendations = [];

        foreach ($lowStockPredictions as $prediction) {
            if ($prediction['urgency'] === 'high' || $prediction['urgency'] === 'medium') {
                $recommendation = $this->createRecommendation($tenantId, $prediction);
                $recommendations[] = $recommendation;
            }
        }

        return $recommendations;
    }

    /**
     * Create purchase recommendation for product
     */
    protected function createRecommendation(string $tenantId, array $prediction): PurchaseRecommendation
    {
        $product = Product::find($prediction['product_id']);
        
        // Calculate recommended quantity (2 weeks supply)
        $recommendedQuantity = round($prediction['predicted_7day_demand'] * 2);
        
        // Get supplier info
        $supplier = $this->getPreferredSupplier($tenantId, $product->id);
        
        // Calculate order value
        $unitCost = $this->getLatestUnitCost($tenantId, $product->id);
        $orderValue = $recommendedQuantity * $unitCost;
        
        // Determine order date based on lead time
        $leadTimeDays = $supplier['lead_time_days'] ?? 3;
        $orderDate = Carbon::now()->addDays(max(0, $prediction['days_until_stockout'] - $leadTimeDays));
        
        // Generate AI reasoning
        $reasoning = $this->generateReasoning($prediction, $recommendedQuantity, $leadTimeDays);
        
        return PurchaseRecommendation::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'product_id' => $product->id,
                'recommended_order_date' => $orderDate,
            ],
            [
                'recommended_quantity' => $recommendedQuantity,
                'recommended_order_value' => $orderValue,
                'expected_delivery_date' => $orderDate->copy()->addDays($leadTimeDays),
                'reasoning' => $reasoning,
                'confidence_score' => 85,
                'factors' => [
                    'current_stock' => $prediction['current_quantity'],
                    'predicted_demand' => $prediction['predicted_7day_demand'],
                    'days_until_stockout' => $prediction['days_until_stockout'],
                    'lead_time' => $leadTimeDays,
                    'supplier_id' => $supplier['id'] ?? null,
                ],
                'status' => 'pending',
            ]
        );
    }

    /**
     * Get preferred supplier for product
     */
    protected function getPreferredSupplier(string $tenantId, string $productId): array
    {
        $supplier = DB::table('purchase_order_items as poi')
            ->join('purchase_orders as po', 'poi.purchase_order_id', '=', 'po.id')
            ->join('suppliers as s', 'po.supplier_id', '=', 's.id')
            ->where('po.tenant_id', $tenantId)
            ->where('poi.product_id', $productId)
            ->where('po.status', 'completed')
            ->select('s.id', 's.name', 's.lead_time_days')
            ->selectRaw('COUNT(*) as order_count')
            ->groupBy('s.id', 's.name', 's.lead_time_days')
            ->orderByDesc('order_count')
            ->first();

        return $supplier ? (array) $supplier : ['lead_time_days' => 3];
    }

    /**
     * Get latest unit cost for product
     */
    protected function getLatestUnitCost(string $tenantId, string $productId): float
    {
        $cost = DB::table('purchase_order_items as poi')
            ->join('purchase_orders as po', 'poi.purchase_order_id', '=', 'po.id')
            ->where('po.tenant_id', $tenantId)
            ->where('poi.product_id', $productId)
            ->orderByDesc('po.created_at')
            ->value('poi.unit_price');

        return $cost ?? 0;
    }

    /**
     * Generate AI reasoning for recommendation
     */
    protected function generateReasoning(array $prediction, int $quantity, int $leadTime): string
    {
        $urgencyText = match($prediction['urgency']) {
            'high' => 'عاجل جداً',
            'medium' => 'عاجل',
            default => 'عادي',
        };

        return "توصية {$urgencyText}: المخزون الحالي ({$prediction['current_quantity']} وحدة) سينفد خلال {$prediction['days_until_stockout']} أيام. " .
               "الطلب المتوقع للأسبوع القادم: {$prediction['predicted_7day_demand']} وحدة. " .
               "يوصى بطلب {$quantity} وحدة لتغطية أسبوعين، مع الأخذ في الاعتبار مدة التوصيل ({$leadTime} أيام).";
    }

    /**
     * Get all pending recommendations
     */
    public function getPendingRecommendations(string $tenantId): array
    {
        return PurchaseRecommendation::where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->with('product')
            ->orderBy('recommended_order_date')
            ->get()
            ->toArray();
    }

    /**
     * Accept recommendation and create purchase order
     */
    public function acceptRecommendation(string $recommendationId): bool
    {
        $recommendation = PurchaseRecommendation::find($recommendationId);
        
        if (!$recommendation) {
            return false;
        }

        // TODO: Create actual purchase order
        $recommendation->update(['status' => 'accepted']);
        
        return true;
    }

    /**
     * Reject recommendation
     */
    public function rejectRecommendation(string $recommendationId, string $reason = ''): bool
    {
        $recommendation = PurchaseRecommendation::find($recommendationId);
        
        if (!$recommendation) {
            return false;
        }

        $recommendation->update([
            'status' => 'rejected',
            'reasoning' => ($recommendation->reasoning ?? '') . "\n\nRejected: " . $reason,
        ]);
        
        return true;
    }
}
