<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Http\Request;

class LeaveRequestController extends Controller
{
    public function __construct(
        protected LeaveRequestService $leaveRequestService
    ) {}

    public function store(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'reason'     => 'required|string|max:500',
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $user     = $request->user();
        $duration = $this->leaveRequestService->calculateDuration(
            $request->start_date,
            $request->end_date
        );

        if (!$this->leaveRequestService->checkQuota($user->id, $duration)) {
            return response()->json([
                'success' => false,
                'message' => 'Quota cuti tidak mencukupi.',
            ], 422);
        }

        $overlap = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_date', [$request->start_date, $request->end_date])
                      ->orWhereBetween('end_date', [$request->start_date, $request->end_date]);
            })->exists();

        if ($overlap) {
            return response()->json([
                'success' => false,
                'message' => 'Terdapat pengajuan cuti yang bentrok dengan tanggal tersebut.',
            ], 422);
        }

        $leaveRequest = $this->leaveRequestService->createLeaveRequest(
            $user->id,
            $request->all(),
            $request->file('attachment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil dikirim.',
            'data'    => $leaveRequest,
        ], 201);
    }

    public function myLeaves(Request $request)
    {
        $leaves = LeaveRequest::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => $leaves,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $leaveRequest = LeaveRequest::where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $leaveRequest->load('reviewer'),
        ]);
    }

    public function index(Request $request)
    {
        $query = LeaveRequest::with(['user', 'reviewer'])->latest();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $leaves = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => $leaves,
        ]);
    }

    public function approve(Request $request, int $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        if (!$leaveRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pengajuan berstatus pending yang bisa di-approve.',
            ], 422);
        }

        $leaveRequest = $this->leaveRequestService->approveLeaveRequest(
            $leaveRequest,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil di-approve.',
            'data'    => $leaveRequest,
        ]);
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'rejection_note' => 'required|string|max:500',
        ]);

        $leaveRequest = LeaveRequest::findOrFail($id);

        if (!$leaveRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pengajuan berstatus pending yang bisa di-reject.',
            ], 422);
        }

        $leaveRequest = $this->leaveRequestService->rejectLeaveRequest(
            $leaveRequest,
            $request->user()->id,
            $request->rejection_note
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil di-reject.',
            'data'    => $leaveRequest,
        ]);
    }

    public function quota(Request $request)
    {
        $quota = $request->user()->leaveQuota()
            ->where('year', now()->year)
            ->first();

        if (!$quota) {
            return response()->json([
                'success' => false,
                'message' => 'Quota cuti tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'total_quota'     => $quota->total_quota,
                'used_quota'      => $quota->used_quota,
                'remaining_quota' => $quota->remainingQuota(),
                'year'            => $quota->year,
            ],
        ]);
    }
}
