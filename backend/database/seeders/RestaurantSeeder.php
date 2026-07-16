<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RestaurantSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin (لا ينتمي لأي مطعم)
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@restaurant-erp.com'],
            [
                'name' => 'مدير النظام',
                'phone' => '+9647700000000',
                'password' => 'password',
                'is_super_admin' => true,
                'is_active' => true,
            ]
        );
        setPermissionsTeamId(0);
        $superAdmin->syncRoles(['super_admin']);

        // مطعم تجريبي
        $restaurant = Restaurant::firstOrCreate(
            ['slug' => 'demo-restaurant'],
            [
                'name' => 'مطعم النخبة',
                'name_en' => 'Elite Restaurant',
                'email' => 'info@demo-restaurant.com',
                'phone' => '+9647701234567',
                'address' => 'بغداد - شارع فلسطين',
                'tax_number' => 'TAX-2024-001',
                'tax_rate' => 15.00,
                'currency' => 'IQD',
                'currency_symbol' => 'د.ع',
                'timezone' => 'Asia/Baghdad',
                'language' => 'ar',
                'is_active' => true,
                'subscription_plan' => 'premium',
                'subscription_expires_at' => now()->addYear(),
            ]
        );

        // مالك المطعم
        $owner = User::firstOrCreate(
            ['email' => 'owner@demo-restaurant.com'],
            [
                'name' => 'أحمد المالك',
                'phone' => '+9647701112222',
                'password' => 'password',
                'restaurant_id' => $restaurant->id,
                'is_active' => true,
            ]
        );
        setPermissionsTeamId($restaurant->id);
        $owner->syncRoles(['restaurant_owner']);

        // الفرع الرئيسي
        $branch = Branch::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'code' => 'BR-001'],
            [
                'name' => 'الفرع الرئيسي - فلسطين',
                'name_en' => 'Main Branch - Palestine St',
                'phone' => '+9647701234567',
                'email' => 'main@demo-restaurant.com',
                'address' => 'بغداد - شارع فلسطين - مقابل مول النخيل',
                'city' => 'بغداد',
                'country' => 'IQ',
                'latitude' => 33.3152,
                'longitude' => 44.3661,
                'opening_time' => '10:00',
                'closing_time' => '23:59',
                'delivery_fee' => 3000,
                'delivery_radius_km' => 10,
                'is_active' => true,
            ]
        );

        // فرع ثاني
        Branch::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'code' => 'BR-002'],
            [
                'name' => 'فرع الكرادة',
                'name_en' => 'Karada Branch',
                'phone' => '+9647707654321',
                'email' => 'karada@demo-restaurant.com',
                'address' => 'بغداد - الكرادة داخل',
                'city' => 'بغداد',
                'country' => 'IQ',
                'latitude' => 33.3000,
                'longitude' => 44.4200,
                'opening_time' => '11:00',
                'closing_time' => '23:00',
                'delivery_fee' => 2500,
                'delivery_radius_km' => 8,
                'is_active' => true,
            ]
        );

        // مدير الفرع
        $manager = User::firstOrCreate(
            ['email' => 'manager@demo-restaurant.com'],
            [
                'name' => 'محمد المدير',
                'phone' => '+9647703334444',
                'password' => 'password',
                'restaurant_id' => $restaurant->id,
                'is_active' => true,
            ]
        );
        $manager->branches()->syncWithoutDetaching([$branch->id]);
        setPermissionsTeamId($restaurant->id);
        $manager->syncRoles(['manager']);

        // كاشير
        $cashier = User::firstOrCreate(
            ['email' => 'cashier@demo-restaurant.com'],
            [
                'name' => 'علي الكاشير',
                'phone' => '+9647705556666',
                'password' => 'password',
                'restaurant_id' => $restaurant->id,
                'is_active' => true,
            ]
        );
        $cashier->branches()->syncWithoutDetaching([$branch->id]);
        $cashier->syncRoles(['cashier']);

        // شيف
        $chef = User::firstOrCreate(
            ['email' => 'chef@demo-restaurant.com'],
            [
                'name' => 'كريم الشيف',
                'phone' => '+9647707778888',
                'password' => 'password',
                'restaurant_id' => $restaurant->id,
                'is_active' => true,
            ]
        );
        $chef->branches()->syncWithoutDetaching([$branch->id]);
        $chef->syncRoles(['chef']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
