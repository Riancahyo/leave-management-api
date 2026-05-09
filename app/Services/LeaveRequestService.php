<?php

namespace App\Services;

use App\Models\LeaveQuota;
use App\Models\LeaveRequest;

class LeaveRequestService
{
    public function calculateDuration(string $startDate, string $endDate): int
    {
        $start    = \Carbon\Carbon::parse($startDate);
        $end      = \Carbon\Carbon::parse($endDate);
        $duration = 0;

        while ($start->lte($end)) {
            if ($start->isWeekday()) {
                $duration++;
            }
            $start->addDay();
        }

        return $duration;
    }

    public function checkQuota(int $userId, int $duration): bool
    {
        $quota = LeaveQuota::where('user_id', $userId)
            ->where('year', now()->year)
            ->first();

        if (!$quota) return false;

        return $quota->remainingQuota() >= $duration;
    }

    public function createLeaveRequest(int $userId, array $data, \Illuminate\Http\UploadedFile $file): LeaveRequest
    {
        $duration = $this->calculateDuration($data['start_date'], $data['end_date']);

        $attachmentPath = $file->store('attachments', 'public');

        $leaveRequest = LeaveRequest::create([
            'user_id'    => $userId,
            'start_date' => $data['start_date'],
            'end_date'   => $data['end_date'],
            'duration'   => $duration,
            'reason'     => $data['reason'],
            'attachment' => $attachmentPath,
            'status'     => 'pending',
        ]);

        return $leaveRequest;
    }

    public function approveLeaveRequest(LeaveRequest $leaveRequest, int $adminId): LeaveRequest
    {
        LeaveQuota::where('user_id', $leaveRequest->user_id)
            ->where('year', now()->year)
            ->increment('used_quota', $leaveRequest->duration);

        $leaveRequest->update([
            'status'      => 'approved',
            'reviewed_by' => $adminId,
        ]);

        return $leaveRequest;
    }

    public function rejectLeaveRequest(LeaveRequest $leaveRequest, int $adminId, string $note): LeaveRequest
    {
        $leaveRequest->update([
            'status'          => 'rejected',
            'reviewed_by'     => $adminId,
            'rejection_note'  => $note,
        ]);

        return $leaveRequest;
    }
}