<?php

namespace App\Models;

use App\Support\ShiftSchedule;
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
        'shift',
        'status',
        'notes',
    ];

    public function getShiftNameAttribute(): ?string
    {
        $shiftId = $this->shift;

        if (! $shiftId && $this->time_in) {
            return ShiftSchedule::forTime($this->time_in)['name'] ?? null;
        }

        foreach (config('shifts.items', []) as $shift) {
            if ($shift['id'] === $shiftId) {
                return $shift['name'];
            }
        }

        return null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
