<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosSessionController extends Controller
{
    /**
     * Open new POS session
     */
    public function openSession(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => 'required|uuid|exists:branches,id',
            'device_id' => 'nullable|uuid',
            'opening_cash_iqd' => 'required|numeric|min:0',
            'opening_cash_usd' => 'nullable|numeric|min:0',
            'opening_notes' => 'nullable|string',
        ]);

        // Check for existing open session
        $existingSession = PosSession::where('user_id', auth()->id())
            ->where('is_open', true)
            ->first();

        if ($existingSession) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an open session',
                'session' => $existingSession,
            ], 400);
        }

        $session = PosSession::create([
            'tenant_id' => tenant('id'),
            'branch_id' => $request->branch_id,
            'user_id' => auth()->id(),
            'device_id' => $request->device_id,
            'session_number' => $this->generateSessionNumber(),
            'opened_at' => now(),
            'is_open' => true,
            'opening_cash_iqd' => $request->opening_cash_iqd,
            'opening_cash_usd' => $request->opening_cash_usd ?? 0,
            'opening_notes' => $request->opening_notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Session opened successfully',
            'data' => $session,
        ], 201);
    }

    /**
     * Close POS session
     */
    public function closeSession(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'actual_cash_iqd' => 'required|numeric|min:0',
            'actual_cash_usd' => 'nullable|numeric|min:0',
            'closing_notes' => 'nullable|string',
            'variance_explanation' => 'nullable|string',
        ]);

        $session = PosSession::findOrFail($id);

        if (!$session->is_open) {
            return response()->json([
                'success' => false,
                'message' => 'Session is already closed',
            ], 400);
        }

        if ($session->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You can only close your own sessions',
            ], 403);
        }

        // Calculate variance
        $varianceIqd = $request->actual_cash_iqd - $session->expected_cash_iqd;
        $varianceUsd = ($request->actual_cash_usd ?? 0) - $session->expected_cash_usd;

        $session->update([
            'is_open' => false,
            'closed_at' => now(),
            'closed_by' => auth()->id(),
            'actual_cash_iqd' => $request->actual_cash_iqd,
            'actual_cash_usd' => $request->actual_cash_usd ?? 0,
            'variance_iqd' => $varianceIqd,
            'variance_usd' => $varianceUsd,
            'closing_notes' => $request->closing_notes,
            'variance_explanation' => $request->variance_explanation,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Session closed successfully',
            'data' => $session,
        ]);
    }

    /**
     * Get current session
     */
    public function getCurrentSession(): JsonResponse
    {
        $session = PosSession::where('user_id', auth()->id())
            ->where('is_open', true)
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No active session',
            ], 404);
        }

        return response()->json($session);
    }

    /**
     * Get session details
     */
    public function show(string $id): JsonResponse
    {
        $session = PosSession::with('user')->findOrFail($id);

        return response()->json($session);
    }

    /**
     * Get sessions history
     */
    public function index(Request $request): JsonResponse
    {
        $query = PosSession::with('user')
            ->where('branch_id', $request->branch_id);

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->date) {
            $query->whereDate('opened_at', $request->date);
        }

        $sessions = $query->latest('opened_at')->paginate(20);

        return response()->json($sessions);
    }

    /**
     * Generate session number
     */
    protected function generateSessionNumber(): string
    {
        $date = now()->format('Ymd');
        $sequence = str_pad(PosSession::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
        
        return "SES-{$date}-{$sequence}";
    }
}
