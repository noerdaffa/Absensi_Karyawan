<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Support\ShiftSchedule;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function recordEntry(Request $request)
    {
        $now = now();
        $today = $now->toDateString();
        $shift = ShiftSchedule::forTime($now->format('H:i'));
        $attendance = Attendance::where('user_id', $request->user()->id)->where('date', $today)->first();

        if ($attendance?->time_in) {
            return back()->with('info', 'Absensi masuk Anda hari ini sudah tercatat.');
        }

        $shiftStart = ShiftSchedule::windowFor($now, $now->format('H:i:s'), $shift)['start'];

        Attendance::updateOrCreate(
            ['user_id' => $request->user()->id, 'date' => $today],
            [
                'time_in' => $now->format('H:i:s'),
                'shift' => $shift['id'],
                'status' => $now->greaterThan($shiftStart) ? 'terlambat' : 'hadir',
            ]
        );

        return back()->with('success', 'Absensi masuk Shift '.$shift['name'].' berhasil dicatat pada '.$now->format('H:i').' WIB.');
    }

    public function recordExit(Request $request)
    {
        $now = now();
        $attendance = Attendance::resolveCheckoutTarget($request->user(), $now);

        if (! $attendance) {
            return back()->with('error', 'Anda belum melakukan absensi masuk hari ini.');
        }

        if ($attendance->time_out) {
            return back()->with('info', 'Absensi pulang Anda hari ini sudah tercatat.');
        }

        $attendance->update([
            'time_out' => $now->format('H:i:s'),
        ]);

        $shiftLabel = $attendance->shift_name ? $attendance->shift_name.' ' : '';

        return back()->with('success', 'Absensi pulang '.$shiftLabel.'berhasil dicatat pada '.$now->format('H:i').' WIB.');
    }
}
