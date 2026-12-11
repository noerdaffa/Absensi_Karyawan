<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(string $role = 'karyawan', string $name = 'Karyawan Laporan'): User
    {
        return User::create([
            'name' => $name,
            'email' => $role.'-report-'.uniqid().'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_admin_report_and_csv_include_approved_leaves_with_latest_attendance_data(): void
    {
        $admin = $this->createUser('admin', 'Admin Laporan');
        $employee = $this->createUser('karyawan', 'Uji Laporan '.uniqid());

        Attendance::create([
            'user_id' => $employee->id,
            'date' => '2026-12-01',
            'time_in' => '06:55:00',
            'shift' => 'normal',
            'status' => 'hadir',
        ]);

        Attendance::create([
            'user_id' => $employee->id,
            'date' => '2026-12-02',
            'time_in' => '07:20:00',
            'shift' => 'normal',
            'status' => 'terlambat',
        ]);

        // Alpa on a day that later gets an approved sick leave should not count as alpa.
        Attendance::create([
            'user_id' => $employee->id,
            'date' => '2026-12-03',
            'status' => 'alpa',
        ]);

        Leave::create([
            'user_id' => $employee->id,
            'type' => 'masuk_terlambat',
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'reason' => 'Ban bocor',
            'status' => 'approved',
        ]);

        Leave::create([
            'user_id' => $employee->id,
            'type' => 'sakit',
            'start_date' => '2026-12-03',
            'end_date' => '2026-12-03',
            'reason' => 'Demam',
            'status' => 'approved',
        ]);

        // Pending and rejected requests must not appear in report counts.
        Leave::create([
            'user_id' => $employee->id,
            'type' => 'izin',
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-05',
            'reason' => 'Masih menunggu',
            'status' => 'pending',
        ]);

        Leave::create([
            'user_id' => $employee->id,
            'type' => 'izin',
            'start_date' => '2026-12-06',
            'end_date' => '2026-12-06',
            'reason' => 'Ditolak',
            'status' => 'rejected',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index', ['month' => '2026-12']));

        $response->assertOk()
            ->assertSee($employee->name);

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['month' => '2026-12']));

        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $expectedLine = sprintf('"%s",,%s,1,1,1,1,0', $employee->name, $employee->email);
        $expectedUnquoted = sprintf('%s,,%s,1,1,1,1,0', $employee->name, $employee->email);
        $this->assertTrue(
            str_contains($csv, $expectedLine) || str_contains($csv, $expectedUnquoted),
            "CSV did not contain expected employee counts row:\n{$csv}"
        );
    }

    public function test_multiday_approved_leave_splits_counts_across_months(): void
    {
        $admin = $this->createUser('admin', 'Admin Split');
        $employee = $this->createUser('karyawan', 'Uji Split '.uniqid());

        Leave::create([
            'user_id' => $employee->id,
            'type' => 'cuti',
            'start_date' => '2026-11-29',
            'end_date' => '2026-12-02',
            'reason' => 'Cuti lintas bulan',
            'status' => 'approved',
        ]);

        $novCsv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['month' => '2026-11']))
            ->streamedContent();
        $decCsv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['month' => '2026-12']))
            ->streamedContent();

        $this->assertTrue(
            str_contains($novCsv, "{$employee->email},0,0,2,0,0"),
            "November CSV mismatch:\n{$novCsv}"
        );
        $this->assertTrue(
            str_contains($decCsv, "{$employee->email},0,0,2,0,0"),
            "December CSV mismatch:\n{$decCsv}"
        );
    }

    public function test_pdf_report_includes_official_pt_nok_indonesia_letterhead(): void
    {
        $admin = $this->createUser('admin', 'Admin PDF Kop');
        $employee = $this->createUser('karyawan', 'Karyawan PDF '.uniqid());
        $employee->setAttribute('report_counts', [
            'hadir' => 1,
            'terlambat' => 0,
            'izin' => 1,
            'sakit' => 0,
            'alpa' => 0,
        ]);

        $html = view('admin.reports.pdf', [
            'month' => '2026-12',
            'employees' => collect([$employee]),
        ])->render();

        $this->assertStringContainsString('PT. NOK INDONESIA', $html);
        $this->assertStringContainsString('Oil Seal, O-Ring, Gasket, Ultra Bush, Chain-Tensioner &amp; Damper', $html);
        $this->assertStringContainsString('Kawasan Industri MM2100, Jl. Sulawesi II Blok F-3 &amp; F-4, Desa Gandamekar, Kecamatan Cikarang Barat, Kabupaten Bekasi, Jawa Barat', $html);
        $this->assertStringContainsString('NOMOR: HRD/LKK/XII/2026', $html);
        $this->assertStringContainsString('Yth.', $html);
        $this->assertStringContainsString('HRD PT. NOK Indonesia,', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);

        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export-pdf', ['month' => '2026-12']));

        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
