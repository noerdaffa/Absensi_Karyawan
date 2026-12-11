<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $today = today()->toDateString();

        return view('admin.dashboard', [
            'totalKaryawan' => User::where('role', 'karyawan')->count(),
            'hadirHariIni' => Attendance::where('date', $today)->whereNotNull('time_in')->count(),
            'pulangHariIni' => Attendance::where('date', $today)->whereNotNull('time_out')->count(),
            'terlambatHariIni' => Attendance::where('date', $today)->whereNotNull('time_in')->where('status', 'terlambat')->count(),
            'cutiMenunggu' => Leave::where('status', 'pending')->count(),
            'attendances' => Attendance::with('user')->where('date', $today)->whereNotNull('time_in')->latest('time_in')->get(),
            'pendingLeaves' => Leave::with('user')->where('status', 'pending')->oldest()->get(),
        ]);
    }

    public function report(Request $request)
    {
        [$month, $employees] = $this->reportData($request);

        return view('admin.reports.index', compact('employees', 'month'));
    }

    public function exportReport(Request $request)
    {
        [$month, $employees] = $this->reportData($request);
        $filename = "laporan-kehadiran-{$month}.csv";

        return response()->streamDownload(function () use ($employees) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Nama Karyawan', 'NIP', 'Email', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa']);

            foreach ($employees as $employee) {
                $counts = $employee->report_counts;
                fputcsv($output, [
                    $employee->name, $employee->nip, $employee->email,
                    $counts['hadir'], $counts['terlambat'], $counts['izin'],
                    $counts['sakit'], $counts['alpa'],
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportReportPdf(Request $request)
    {
        [$month, $employees] = $this->reportData($request);
        $filename = "laporan-kehadiran-{$month}.pdf";

        return Pdf::loadView('admin.reports.pdf', compact('employees', 'month'))
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    private function reportData(Request $request): array
    {
        $month = $request->query('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month), 404);

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $employees = User::where('role', 'karyawan')
            ->with([
                'attendances' => fn ($query) => $query
                    ->whereDate('date', '>=', $monthStart->toDateString())
                    ->whereDate('date', '<=', $monthEnd->toDateString()),
                'leaves' => fn ($query) => $query
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $monthEnd->toDateString())
                    ->whereDate('end_date', '>=', $monthStart->toDateString()),
            ])
            ->orderBy('name')
            ->get()
            ->each(function (User $employee) use ($monthStart, $monthEnd) {
                $employee->setAttribute('report_counts', $this->buildMonthlyCounts($employee, $monthStart, $monthEnd));
            });

        return [$month, $employees];
    }

    /**
     * Combine recorded attendances with approved leave requests for the selected month.
     *
     * @return array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int}
     */
    private function buildMonthlyCounts(User $employee, Carbon $monthStart, Carbon $monthEnd): array
    {
        $izinDates = [];
        $sakitDates = [];
        $leaveCoveredDates = [];

        foreach ($employee->attendances as $attendance) {
            $dateKey = $attendance->date?->toDateString();
            if (! $dateKey) {
                continue;
            }
            if ($attendance->status === 'izin') {
                $izinDates[$dateKey] = true;
            } elseif ($attendance->status === 'sakit') {
                $sakitDates[$dateKey] = true;
            }
        }

        foreach ($employee->leaves as $leave) {
            $from = $leave->start_date->copy()->startOfDay()->max($monthStart);
            $to = $leave->end_date->copy()->startOfDay()->min($monthEnd);

            foreach (CarbonPeriod::create($from, $to) as $day) {
                $dateKey = $day->toDateString();
                $leaveCoveredDates[$dateKey] = true;

                if ($leave->type === 'sakit') {
                    $sakitDates[$dateKey] = true;
                } else {
                    $izinDates[$dateKey] = true;
                }
            }
        }

        return [
            'hadir' => $employee->attendances->where('status', 'hadir')->count(),
            'terlambat' => $employee->attendances->where('status', 'terlambat')->count(),
            'izin' => count($izinDates),
            'sakit' => count($sakitDates),
            'alpa' => $employee->attendances
                ->filter(fn (Attendance $attendance) => $attendance->status === 'alpa'
                    && ! isset($leaveCoveredDates[$attendance->date?->toDateString()]))
                ->count(),
        ];
    }
}
