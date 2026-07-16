<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::where('slug', 'demo-restaurant')->first();
        if (!$restaurant) return;

        $categoriesData = [
            ['name' => 'المطبخ العراقي', 'name_en' => 'Iraqi Cuisine', 'icon' => '🍛', 'color' => '#D97706', 'cuisine_type' => 'iraqi', 'sort_order' => 1],
            ['name' => 'المشويات', 'name_en' => 'Grills', 'icon' => '🥩', 'color' => '#DC2626', 'cuisine_type' => 'grill', 'sort_order' => 2],
            ['name' => 'المطبخ الخليجي', 'name_en' => 'Gulf Cuisine', 'icon' => '🍚', 'color' => '#059669', 'cuisine_type' => 'gulf', 'sort_order' => 3],
            ['name' => 'المطبخ الإيطالي', 'name_en' => 'Italian', 'icon' => '🍕', 'color' => '#16A34A', 'cuisine_type' => 'italian', 'sort_order' => 4],
            ['name' => 'الوجبات السريعة', 'name_en' => 'Fast Food', 'icon' => '🍔', 'color' => '#EA580C', 'cuisine_type' => 'fastfood', 'sort_order' => 5],
            ['name' => 'المأكولات البحرية', 'name_en' => 'Seafood', 'icon' => '🐟', 'color' => '#0284C7', 'cuisine_type' => 'seafood', 'sort_order' => 6],
            ['name' => 'الحلويات', 'name_en' => 'Desserts', 'icon' => '🍰', 'color' => '#DB2777', 'cuisine_type' => 'dessert', 'sort_order' => 7],
            ['name' => 'المشروبات الساخنة', 'name_en' => 'Hot Drinks', 'icon' => '☕', 'color' => '#7C2D12', 'cuisine_type' => 'beverages', 'sort_order' => 8],
            ['name' => 'المشروبات الباردة', 'name_en' => 'Cold Drinks', 'icon' => '🥤', 'color' => '#0891B2', 'cuisine_type' => 'beverages', 'sort_order' => 9],
            ['name' => 'العصائر', 'name_en' => 'Juices', 'icon' => '🧃', 'color' => '#CA8A04', 'cuisine_type' => 'beverages', 'sort_order' => 10],
        ];

        foreach ($categoriesData as $catData) {
            MenuCategory::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $catData['name']],
                array_merge($catData, ['restaurant_id' => $restaurant->id, 'is_active' => true])
            );
        }

        $iraqi = MenuCategory::where('restaurant_id', $restaurant->id)->where('cuisine_type', 'iraqi')->first();
        $grill = MenuCategory::where('restaurant_id', $restaurant->id)->where('cuisine_type', 'grill')->first();
        $italian = MenuCategory::where('restaurant_id', $restaurant->id)->where('cuisine_type', 'italian')->first();
        $dessert = MenuCategory::where('restaurant_id', $restaurant->id)->where('cuisine_type', 'dessert')->first();
        $hot = MenuCategory::where('restaurant_id', $restaurant->id)->where('cuisine_type', 'beverages')->where('name', 'المشروبات الساخنة')->first();

        $items = [
            ['cat' => $iraqi, 'name' => 'قوزي عراقي', 'name_en' => 'Iraqi Quzi', 'price' => 25000, 'cost' => 12000, 'calories' => 850, 'time' => 25, 'station' => 'grill'],
            ['cat' => $iraqi, 'name' => 'تشريب باگلة', 'name_en' => 'Bagela Tashreeb', 'price' => 12000, 'cost' => 5000, 'calories' => 620, 'time' => 20, 'station' => 'hot'],
            ['cat' => $iraqi, 'name' => 'كباب عراقي', 'name_en' => 'Iraqi Kebab', 'price' => 18000, 'cost' => 9000, 'calories' => 720, 'time' => 20, 'station' => 'grill'],
            ['cat' => $iraqi, 'name' => 'دولمة', 'name_en' => 'Dolma', 'price' => 15000, 'cost' => 6500, 'calories' => 580, 'time' => 30, 'station' => 'hot'],
            ['cat' => $grill, 'name' => 'تكة لحم', 'name_en' => 'Beef Tikka', 'price' => 22000, 'cost' => 11000, 'calories' => 680, 'time' => 18, 'station' => 'grill'],
            ['cat' => $grill, 'name' => 'تكة دجاج', 'name_en' => 'Chicken Tikka', 'price' => 17000, 'cost' => 7500, 'calories' => 540, 'time' => 15, 'station' => 'grill'],
            ['cat' => $grill, 'name' => 'مشاوي مشكلة', 'name_en' => 'Mixed Grill', 'price' => 35000, 'cost' => 17000, 'calories' => 1100, 'time' => 25, 'station' => 'grill'],
            ['cat' => $italian, 'name' => 'بيتزا مارگريتا', 'name_en' => 'Margherita Pizza', 'price' => 14000, 'cost' => 5500, 'calories' => 720, 'time' => 18, 'station' => 'cold'],
            ['cat' => $italian, 'name' => 'پاستا ألفريدو', 'name_en' => 'Alfredo Pasta', 'price' => 13000, 'cost' => 4800, 'calories' => 650, 'time' => 15, 'station' => 'hot'],
            ['cat' => $italian, 'name' => 'لازانيا', 'name_en' => 'Lasagna', 'price' => 16000, 'cost' => 6800, 'calories' => 780, 'time' => 22, 'station' => 'hot'],
            ['cat' => $dessert, 'name' => 'كنافة بالجبن', 'name_en' => 'Cheese Kunafa', 'price' => 8000, 'cost' => 2500, 'calories' => 420, 'time' => 10, 'station' => 'dessert'],
            ['cat' => $dessert, 'name' => 'تيراميسو', 'name_en' => 'Tiramisu', 'price' => 9000, 'cost' => 3200, 'calories' => 450, 'time' => 5, 'station' => 'dessert'],
            ['cat' => $hot, 'name' => 'قهوة عربية', 'name_en' => 'Arabic Coffee', 'price' => 3000, 'cost' => 800, 'calories' => 5, 'time' => 5, 'station' => 'drinks'],
            ['cat' => $hot, 'name' => 'شاي عراقي', 'name_en' => 'Iraqi Tea', 'price' => 2000, 'cost' => 400, 'calories' => 10, 'time' => 3, 'station' => 'drinks'],
            ['cat' => $hot, 'name' => 'كابتشينو', 'name_en' => 'Cappuccino', 'price' => 5000, 'cost' => 1500, 'calories' => 120, 'time' => 5, 'station' => 'drinks'],
        ];

        foreach ($items as $i => $item) {
            if (!$item['cat']) continue;
            MenuItem::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $item['name']],
                [
                    'restaurant_id' => $restaurant->id,
                    'category_id' => $item['cat']->id,
                    'name_en' => $item['name_en'],
                    'description' => 'وصف ' . $item['name'] . ' - طبق شهي ومميز يحضّر بأجود المكونات',
                    'price' => $item['price'],
                    'cost' => $item['cost'],
                    'calories' => $item['calories'],
                    'preparation_time' => $item['time'],
                    'kitchen_station' => $item['station'],
                    'is_available' => true,
                    'is_featured' => $i < 4,
                    'sort_order' => $i,
                    'tags' => ['popular'],
                ]
            );
        }
    }
}
