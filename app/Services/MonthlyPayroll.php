<?php

namespace App\Services;

class MonthlyPayroll
{
    public const DEFAULT_HOURLY_RATE = 20000;
    public const ORDER_BONUS_THRESHOLD = 10;
    public const ORDER_BONUS_AMOUNT = 100000;

    /** Each work date belongs to the date on which its scheduled shift starts. */
    public function summarize($logs, $shifts, string $month, array $rates, $orders = null): array
    {
        $groups = [];
        $pending = 0;
        $invalid = 0;
        $orders = $orders ?: collect();
        foreach ($logs as $log) {
            if (!in_array($log->status, ['active', 'completed'], true)) {
                continue;
            }
            $shift = $shifts->firstWhere('id', $log->shift_id);
            $in = $log->check_in_at;
            if (!$shift || !$in) {
                $recordDate = $in ?: $log->login_at;
                if ($recordDate && $recordDate->format('Y-m') === $month) {
                    $invalid++;
                }
                continue;
            }
            $start = $in->copy()->setTimeFromTimeString($shift->start_time);
            $end = $in->copy()->setTimeFromTimeString($shift->end_time);
            if ($end->lte($start)) {
                if ($in->lt($end)) {
                    $start->subDay();
                } else {
                    $end->addDay();
                }
            }
            if ($start->format('Y-m') !== $month) {
                continue;
            }
            if ($log->status === 'active' || !$log->check_out_at) {
                $pending++;
                continue;
            }
            if ($log->status !== 'completed') {
                continue;
            }
            if ($log->check_out_at->lte($in)) {
                $invalid++;
                continue;
            }
            $from = max($in->timestamp, $start->timestamp);
            $to = min($log->check_out_at->timestamp, $end->timestamp);
            if ($to <= $from) {
                $invalid++;
                continue;
            }
            $key = $start->toDateString().'_'.$shift->id;
            $groups[$key]['date'] = $start->toDateString();
            $groups[$key]['shift_id'] = $shift->id;
            $groups[$key]['duration'] = $end->timestamp - $start->timestamp;
            $groups[$key]['intervals'][] = [$from, $to];
        }

        $details = [];
        $days = [];
        $byShift = [];
        foreach ($shifts as $shift) {
            $byShift[$shift->id] = [
                'days' => 0,
                'units' => 0,
                'minutes' => 0,
                'orders' => 0,
                'bonus' => 0,
                'salary' => 0,
                'rate' => $rates[$shift->id] ?? self::DEFAULT_HOURLY_RATE,
            ];
        }
        ksort($groups);
        foreach ($groups as $group) {
            // Merge repeated / overlapping check-ins before calculating pay.
            sort($group['intervals']);
            $seconds = 0;
            $lastEnd = 0;
            $mergedIntervals = [];
            foreach ($group['intervals'] as [$from, $to]) {
                if ($to > max($from, $lastEnd)) {
                    $seconds += $to - max($from, $lastEnd);
                    $mergedIntervals[] = [max($from, $lastEnd), $to];
                }
                $lastEnd = max($lastEnd, $to);
            }
            $minutes = intdiv($seconds, 60);
            if (!$minutes) {
                continue;
            }
            $units = min(1, $minutes * 60 / $group['duration']);
            $rate = $rates[$group['shift_id']] ?? self::DEFAULT_HOURLY_RATE;
            $baseSalary = (int) round($rate * $minutes / 60);
            $orderCount = $orders->filter(function ($order) use ($group, $mergedIntervals) {
                if ((int) $order->shift_id !== (int) $group['shift_id'] || !$order->confirmed_at) {
                    return false;
                }

                $confirmedAt = $order->confirmed_at->timestamp;

                foreach ($mergedIntervals as [$from, $to]) {
                    if ($confirmedAt >= $from && $confirmedAt <= $to) {
                        return true;
                    }
                }

                return false;
            })->count();
            $bonus = $orderCount > self::ORDER_BONUS_THRESHOLD ? self::ORDER_BONUS_AMOUNT : 0;
            $salary = $baseSalary + $bonus;
            $summary = &$byShift[$group['shift_id']];
            $summary['days']++;
            $summary['units'] += $units;
            $summary['minutes'] += $minutes;
            $summary['orders'] += $orderCount;
            $summary['bonus'] += $bonus;
            $summary['salary'] += $salary;
            unset($summary);
            $days[$group['date']] = true;
            $details[] = [
                'date' => $group['date'],
                'shift_id' => $group['shift_id'],
                'minutes' => $minutes,
                'units' => $units,
                'orders' => $orderCount,
                'base_salary' => $baseSalary,
                'bonus' => $bonus,
                'salary' => $salary,
                'rate' => $rate,
            ];
        }

        return ['days' => count($days), 'shifts' => $byShift, 'details' => $details,
            'pending' => $pending, 'invalid' => $invalid,
            'bonus' => array_sum(array_column($byShift, 'bonus')),
            'salary' => array_sum(array_column($byShift, 'salary')),
            'missing_rates' => count(array_filter($byShift, fn ($s) => $s['days'] > 0 && $s['rate'] === null))];
    }
}
