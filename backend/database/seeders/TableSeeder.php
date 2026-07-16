<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all();
        foreach ($branches as $branch) {
            for ($i = 1; $i <= 12; $i++) {
                RestaurantTable::firstOrCreate(
                    ['branch_id' => $branch->id, 'number' => (string) $i],
                    [
                        'name' => "طاولة $i",
                        'capacity' => $i <= 6 ? 4 : ($i <= 10 ? 6 : 8),
                        'zone' => $i <= 6 ? 'الصالة الرئيسية' : ($i <= 10 ? 'الحديقة' : 'VIP'),
                        'status' => 'available',
                        'shape' => $i % 3 === 0 ? 'round' : 'square',
                        'position_x' => (($i - 1) % 4) * 120 + 50,
                        'position_y' => intdiv($i - 1, 4) * 120 + 50,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
