<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    use TenantScoped;

    public function __construct(protected LoyaltyService $loyalty) {}

    public function index(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_if(!$restaurantId, 400, 'restaurant_id مطلوب');

        return response()->json([
            'settings' => $this->loyalty->settingsFor($restaurantId),
            'tiers' => $this->loyalty->tiersFor($restaurantId),
            'stats' => $this->loyalty->stats($restaurantId),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_if(!$restaurantId, 400, 'restaurant_id مطلوب');

        $data = $request->validate([
            'is_enabled' => ['sometimes', 'boolean'],
            'earn_rate' => ['sometimes', 'numeric', 'min:0'],
            'redeem_rate' => ['sometimes', 'numeric', 'min:0'],
            'min_redeem_points' => ['sometimes', 'integer', 'min:0'],
            'award_on_completion' => ['sometimes', 'boolean'],
        ]);

        $settings = $this->loyalty->settingsFor($restaurantId);
        $settings->update($data);
        return response()->json($settings->fresh());
    }

    public function storeTier(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_if(!$restaurantId, 400, 'restaurant_id مطلوب');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'name_en' => ['nullable', 'string', 'max:80'],
            'min_points' => ['required', 'integer', 'min:0'],
            'earn_multiplier' => ['required', 'numeric', 'min:0'],
            'color' => ['nullable', 'string', 'max:30'],
            'benefits' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);
        $data['restaurant_id'] = $restaurantId;

        return response()->json(LoyaltyTier::create($data), 201);
    }

    public function updateTier(Request $request, LoyaltyTier $tier): JsonResponse
    {
        $this->authorizeTenant($request, $tier->restaurant_id);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:80'],
            'min_points' => ['sometimes', 'integer', 'min:0'],
            'earn_multiplier' => ['sometimes', 'numeric', 'min:0'],
            'color' => ['sometimes', 'nullable', 'string', 'max:30'],
            'benefits' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
        ]);
        $tier->update($data);
        return response()->json($tier->fresh());
    }

    public function destroyTier(Request $request, LoyaltyTier $tier): JsonResponse
    {
        $this->authorizeTenant($request, $tier->restaurant_id);
        $tier->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function adjust(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeTenant($request, $customer->restaurant_id);
        $data = $request->validate([
            'points' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $customer->increment('loyalty_points', $data['points']);
        $tx = LoyaltyTransaction::create([
            'restaurant_id' => $customer->restaurant_id,
            'customer_id' => $customer->id,
            'type' => LoyaltyTransaction::TYPE_ADJUST,
            'points' => $data['points'],
            'balance_after' => (int) $customer->fresh()->loyalty_points,
            'reason' => $data['reason'] ?? 'manual.adjust',
        ]);
        return response()->json($tx, 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        $query = $this->applyTenant(LoyaltyTransaction::query()->with('customer:id,name,phone'), $request);
        if ($customerId = $request->integer('customer_id')) {
            $query->where('customer_id', $customerId);
        }
        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }

    private function authorizeTenant(Request $request, int $restaurantId): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id !== $restaurantId) {
            abort(403, 'غير مسموح');
        }
    }
}
