<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\SupplierEvaluation;
use App\Models\SupplierContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class SupplierService
{
    /**
     * Create new supplier
     */
    public function createSupplier(array $data): Supplier
    {
        return DB::transaction(function () use ($data) {
            $supplier = Supplier::create($data);

            // Create primary contact if provided
            if (!empty($data['primary_contact'])) {
                $supplier->contacts()->create(array_merge(
                    $data['primary_contact'],
                    ['is_primary' => true]
                ));
            }

            return $supplier->load('contacts');
        });
    }

    /**
     * Update supplier
     */
    public function updateSupplier(string $supplierId, array $data): Supplier
    {
        $supplier = Supplier::findOrFail($supplierId);
        $supplier->update($data);

        return $supplier->fresh();
    }

    /**
     * Evaluate supplier performance
     */
    public function evaluateSupplier(string $supplierId, array $evaluationData): SupplierEvaluation
    {
        $supplier = Supplier::findOrFail($supplierId);

        // Calculate overall score
        $criteria = [
            'quality_score',
            'delivery_score',
            'pricing_score',
            'service_score',
            'compliance_score'
        ];

        $totalScore = 0;
        $count = 0;

        foreach ($criteria as $criterion) {
            if (isset($evaluationData[$criterion]) && $evaluationData[$criterion] !== null) {
                $totalScore += $evaluationData[$criterion];
                $count++;
            }
        }

        $overallScore = $count > 0 ? ($totalScore / $count) * 10 : 0;
        $evaluationData['overall_score'] = $overallScore;

        // Calculate rejection rate
        if (isset($evaluationData['total_orders']) && $evaluationData['total_orders'] > 0) {
            $evaluationData['rejection_rate'] = 
                ($evaluationData['quality_issues'] / $evaluationData['total_orders']) * 100;
        }

        $evaluation = $supplier->evaluations()->create($evaluationData);

        // Update supplier's performance score
        $supplier->updatePerformanceScore();

        return $evaluation;
    }

    /**
     * Get top suppliers by rating
     */
    public function getTopSuppliers(string $tenantId, int $limit = 10): Collection
    {
        return Supplier::byTenant($tenantId)
            ->topRated()
            ->limit($limit)
            ->get();
    }

    /**
     * Get suppliers by category
     */
    public function getSuppliersByCategory(string $tenantId, string $category): Collection
    {
        return Supplier::byTenant($tenantId)
            ->active()
            ->whereJsonContains('supply_categories', $category)
            ->get();
    }

    /**
     * Blacklist supplier
     */
    public function blacklistSupplier(string $supplierId, string $reason): bool
    {
        $supplier = Supplier::findOrFail($supplierId);

        return $supplier->update([
            'status' => 'blacklisted',
            'blacklist_reason' => $reason,
        ]);
    }

    /**
     * Activate supplier
     */
    public function activateSupplier(string $supplierId): bool
    {
        $supplier = Supplier::findOrFail($supplierId);

        return $supplier->update([
            'status' => 'active',
            'blacklist_reason' => null,
        ]);
    }

    /**
     * Create supplier contract
     */
    public function createContract(string $supplierId, array $contractData): SupplierContract
    {
        $supplier = Supplier::findOrFail($supplierId);

        $contractData['supplier_id'] = $supplierId;
        $contractData['duration_months'] = 
            $contractData['start_date']->diffInMonths($contractData['end_date']);

        return $supplier->contracts()->create($contractData);
    }

    /**
     * Get expiring contracts
     */
    public function getExpiringContracts(string $tenantId, int $daysAhead = 30): Collection
    {
        $endDate = now()->addDays($daysAhead)->toDateString();

        return SupplierContract::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereBetween('end_date', [now()->toDateString(), $endDate])
            ->with('supplier')
            ->get();
    }

    /**
     * Renew contract
     */
    public function renewContract(string $contractId, int $months): SupplierContract
    {
        $contract = SupplierContract::findOrFail($contractId);

        $newContract = $contract->replicate();
        $newContract->start_date = $contract->end_date->addDay();
        $newContract->end_date = $newContract->start_date->copy()->addMonths($months);
        $newContract->duration_months = $months;
        $newContract->status = 'active';
        $newContract->save();

        $contract->update(['status' => 'renewed']);

        return $newContract;
    }

    /**
     * Get supplier statistics
     */
    public function getSupplierStatistics(string $supplierId): array
    {
        $supplier = Supplier::with(['purchaseOrders', 'evaluations'])->findOrFail($supplierId);

        $totalOrders = $supplier->purchaseOrders()->count();
        $totalValue = $supplier->purchaseOrders()->sum('total_amount');
        $avgOrderValue = $totalOrders > 0 ? $totalValue / $totalOrders : 0;
        
        $recentEvaluations = $supplier->evaluations()->latest()->limit(5)->get();
        $avgScore = $recentEvaluations->avg('overall_score') ?? 0;

        return [
            'total_orders' => $totalOrders,
            'total_value' => $totalValue,
            'average_order_value' => $avgOrderValue,
            'average_evaluation_score' => $avgScore,
            'rating' => $supplier->rating,
            'performance_score' => $supplier->performance_score,
            'has_active_contract' => $supplier->hasActiveContract(),
        ];
    }
}
