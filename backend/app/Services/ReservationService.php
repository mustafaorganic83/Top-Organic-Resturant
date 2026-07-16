<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Customer;
use App\Models\RestaurantTable;
use App\Models\TableArea;
use App\Services\TableAssignmentService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ReservationService
{
    public function __construct(
        protected TableAssignmentService $tableAssignmentService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Create a new reservation
     */
    public function createReservation(array $data): Reservation
    {
        return DB::transaction(function () use ($data) {
            // Find or create customer
            $customer = null;
            if (!empty($data['customer_id'])) {
                $customer = Customer::find($data['customer_id']);
            } elseif (!empty($data['customer_phone'])) {
                $customer = Customer::firstOrCreate(
                    ['phone' => $data['customer_phone']],
                    [
                        'name' => $data['customer_name'],
                        'email' => $data['customer_email'] ?? null,
                        'tenant_id' => tenant('id'),
                        'restaurant_id' => $data['restaurant_id'],
                    ]
                );
            }

            // Create reservation datetime
            $reservationDatetime = Carbon::parse($data['reservation_date'] . ' ' . $data['reservation_time']);

            // Generate codes
            $reservationNumber = $this->generateReservationNumber($data['branch_id']);
            $confirmationCode = Reservation::generateConfirmationCode();

            // Create reservation
            $reservation = Reservation::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'branch_id' => $data['branch_id'],
                'reservation_number' => $reservationNumber,
                'confirmation_code' => $confirmationCode,
                'customer_id' => $customer?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'reservation_date' => $data['reservation_date'],
                'reservation_time' => $data['reservation_time'],
                'reservation_datetime' => $reservationDatetime,
                'party_size' => $data['party_size'],
                'duration_minutes' => $data['duration_minutes'] ?? 120,
                'area_preference' => $data['area_preference'] ?? 'any',
                'source' => $data['source'] ?? 'phone',
                'source_platform' => $data['source_platform'] ?? null,
                'status' => $data['auto_confirm'] ?? false ? 'confirmed' : 'pending',
                'confirmed_at' => $data['auto_confirm'] ?? false ? now() : null,
                'special_requests' => $data['special_requests'] ?? null,
                'preferences' => $data['preferences'] ?? null,
                'is_birthday' => $data['is_birthday'] ?? false,
                'is_anniversary' => $data['is_anniversary'] ?? false,
                'occasion' => $data['occasion'] ?? null,
                'dietary_requirements' => $data['dietary_requirements'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Auto-assign table if requested
            if ($data['auto_assign'] ?? false) {
                $this->assignTable($reservation);
            }

            // Send confirmation notification
            if ($data['send_confirmation'] ?? true) {
                $this->sendConfirmation($reservation);
            }

            return $reservation->fresh();
        });
    }

    /**
     * Assign table to reservation
     */
    public function assignTable(Reservation $reservation): Reservation
    {
        $table = $this->tableAssignmentService->findBestTable(
            $reservation->branch_id,
            $reservation->party_size,
            $reservation->reservation_datetime,
            $reservation->area_preference,
            $reservation->preferences
        );

        if ($table) {
            $reservation->update([
                'assigned_table_id' => $table->id,
                'area_id' => $table->area_id,
                'auto_assigned' => true,
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
            ]);

            // Update table status
            $table->update([
                'status' => 'reserved',
                'current_reservation_id' => $reservation->id,
            ]);
        }

        return $reservation->fresh();
    }

    /**
     * Confirm reservation
     */
    public function confirmReservation(string $reservationId): Reservation
    {
        $reservation = Reservation::findOrFail($reservationId);
        
        $reservation->confirm();

        // Send confirmation notification
        $this->sendConfirmation($reservation);

        return $reservation;
    }

    /**
     * Cancel reservation
     */
    public function cancelReservation(string $reservationId, string $reason = null): Reservation
    {
        return DB::transaction(function () use ($reservationId, $reason) {
            $reservation = Reservation::findOrFail($reservationId);
            
            $reservation->cancel($reason);

            // Release table if assigned
            if ($reservation->assigned_table_id) {
                $table = RestaurantTable::find($reservation->assigned_table_id);
                if ($table && $table->current_reservation_id === $reservation->id) {
                    $table->update([
                        'status' => 'available',
                        'current_reservation_id' => null,
                    ]);
                }
            }

            // Send cancellation notification
            $this->notificationService->sendReservationCancellation($reservation);

            return $reservation;
        });
    }

    /**
     * Mark reservation as seated
     */
    public function markAsSeated(string $reservationId, ?string $tableId = null): Reservation
    {
        return DB::transaction(function () use ($reservationId, $tableId) {
            $reservation = Reservation::findOrFail($reservationId);
            
            // Assign table if provided
            if ($tableId && !$reservation->assigned_table_id) {
                $table = RestaurantTable::findOrFail($tableId);
                $reservation->update([
                    'assigned_table_id' => $table->id,
                    'area_id' => $table->area_id,
                ]);
            }

            $reservation->markAsSeated();

            // Update table status
            if ($reservation->assigned_table_id) {
                $table = RestaurantTable::find($reservation->assigned_table_id);
                $table?->update([
                    'status' => 'occupied',
                    'current_reservation_id' => $reservation->id,
                ]);
            }

            return $reservation;
        });
    }

    /**
     * Send confirmation notification
     */
    protected function sendConfirmation(Reservation $reservation): void
    {
        $this->notificationService->sendReservationConfirmation($reservation);
    }

    /**
     * Generate reservation number
     */
    protected function generateReservationNumber(string $branchId): string
    {
        $prefix = 'RES';
        $date = now()->format('Ymd');
        $sequence = str_pad(
            Reservation::where('branch_id', $branchId)
                ->whereDate('created_at', today())
                ->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );
        
        return "{$prefix}-{$date}-{$sequence}";
    }

    /**
     * Get availability for date range
     */
    public function getAvailability(string $branchId, Carbon $startDate, Carbon $endDate): array
    {
        // Implementation will check table availability across date range
        return [];
    }

    /**
     * Send reminder notifications
     */
    public function sendReminders(): void
    {
        $upcomingReservations = Reservation::confirmed()
            ->where('reminder_sent', false)
            ->where('reservation_datetime', '>', now())
            ->where('reservation_datetime', '<=', now()->addHours(2))
            ->get();

        foreach ($upcomingReservations as $reservation) {
            $this->notificationService->sendReservationReminder($reservation);
            
            $reservation->update([
                'reminder_sent' => true,
                'reminder_sent_at' => now(),
            ]);
        }
    }
}
