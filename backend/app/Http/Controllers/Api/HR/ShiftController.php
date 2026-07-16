<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\EmployeeShift;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyBranch($this->applyTenant(Shift::query(), $request), $request);
        return response()->json($query->orderBy('start_time')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        abort_unless($data['restaurant_id'], 422, 'restaurant_id مطلوب');
        $data['is_active'] = true;

        return response()->json(Shift::create($data), 201);
    }

    public function update(Request $request, Shift $shift): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'break_minutes' => ['sometimes', 'integer', 'min:0'],
            'color' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $shift->update($data);
        return response()->json($shift->fresh());
    }

    public function destroy(Shift $shift): JsonResponse
    {
        $shift->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function schedule(Request $request): JsonResponse
    {
        $from = $request->filled('from') ? \Carbon\Carbon::parse($request->input('from')) : now()->startOfWeek();
        $to = $request->filled('to') ? \Carbon\Carbon::parse($request->input('to')) : now()->endOfWeek();

        $query = EmployeeShift::with(['employee:id,name,branch_id', 'shift:id,name,start_time,end_time,color'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->whereHas('employee', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('branch_id')) {
            $branchId = $request->integer('branch_id');
            $query->whereHas('employee', fn($q) => $q->where('branch_id', $branchId));
        }

        return response()->json($query->orderBy('date')->get());
    }

    public function assign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $assignment = EmployeeShift::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            ['shift_id' => $data['shift_id'], 'notes' => $data['notes'] ?? null]
        );
        return response()->json($assignment->fresh(['employee:id,name', 'shift:id,name']), 201);
    }

    public function unassign(EmployeeShift $assignment): JsonResponse
    {
        $assignment->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
