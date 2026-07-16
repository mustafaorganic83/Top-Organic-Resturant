<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::where('slug', 'demo-restaurant')->first();
        if (!$restaurant) return;

        $branches = Branch::where('restaurant_id', $restaurant->id)->get();
        $menuItems = MenuItem::where('restaurant_id', $restaurant->id)->where('is_available', true)->get();
        $cashier = User::where('email', 'cashier@demo-restaurant.com')->first();
        if ($branches->isEmpty() || $menuItems->isEmpty()) return;

        $customers = $this->seedCustomers($restaurant->id);

        $taxRate = (float) $restaurant->tax_rate / 100;
        $orderSeq = (int) Order::max('id') + 1;

        for ($d = 29; $d >= 0; $d--) {
            $date = now()->subDays($d);
            $isToday = $d === 0;
            $orderCount = $isToday ? rand(8, 14) : rand(10, 25);

            for ($i = 0; $i < $orderCount; $i++) {
                $branch = $branches->random();
                $type = $this->pickType();
                $hour = $isToday
                    ? rand(10, min(23, max(11, now()->hour)))
                    : rand(10, 23);
                $createdAt = $date->copy()->setTime($hour, rand(0, 59), rand(0, 59));

                $status = $this->pickStatus($isToday, $createdAt);
                $itemsCount = rand(1, 5);
                $orderItemsData = [];
                $subtotal = 0;
                for ($k = 0; $k < $itemsCount; $k++) {
                    $mi = $menuItems->random();
                    $qty = rand(1, 3);
                    $unitPrice = (float) $mi->price;
                    $lineTotal = $unitPrice * $qty;
                    $subtotal += $lineTotal;
                    $orderItemsData[] = [
                        'menu_item_id' => $mi->id,
                        'name' => $mi->name,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'modifiers_total' => 0,
                        'total' => $lineTotal,
                        'status' => $status === Order::STATUS_CANCELLED ? 'cancelled'
                            : ($status === Order::STATUS_COMPLETED ? 'served' : 'pending'),
                    ];
                }

                $deliveryFee = $type === Order::TYPE_DELIVERY ? (float) $branch->delivery_fee : 0;
                $tax = round($subtotal * $taxRate, 2);
                $total = round($subtotal + $tax + $deliveryFee, 2);
                $paymentStatus = in_array($status, [Order::STATUS_COMPLETED, Order::STATUS_READY], true)
                    ? Order::PAYMENT_PAID
                    : ($status === Order::STATUS_CANCELLED ? Order::PAYMENT_REFUNDED : Order::PAYMENT_PENDING);

                $customer = rand(0, 100) < 70 ? $customers->random() : null;

                $order = Order::create([
                    'restaurant_id' => $restaurant->id,
                    'branch_id' => $branch->id,
                    'order_number' => 'ORD-'.str_pad((string) $orderSeq++, 6, '0', STR_PAD_LEFT),
                    'type' => $type,
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'customer_id' => $customer?->id,
                    'customer_name' => $customer?->name,
                    'customer_phone' => $customer?->phone,
                    'user_id' => $cashier?->id,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'delivery_fee' => $deliveryFee,
                    'total' => $total,
                    'paid_amount' => $paymentStatus === Order::PAYMENT_PAID ? $total : 0,
                    'payment_method' => $paymentStatus === Order::PAYMENT_PAID ? collect(['cash', 'card'])->random() : null,
                    'guest_count' => $type === Order::TYPE_DINE_IN ? rand(1, 5) : 1,
                    'placed_at' => $createdAt,
                    'completed_at' => $status === Order::STATUS_COMPLETED ? $createdAt->copy()->addMinutes(rand(20, 60)) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                foreach ($orderItemsData as $oi) {
                    OrderItem::create(array_merge($oi, ['order_id' => $order->id, 'created_at' => $createdAt, 'updated_at' => $createdAt]));
                }
            }
        }
    }

    private function seedCustomers(int $restaurantId)
    {
        $names = [
            ['أحمد علي', '+9647811111001'], ['فاطمة حسن', '+9647811111002'],
            ['محمد إبراهيم', '+9647811111003'], ['زينب كريم', '+9647811111004'],
            ['علي الجبوري', '+9647811111005'], ['نور الهدى', '+9647811111006'],
            ['حسين كاظم', '+9647811111007'], ['مريم سعيد', '+9647811111008'],
            ['عمر فاروق', '+9647811111009'], ['سارة خالد', '+9647811111010'],
            ['ياسر النعيمي', '+9647811111011'], ['ليلى الموسوي', '+9647811111012'],
            ['طارق الزيدي', '+9647811111013'], ['رنا الصافي', '+9647811111014'],
            ['كرار حيدر', '+9647811111015'], ['هدى عباس', '+9647811111016'],
            ['سيف الدين', '+9647811111017'], ['آية محمود', '+9647811111018'],
            ['وليد الربيعي', '+9647811111019'], ['دلال عبدالله', '+9647811111020'],
        ];
        foreach ($names as [$name, $phone]) {
            Customer::firstOrCreate(
                ['restaurant_id' => $restaurantId, 'phone' => $phone],
                ['name' => $name, 'city' => 'بغداد', 'loyalty_points' => rand(0, 500), 'is_active' => true]
            );
        }
        return Customer::where('restaurant_id', $restaurantId)->get();
    }

    private function pickType(): string
    {
        $r = rand(1, 100);
        if ($r <= 50) return Order::TYPE_DINE_IN;
        if ($r <= 80) return Order::TYPE_TAKEAWAY;
        return Order::TYPE_DELIVERY;
    }

    private function pickStatus(bool $isToday, Carbon $createdAt): string
    {
        if (!$isToday) {
            return rand(1, 100) <= 92 ? Order::STATUS_COMPLETED : Order::STATUS_CANCELLED;
        }
        $minutesAgo = $createdAt->diffInMinutes(now());
        if ($minutesAgo < 10) return Order::STATUS_NEW;
        if ($minutesAgo < 25) return Order::STATUS_PREPARING;
        if ($minutesAgo < 40) return Order::STATUS_READY;
        if ($minutesAgo < 60) return Order::STATUS_OUT_FOR_DELIVERY;
        return rand(1, 100) <= 90 ? Order::STATUS_COMPLETED : Order::STATUS_CANCELLED;
    }
}
