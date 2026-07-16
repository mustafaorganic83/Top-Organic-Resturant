<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Services\ForecastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIController extends Controller
{
    use TenantScoped;

    public function __construct(protected ForecastService $forecast) {}

    public function salesForecast(Request $request): JsonResponse
    {
        $data = $request->validate([
            'history' => ['sometimes', 'integer', 'min:7', 'max:180'],
            'horizon' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'window' => ['sometimes', 'integer', 'min:2', 'max:30'],
            'branch_id' => ['sometimes', 'integer'],
        ]);

        $result = $this->forecast->forecast(
            $this->tenantId($request),
            $request->integer('branch_id') ?: null,
            (int) ($data['history'] ?? 30),
            (int) ($data['horizon'] ?? 7),
            (int) ($data['window'] ?? 7),
        );

        return response()->json($result);
    }
}
