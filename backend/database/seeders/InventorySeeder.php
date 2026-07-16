<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Restaurant;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::where('slug', 'demo-restaurant')->first();
        if (!$restaurant) return;

        $suppliers = [
            ['name' => 'شركة الإمداد للحوم', 'phone' => '+9647710000001', 'contact_person' => 'سامي'],
            ['name' => 'مزرعة الخضار الطازجة', 'phone' => '+9647710000002', 'contact_person' => 'حسين'],
            ['name' => 'الألبان الذهبية', 'phone' => '+9647710000003', 'contact_person' => 'رنا'],
            ['name' => 'موزع المشروبات', 'phone' => '+9647710000004', 'contact_person' => 'يوسف'],
        ];
        foreach ($suppliers as $sup) {
            Supplier::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $sup['name']],
                array_merge($sup, ['restaurant_id' => $restaurant->id, 'is_active' => true, 'rating' => 4.5])
            );
        }

        $items = [
            ['name' => 'لحم بقري', 'category' => 'meat', 'unit' => 'kg', 'cost' => 18000, 'reorder' => 10, 'qty' => 50],
            ['name' => 'دجاج', 'category' => 'meat', 'unit' => 'kg', 'cost' => 6500, 'reorder' => 15, 'qty' => 80],
            ['name' => 'لحم خروف', 'category' => 'meat', 'unit' => 'kg', 'cost' => 22000, 'reorder' => 8, 'qty' => 30],
            ['name' => 'طماطم', 'category' => 'vegetables', 'unit' => 'kg', 'cost' => 1500, 'reorder' => 20, 'qty' => 60],
            ['name' => 'بصل', 'category' => 'vegetables', 'unit' => 'kg', 'cost' => 1200, 'reorder' => 15, 'qty' => 40],
            ['name' => 'خس', 'category' => 'vegetables', 'unit' => 'kg', 'cost' => 2000, 'reorder' => 10, 'qty' => 25],
            ['name' => 'بطاطس', 'category' => 'vegetables', 'unit' => 'kg', 'cost' => 1000, 'reorder' => 25, 'qty' => 100],
            ['name' => 'جبنة موزاريلا', 'category' => 'dairy', 'unit' => 'kg', 'cost' => 15000, 'reorder' => 5, 'qty' => 20],
            ['name' => 'حليب', 'category' => 'dairy', 'unit' => 'L', 'cost' => 2500, 'reorder' => 20, 'qty' => 60],
            ['name' => 'لبن', 'category' => 'dairy', 'unit' => 'kg', 'cost' => 2000, 'reorder' => 15, 'qty' => 40],
            ['name' => 'أرز عنبر', 'category' => 'grocery', 'unit' => 'kg', 'cost' => 3500, 'reorder' => 20, 'qty' => 80],
            ['name' => 'طحين', 'category' => 'grocery', 'unit' => 'kg', 'cost' => 1200, 'reorder' => 25, 'qty' => 100],
            ['name' => 'زيت طبخ', 'category' => 'grocery', 'unit' => 'L', 'cost' => 4500, 'reorder' => 10, 'qty' => 30],
            ['name' => 'كوكا كولا', 'category' => 'beverages', 'unit' => 'pcs', 'cost' => 750, 'reorder' => 50, 'qty' => 200],
            ['name' => 'ماء معدني', 'category' => 'beverages', 'unit' => 'pcs', 'cost' => 300, 'reorder' => 100, 'qty' => 500],
            ['name' => 'أكواب ورقية', 'category' => 'consumables', 'unit' => 'pcs', 'cost' => 50, 'reorder' => 200, 'qty' => 1000],
        ];

        $branches = Branch::where('restaurant_id', $restaurant->id)->get();

        foreach ($items as $itemData) {
            $item = InventoryItem::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $itemData['name']],
                [
                    'restaurant_id' => $restaurant->id,
                    'category' => $itemData['category'],
                    'unit' => $itemData['unit'],
                    'cost_per_unit' => $itemData['cost'],
                    'reorder_level' => $itemData['reorder'],
                    'reorder_quantity' => $itemData['reorder'] * 2,
                    'is_active' => true,
                ]
            );

            foreach ($branches as $branch) {
                Inventory::firstOrCreate(
                    ['branch_id' => $branch->id, 'inventory_item_id' => $item->id],
                    ['quantity' => $itemData['qty'], 'reserved_quantity' => 0]
                );
            }
        }
    }
}
