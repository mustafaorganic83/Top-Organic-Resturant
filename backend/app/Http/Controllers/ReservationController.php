<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    /**
     * Display a listing of reservations.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::query()
            ->with(['customer', 'table', 'branch']);

        // Filter by branch
        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by date
        if ($request->has('date')) {
            $query->whereDate('reservation_date', $request->date);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by customer name or phone
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('reservation_number', 'like', "%{$search}%");
            });
        }

        $reservations = $query->orderBy('reservation_date', 'desc')
            ->orderBy('reservation_time', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json($reservations);
    }

    /**
     * Store a newly created reservation.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email',
            'party_size' => 'required|integer|min:1|max:50',
            'reservation_date' => 'required|date|after_or_equal:today',
            'reservation_time' => 'required',
            'table_id' => 'nullable|exists:restaurant_tables,id',
            'special_requests' => 'nullable|string',
            'occasion' => 'nullable|in:birthday,anniversary,business,date,celebration,other,none',
        ]);

        // Generate reservation number
        $validated['reservation_number'] = 'RES' . date('Ymd') . strtoupper(Str::random(4));
        $validated['branch_id'] = $request->user()->branch_id ?? null;
        $validated['restaurant_id'] = $request->user()->restaurant_id ?? null;
        $validated['created_by'] = $request->user()->id;

        $reservation = Reservation::create($validated);

        // TODO: Send confirmation SMS/Email

        return response()->json([
            'message' => 'تم إنشاء الحجز بنجاح',
            'reservation' => $reservation->load(['customer', 'table']),
        ], 201);
    }

    /**
     * Display the specified reservation.
     */
    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json(
            $reservation->load(['customer', 'table', 'branch'])
        );
    }

    /**
     * Update the specified reservation.
     */
    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'party_size' => 'integer|min:1|max:50',
            'reservation_date' => 'date',
            'reservation_time' => 'string',
            'table_id' => 'nullable|exists:restaurant_tables,id',
            'special_requests' => 'nullable|string',
            'status' => 'in:pending,confirmed,seated,completed,cancelled,no_show',
        ]);

        $reservation->update($validated);

        return response()->json([
            'message' => 'تم تحديث الحجز بنجاح',
            'reservation' => $reservation,
        ]);
    }

    /**
     * Confirm a reservation.
     */
    public function confirm(Reservation $reservation): JsonResponse
    {
        $reservation->update([
            'status' => 'confirmed',
            'confirmed' => true,
            'confirmed_at' => now(),
        ]);

        // TODO: Send confirmation notification

        return response()->json([
            'message' => 'تم تأكيد الحجز',
            'reservation' => $reservation,
        ]);
    }

    /**
     * Cancel a reservation.
     */
    public function cancel(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => 'nullable|string',
        ]);

        $reservation->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
        ]);

        return response()->json([
            'message' => 'تم إلغاء الحجز',
        ]);
    }

    /**
     * Mark customer as seated.
     */
    public function seat(Reservation $reservation): JsonResponse
    {
        $reservation->update([
            'status' => 'seated',
            'seated_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم إجلاس العميل',
            'reservation' => $reservation,
        ]);
    }
}
