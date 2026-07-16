<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosController extends Controller
{
    use TenantScoped;

    public function menu(Request $request): JsonResponse
    {
        $categories = $this->applyTenant(MenuCategory::query(), $request)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $items = $this->applyTenant(MenuItem::query(), $request)
            ->where('is_available', true)
            ->with('variants:id,menu_item_id,name,price,is_default', 'modifiers:id,menu_item_id,name,price,is_required')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'categories' => $categories,
            'items' => $items,
        ]);
    }

    public function quickActions(Request $request): JsonResponse
    {
        return response()->json([
            'discounts' => [
                ['label' => 'خصم 5%', 'type' => 'percent', 'value' => 5],
                ['label' => 'خصم 10%', 'type' => 'percent', 'value' => 10],
                ['label' => 'خصم 15%', 'type' => 'percent', 'value' => 15],
            ],
            'payment_methods' => [
                ['key' => 'cash', 'label' => 'نقدي'],
                ['key' => 'card', 'label' => 'بطاقة'],
                ['key' => 'wallet', 'label' => 'محفظة'],
                ['key' => 'bank_transfer', 'label' => 'تحويل بنكي'],
            ],
        ]);
    }
}
