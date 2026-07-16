<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use App\Models\NotificationLog;
use App\Services\Notifications\NotificationManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationsController extends Controller
{
    use TenantScoped;

    public function __construct(protected NotificationManager $manager) {}

    public function index(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_unless($restaurantId, 422, 'restaurant_id مطلوب');
        $settings = IntegrationSetting::where('restaurant_id', $restaurantId)->get()->keyBy('channel');

        return response()->json([
            'settings' => $settings,
            'available' => [
                'whatsapp' => array_keys(config('integrations.whatsapp.providers', [])),
                'sms' => array_keys(config('integrations.sms.providers', [])),
                'payment' => array_keys(config('integrations.payment.providers', [])),
            ],
            'events' => config('integrations.events', []),
        ]);
    }

    public function update(Request $request, string $channel): JsonResponse
    {
        abort_unless(in_array($channel, ['whatsapp', 'sms', 'payment'], true), 422, 'قناة غير معروفة');
        $data = $request->validate([
            'provider' => ['required', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'config' => ['nullable', 'array'],
            'events' => ['nullable', 'array'],
        ]);
        abort_unless(array_key_exists($data['provider'], config("integrations.$channel.providers", [])),
            422, 'مزود غير مدعوم');

        $restaurantId = $this->tenantId($request);
        abort_unless($restaurantId, 422, 'restaurant_id مطلوب');

        $setting = IntegrationSetting::updateOrCreate(
            ['restaurant_id' => $restaurantId, 'channel' => $channel],
            [
                'provider' => $data['provider'],
                'is_active' => (bool) ($data['is_active'] ?? false),
                'config' => $data['config'] ?? null,
                'events' => $data['events'] ?? null,
            ],
        );
        return response()->json($setting);
    }

    public function test(Request $request, string $channel): JsonResponse
    {
        abort_unless(in_array($channel, ['whatsapp', 'sms'], true), 422, 'القناة لا تدعم الاختبار');
        $data = $request->validate([
            'to' => ['required', 'string'],
            'message' => ['required', 'string', 'max:500'],
        ]);
        $restaurantId = $this->tenantId($request);
        abort_unless($restaurantId, 422, 'restaurant_id مطلوب');

        $result = $channel === 'whatsapp'
            ? $this->manager->sendWhatsApp($restaurantId, $data['to'], $data['message'], ['event' => 'manual'])
            : $this->manager->sendSms($restaurantId, $data['to'], $data['message'], ['event' => 'manual']);

        return response()->json([
            'success' => $result->success,
            'reference' => $result->reference,
            'error' => $result->error,
        ], $result->success ? 200 : 422);
    }

    public function logs(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_unless($restaurantId, 422, 'restaurant_id مطلوب');
        $query = NotificationLog::where('restaurant_id', $restaurantId);
        if ($request->filled('channel')) $query->where('channel', $request->input('channel'));
        if ($request->filled('status')) $query->where('status', $request->input('status'));
        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }
}
