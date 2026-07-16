<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReservationService;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function __construct(
        protected ReservationService $reservationService
    ) {}

    /**
     * Get all reservations
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['customer', 'assignedTable', 'area'])
            ->where('branch_id', $request->branch_id);

        // Filters
        if ($request->has('date')) {
            $query->whereDate('reservation_date', $request->date);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('source')) {
            $query->where('source', $request->source);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'reservation_datetime');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $reservations = $request->has('per_page') 
            ? $query->paginate($request->per_page)
            : $query->get();

        return response()->json([
            'success' => true,
            'data' => $reservations,
        ]);
    }

    /**
     * Create reservation
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|uuid',
            'restaurant_id' => 'required|uuid',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email',
            'reservation_date' => 'required|date',
            'reservation_time' => 'required|date_format:H:i',
            'party_size' => 'required|integer|min:1|max:50',
            'duration_minutes' => 'nullable|integer|min:30|max:480',
            'area_preference' => 'nullable|in:indoor,outdoor,vip,private,any',
            'source' => 'nullable|in:walk_in,phone,online,website,app,whatsapp,call_center,third_party',
            'special_requests' => 'nullable|string',
            'preferences' => 'nullable|array',
            'is_birthday' => 'nullable|boolean',
            'is_anniversary' => 'nullable|boolean',
            'occasion' => 'nullable|string',
            'dietary_requirements' => 'nullable|string',
            'auto_assign' => 'nullable|boolean',
            'auto_confirm' => 'nullable|boolean',
        ]);

        try {
            $reservation = $this->reservationService->createReservation($validated);

            return response()->json([
                'success' => true,
                'message' => 'Reservation created successfully',
                'data' => $reservation->load(['customer', 'assignedTable', 'area']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get single reservation
     */
    public function show(string $id): JsonResponse
    {
        $reservation = Reservation::with(['customer', 'assignedTable', 'area', 'notifications'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $reservation,
        ]);
    }

    /**
     * Update reservation
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'sometimes|string|max:255',
            'customer_phone' => 'sometimes|string|max:20',
            'customer_email' => 'nullable|email',
            'reservation_date' => 'sometimes|date',
            'reservation_time' => 'sometimes|date_format:H:i',
            'party_size' => 'sometimes|integer|min:1|max:50',
            'special_requests' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $reservation->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated successfully',
            'data' => $reservation->fresh(),
        ]);
    }

    /**
     * Confirm reservation
     */
    public function confirm(string $id): JsonResponse
    {
        try {
            $reservation = $this->reservationService->confirmReservation($id);

            return response()->json([
                'success' => true,
                'message' => 'Reservation confirmed successfully',
                'data' => $reservation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel reservation
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        try {
            $reservation = $this->reservationService->cancelReservation($id, $validated['reason'] ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Reservation cancelled successfully',
                'data' => $reservation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark as seated
     */
    public function seat(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => 'nullable|uuid',
        ]);

        try {
            $reservation = $this->reservationService->markAsSeated($id, $validated['table_id'] ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Customer seated successfully',
                'data' => $reservation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to seat customer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
