<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LeaveRequest::with(['employee:id,name,position', 'reviewer:id,name']);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->whereHas('employee', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'type' => ['required', 'in:vacation,sick,personal,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string'],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        $this->authorize($request, $employee);

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $data['days'] = $start->diffInDays($end) + 1;
        $data['status'] = LeaveRequest::STATUS_PENDING;

        return response()->json(LeaveRequest::create($data), 201);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string']]);
        $this->authorize($request, $leaveRequest->employee);
        abort_if($leaveRequest->status !== LeaveRequest::STATUS_PENDING, 422, 'الطلب تمت معالجته مسبقاً');

        $leaveRequest->update([
            'status' => LeaveRequest::STATUS_APPROVED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $data['notes'] ?? null,
        ]);
        return response()->json($leaveRequest->fresh());
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string']]);
        $this->authorize($request, $leaveRequest->employee);
        abort_if($leaveRequest->status !== LeaveRequest::STATUS_PENDING, 422, 'الطلب تمت معالجته مسبقاً');

        $leaveRequest->update([
            'status' => LeaveRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $data['notes'] ?? null,
        ]);
        return response()->json($leaveRequest->fresh());
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        $this->authorize($request, $leaveRequest->employee);
        abort_if($leaveRequest->status === LeaveRequest::STATUS_APPROVED, 422, 'لا يمكن حذف طلب مُوافَق عليه');
        $leaveRequest->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    private function authorize(Request $request, Employee $employee): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $employee->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
