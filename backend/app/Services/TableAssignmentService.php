<?php

namespace App\Services;

use App\Models\RestaurantTable;
use App\Models\TableArea;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TableAssignmentService
{
    /**
     * Find the best available table for party
     */
    public function findBestTable(
        string $branchId,
        int $partySize,
        ?Carbon $datetime = null,
        ?string $areaPreference = null,
        ?array $preferences = null
    ): ?RestaurantTable {
        $datetime = $datetime ?? now();

        // Get available tables
        $query = RestaurantTable::where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('status', 'available')
            ->where('max_capacity', '>=', $partySize)
            ->where('min_capacity', '<=', $partySize);

        // Filter by area preference
        if ($areaPreference && $areaPreference !== 'any') {
            $query->whereHas('area', function ($q) use ($areaPreference) {
                $q->where('type', $areaPreference);
            });
        }

        // Filter by preferences
        if ($preferences) {
            if ($preferences['window'] ?? false) {
                $query->where('has_window_view', true);
            }
            if ($preferences['accessible'] ?? false) {
                $query->where('is_accessible', true);
            }
            if ($preferences['high_chair'] ?? false) {
                $query->where('is_high_chair_available', true);
            }
        }

        // Check for conflicts with existing reservations
        $query->whereDoesntHave('reservations', function ($q) use ($datetime) {
            $q->whereIn('status', ['confirmed', 'seated'])
                ->where('reservation_datetime', '<=', $datetime->copy()->addHours(2))
                ->where('reservation_datetime', '>=', $datetime->copy()->subHours(2));
        });

        // Order by priority and optimal capacity match
        $tables = $query->orderBy('priority', 'desc')
            ->orderBy('optimal_capacity')
            ->get();

        // Find the table with capacity closest to party size (to avoid wasting large tables)
        return $tables->sortBy(function ($table) use ($partySize) {
            return abs($table->optimal_capacity - $partySize);
        })->first();
    }

    /**
     * Find tables that can be combined for large party
     */
    public function findCombinableTables(
        string $branchId,
        int $partySize,
        ?Carbon $datetime = null
    ): ?Collection {
        $datetime = $datetime ?? now();

        // Get combinable available tables
        $tables = RestaurantTable::where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('status', 'available')
            ->where('is_combinable', true)
            ->whereDoesntHave('reservations', function ($q) use ($datetime) {
                $q->whereIn('status', ['confirmed', 'seated'])
                    ->where('reservation_datetime', '<=', $datetime->copy()->addHours(2))
                    ->where('reservation_datetime', '>=', $datetime->copy()->subHours(2));
            })
            ->get();

        // Try to find combination that fits party size
        return $this->findBestCombination($tables, $partySize);
    }

    /**
     * Find best combination of tables
     */
    protected function findBestCombination(Collection $tables, int $partySize): ?Collection
    {
        // Simple greedy algorithm - can be enhanced
        $selected = collect();
        $totalCapacity = 0;

        foreach ($tables->sortByDesc('max_capacity') as $table) {
            if ($totalCapacity >= $partySize) {
                break;
            }

            // Check if this table can be combined with selected tables
            $canCombine = $selected->isEmpty() || $selected->contains(function ($selectedTable) use ($table) {
                return in_array($table->id, $selectedTable->combinable_with ?? []);
            });

            if ($canCombine) {
                $selected->push($table);
                $totalCapacity += $table->max_capacity;
            }
        }

        return $totalCapacity >= $partySize ? $selected : null;
    }

    /**
     * Auto-assign tables to pending reservations
     */
    public function autoAssignPendingReservations(): int
    {
        $assigned = 0;

        $pendingReservations = Reservation::pending()
            ->whereNull('assigned_table_id')
            ->where('reservation_datetime', '>', now())
            ->orderBy('reservation_datetime')
            ->get();

        foreach ($pendingReservations as $reservation) {
            $table = $this->findBestTable(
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
                ]);

                $table->update([
                    'status' => 'reserved',
                    'current_reservation_id' => $reservation->id,
                ]);

                $assigned++;
            }
        }

        return $assigned;
    }

    /**
     * Check table availability
     */
    public function checkAvailability(
        string $tableId,
        Carbon $datetime,
        int $durationMinutes = 120
    ): bool {
        $table = RestaurantTable::find($tableId);

        if (!$table || $table->status !== 'available') {
            return false;
        }

        // Check for conflicting reservations
        $conflicts = Reservation::where('assigned_table_id', $tableId)
            ->whereIn('status', ['confirmed', 'seated'])
            ->where('reservation_datetime', '<=', $datetime->copy()->addMinutes($durationMinutes))
            ->where('reservation_datetime', '>=', $datetime->copy()->subHours(2))
            ->exists();

        return !$conflicts;
    }

    /**
     * Get available time slots for a date
     */
    public function getAvailableTimeSlots(
        string $branchId,
        Carbon $date,
        int $partySize,
        int $intervalMinutes = 30
    ): array {
        $slots = [];
        $openingTime = $date->copy()->setTime(11, 0); // 11:00 AM
        $closingTime = $date->copy()->setTime(23, 0); // 11:00 PM

        $currentSlot = $openingTime->copy();

        while ($currentSlot->lt($closingTime)) {
            $table = $this->findBestTable($branchId, $partySize, $currentSlot);

            if ($table) {
                $slots[] = [
                    'time' => $currentSlot->format('H:i'),
                    'available' => true,
                    'table_id' => $table->id,
                ];
            } else {
                $slots[] = [
                    'time' => $currentSlot->format('H:i'),
                    'available' => false,
                ];
            }

            $currentSlot->addMinutes($intervalMinutes);
        }

        return $slots;
    }

    /**
     * Release expired reservations
     */
    public function releaseExpiredReservations(): int
    {
        $released = 0;

        $expiredReservations = Reservation::confirmed()
            ->where('reservation_datetime', '<', now()->subHours(4))
            ->whereNotIn('status', ['seated', 'completed', 'cancelled'])
            ->get();

        foreach ($expiredReservations as $reservation) {
            if ($reservation->assigned_table_id) {
                $table = RestaurantTable::find($reservation->assigned_table_id);
                
                if ($table && $table->current_reservation_id === $reservation->id) {
                    $table->update([
                        'status' => 'available',
                        'current_reservation_id' => null,
                    ]);
                }
            }

            $reservation->update([
                'status' => 'no_show',
            ]);

            $released++;
        }

        return $released;
    }
}
