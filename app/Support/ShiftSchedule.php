<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class ShiftSchedule
{
    public static function find(?string $id): ?array
    {
        if (! $id) {
            return null;
        }

        foreach (config('shifts.items', []) as $shift) {
            if ($shift['id'] === $id) {
                return $shift;
            }
        }

        return null;
    }

    public static function forTime(string $time): ?array
    {
        $time = substr($time, 0, 5);
        $shifts = config('shifts.items', []);

        usort($shifts, fn (array $left, array $right) => strcmp($left['start'], $right['start']));

        foreach (array_reverse($shifts) as $shift) {
            if ($time >= $shift['start']) {
                return $shift;
            }
        }

        return $shifts ? end($shifts) : null;
    }

    public static function isOvernight(array $shift): bool
    {
        return $shift['end'] <= $shift['start'];
    }

    /**
     * Calculate the shift start and end timestamps around a recorded check-in.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public static function windowFor(CarbonInterface $date, string $timeIn, ?array $shift): ?array
    {
        if (! $shift) {
            return null;
        }

        $baseDate = Carbon::instance($date)->startOfDay();
        $entryAt = $baseDate->copy()->setTimeFromTimeString($timeIn);
        $start = $baseDate->copy()->setTimeFromTimeString($shift['start']);

        if (static::isOvernight($shift) && $start->greaterThan($entryAt)) {
            $start->subDay();
        }

        $end = $start->copy()->setTimeFromTimeString($shift['end']);
        if (static::isOvernight($shift)) {
            $end->addDay();
        }

        return [
            'start' => $start,
            'end' => $end,
        ];
    }
}
