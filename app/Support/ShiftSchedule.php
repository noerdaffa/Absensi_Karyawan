<?php

namespace App\Support;

class ShiftSchedule
{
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
}
