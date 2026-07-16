<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public const DEFAULT_TIERS = [
        ['name' => 'برونزي', 'name_en' => 'Bronze', 'min_points' => 0, 'earn_multiplier' => 1.00, 'color' => 'bronze', 'sort_order' => 1],
        ['name' => 'فضي', 'name_en' => 'Silver', 'min_points' => 500, 'earn_multiplier' => 1.10, 'color' => 'silver', 'sort_order' => 2],
        ['name' => 'ذهبي', 'name_en' => 'Gold', 'min_points' => 2000, 'earn_multiplier' => 1.25, 'color' => 'gold', 'sort_order' => 3],
        ['name' => 'بلاتيني', 'name_en' => 'Platinum', 'min_points' => 5000, 'earn_multiplier' => 1.50, 'color' => 'platinum', 'sort_order' => 4],
    ];

    public function settingsFor(int $restaurantId): LoyaltySetting
    {
        return LoyaltySetting::firstOrCreate(
            ['restaurant_id' => $restaurantId],
            ['is_enabled' => true, 'earn_rate' => 0.001, 'redeem_rate' => 1, 'min_redeem_points' => 100, 'award_on_completion' => true],
        );
    }

    public function tiersFor(int $restaurantId): Collection
    {
        $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('min_points')->get();
        if ($tiers->isEmpty()) {
            foreach (self::DEFAULT_TIERS as $tier) {
                LoyaltyTier::create($tier + ['restaurant_id' => $restaurantId]);
            }
            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('min_points')->get();
        }
        return $tiers;
    }

    public function tierForPoints(int $restaurantId, int $points): ?LoyaltyTier
    {
        return $this->tiersFor($restaurantId)
            ->filter(fn($t) => $points >= $t->min_points)
            ->last();
    }

    public function awardForOrder(Order $order): ?LoyaltyTransaction
    {
        if (!$order->customer_id) return null;
        $customer = Customer::find($order->customer_id);
        if (!$customer) return null;

        $settings = $this->settingsFor($order->restaurant_id);
        if (!$settings->is_enabled || !$settings->award_on_completion) return null;

        $tier = $this->tierForPoints($order->restaurant_id, (int) $customer->loyalty_points);
        $multiplier = (float) ($tier?->earn_multiplier ?? 1);
        $points = (int) floor((float) $order->total * (float) $settings->earn_rate * $multiplier);
        if ($points <= 0) return null;

        return DB::transaction(function () use ($customer, $order, $points) {
            $customer->increment('loyalty_points', $points);
            return LoyaltyTransaction::create([
                'restaurant_id' => $order->restaurant_id,
                'customer_id' => $customer->id,
                'order_id' => $order->id,
                'type' => LoyaltyTransaction::TYPE_EARN,
                'points' => $points,
                'balance_after' => (int) $customer->fresh()->loyalty_points,
                'reason' => 'order.completed',
            ]);
        });
    }

    public function stats(int $restaurantId): array
    {
        $tiers = $this->tiersFor($restaurantId);
        $customers = Customer::where('restaurant_id', $restaurantId)->get(['id', 'loyalty_points', 'total_spent']);

        $distribution = $tiers->map(function ($tier, $i) use ($tiers, $customers) {
            $next = $tiers->get($i + 1);
            $count = $customers->filter(fn($c) => $c->loyalty_points >= $tier->min_points
                && (!$next || $c->loyalty_points < $next->min_points))->count();
            return [
                'tier_id' => $tier->id,
                'name' => $tier->name,
                'color' => $tier->color,
                'min_points' => $tier->min_points,
                'count' => $count,
            ];
        });

        return [
            'members' => $customers->where('loyalty_points', '>', 0)->count(),
            'total_points' => (int) $customers->sum('loyalty_points'),
            'total_spent' => (float) $customers->sum('total_spent'),
            'distribution' => $distribution->values(),
        ];
    }
}
