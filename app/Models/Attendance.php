<?php

namespace App\Models;

use App\Support\ShiftSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $casts = [
        'date' => 'date',
    ];

    protected $fillable = [
        'user_id',
        'date',
        'time_in',
        'time_out',
        'shift',
        'status',
        'notes',
    ];

    public function resolvedShift(): ?array
    {
        if ($this->shift && ($shift = ShiftSchedule::find($this->shift))) {
            return $shift;
        }

        return $this->time_in ? ShiftSchedule::forTime($this->time_in) : null;
    }

    public function getShiftNameAttribute(): ?string
    {
        return $this->resolvedShift()['name'] ?? null;
    }

    /**
     * Resolve the scheduled shift window for this attendance record.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function shiftWindow(): ?array
    {
        if (! $this->date || ! $this->time_in) {
            return null;
        }

        return ShiftSchedule::windowFor($this->date, $this->time_in, $this->resolvedShift());
    }

    public function getCheckoutStatusAttribute(): ?string
    {
        if (! $this->time_in || ! $this->time_out || ! $this->date) {
            return null;
        }

        $window = $this->shiftWindow();
        if (! $window) {
            return 'tercatat';
        }

        $baseDate = Carbon::instance($this->date)->startOfDay();
        $entryAt = $baseDate->copy()->setTimeFromTimeString($this->time_in);
        $checkoutAt = $baseDate->copy()->setTimeFromTimeString($this->time_out);

        if ($checkoutAt->lessThan($entryAt)) {
            $checkoutAt->addDay();
        }

        return $checkoutAt->greaterThanOrEqualTo($window['end']) ? 'tepat waktu' : 'pulang awal';
    }

    public function canCheckoutOvernightAt(CarbonInterface $now): bool
    {
        if (! $this->time_in || $this->time_out) {
            return false;
        }

        $shift = $this->resolvedShift();
        $window = $this->shiftWindow();

        if (! $shift || ! $window || ! ShiftSchedule::isOvernight($shift)) {
            return false;
        }

        return $window['end']->isSameDay($now)
            && $now->lessThanOrEqualTo($window['end']->copy()->addHours(4));
    }

    public static function resolveCheckoutTarget(User $user, CarbonInterface $now): ?self
    {
        $todayAttendance = static::where('user_id', $user->id)
            ->where('date', $now->toDateString())
            ->first();

        if ($todayAttendance?->time_in) {
            return $todayAttendance;
        }

        $yesterdayAttendance = static::where('user_id', $user->id)
            ->where('date', $now->copy()->subDay()->toDateString())
            ->whereNotNull('time_in')
            ->whereNull('time_out')
            ->first();

        if ($yesterdayAttendance && $yesterdayAttendance->canCheckoutOvernightAt($now)) {
            return $yesterdayAttendance;
        }

        return null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
