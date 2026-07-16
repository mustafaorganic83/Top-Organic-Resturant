<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        protected LeaveService $leaveService
    ) {}

    /**
     * Get leave requests
     */
    public function getLeaveRequests(Request $request): JsonResponse
    {
        $query = LeaveRequest::with(['employee', 'leaveType']);

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 50);

        return response()->json($requests);
    }

    /**
     * Create leave request
     */
    public function createLeaveRequest(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|uuid',
            'leave_type_id' => 'required|uuid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
        ]);

        try {
            $leaveRequest = $this->leaveService->createLeaveRequest($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Leave request created successfully',
                'data' => $leaveRequest,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Approve leave request
     */
    public function approveLeave(string $id, Request $request): JsonResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $approved = $this->leaveService->approveLeaveRequest($leaveRequest, $request->notes);

        return response()->json([
            'success' => true,
            'message' => 'Leave request approved',
            'data' => $approved,
        ]);
    }

    /**
     * Reject leave request
     */
    public function rejectLeave(string $id, Request $request): JsonResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $rejected = $this->leaveService->rejectLeaveRequest($leaveRequest, $request->notes);

        return response()->json([
            'success' => true,
            'message' => 'Leave request rejected',
            'data' => $rejected,
        ]);
    }

    /**
     * Get employee leave balance
     */
    public function getLeaveBalance(Request $request): JsonResponse
    {
        $balances = $this->leaveService->getEmployeeLeaveBalance(
            $request->employee_id,
            $request->year
        );

        return response()->json($balances);
    }

    /**
     * Get leave history
     */
    public function getLeaveHistory(string $employeeId): JsonResponse
    {
        $history = $this->leaveService->getLeaveHistory($employeeId);

        return response()->json($history);
    }
}
