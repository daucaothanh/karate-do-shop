<?php

namespace App\Services;

use App\Models\CaLamViec;
use App\Models\NhatKyLamViec;
use App\Models\ThongBao;
use Carbon\Carbon;

class WorkLogAttendanceService
{
    public const MAX_SHIFT_MINUTES = 240;

    public function lateMinutes(CaLamViec $shift, Carbon $checkInAt): int
    {
        $shiftStart = $checkInAt->copy()->setTimeFromTimeString($shift->start_time);

        if ($shift->end_time <= $shift->start_time && $checkInAt->format('H:i:s') < $shift->end_time) {
            $shiftStart->subDay();
        }

        return $checkInAt->greaterThan($shiftStart)
            ? (int) $shiftStart->diffInMinutes($checkInAt)
            : 0;
    }

    public function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return "{$remainingMinutes} phút";
        }

        return "{$hours} giờ {$remainingMinutes} phút";
    }

    public function closeExpiredShifts(?int $userId = null, ?Carbon $now = null): int
    {
        $now = $now ? $now->copy() : now();
        $cutoff = $now->copy()->subMinutes(self::MAX_SHIFT_MINUTES);
        $closedCount = 0;

        NhatKyLamViec::query()
            ->where('status', 'active')
            ->whereNotNull('check_in_at')
            ->where('check_in_at', '<=', $cutoff)
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->orderBy('id')
            ->chunkById(100, function ($logs) use ($cutoff, &$closedCount) {
                foreach ($logs as $log) {
                    $checkInAt = $log->check_in_at;
                    $checkOutAt = $checkInAt->copy()->addMinutes(self::MAX_SHIFT_MINUTES);
                    $note = trim(($log->note ? $log->note.' | ' : '').'Tự động kết ca sau 4 giờ làm việc.');

                    $updated = NhatKyLamViec::query()
                        ->whereKey($log->id)
                        ->where('status', 'active')
                        ->where('check_in_at', '<=', $cutoff)
                        ->update([
                            'check_out_at' => $checkOutAt,
                            'total_minutes' => self::MAX_SHIFT_MINUTES,
                            'note' => $note,
                            'status' => 'completed',
                        ]);

                    if ($updated !== 1) {
                        continue;
                    }

                    ThongBao::create([
                        'user_id' => $log->user_id,
                        'type' => 'shift_auto_checkout',
                        'message' => "Ca [{$log->shift_name}] đã được hệ thống tự động kết thúc sau 4 giờ làm việc.",
                        'link' => route('admin.open'),
                        'is_read' => 0,
                    ]);

                    $closedCount++;
                }
            });

        return $closedCount;
    }
}
