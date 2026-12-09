<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createUser(string $role = 'karyawan'): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Uji' : 'Karyawan Uji',
            'email' => $role.'-'.uniqid().'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_employee_dashboard_shows_checkout_section_below_checkin_section(): void
    {
        $employee = $this->createUser();

        $response = $this->actingAs($employee)->get(route('karyawan.dashboard'));

        $response->assertOk()
            ->assertSee('Normal')
            ->assertSee('07:00–17:00 WIB')
            ->assertDontSee('Shift 1')
            ->assertDontSee('Shift 2')
            ->assertDontSee('Shift 3')
            ->assertSeeInOrder([
                'id="absensi-hari-ini"',
                'Absensi masuk hari ini',
                'id="absensi-pulang"',
                'Absensi pulang hari ini',
                'Absensi pulang belum tersedia',
                'btn btn-secondary btn-lg px-4',
            ], false);
    }

    public function test_employee_checking_in_before_normal_shift_start_is_marked_hadir(): void
    {
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-09 06:45:00');

        $this->actingAs($employee)
            ->post(route('attendance.masuk'))
            ->assertSessionHas('success', 'Absensi masuk Shift Normal berhasil dicatat pada 06:45 WIB.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'date' => '2026-12-09',
            'time_in' => '06:45:00',
            'shift' => 'normal',
            'status' => 'hadir',
        ]);
    }

    public function test_employee_cannot_check_out_before_checking_in(): void
    {
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-09 17:00:00');

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('attendance.pulang'))
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHas('error', 'Anda belum melakukan absensi masuk hari ini.');

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $employee->id,
            'date' => '2026-12-09',
        ]);
    }

    public function test_employee_can_check_in_and_check_out_same_day(): void
    {
        $employee = $this->createUser();

        Carbon::setTestNow('2026-12-09 07:55:00');
        $this->actingAs($employee)
            ->post(route('attendance.masuk'))
            ->assertSessionHas('success');

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Anda belum melakukan absensi pulang');

        Carbon::setTestNow('2026-12-09 17:05:00');
        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('attendance.pulang'))
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHas('success', 'Absensi pulang Shift Normal berhasil dicatat pada 17:05 WIB.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'date' => '2026-12-09',
            'time_in' => '07:55:00',
            'time_out' => '17:05:00',
            'shift' => 'normal',
            'status' => 'terlambat',
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Absensi pulang Anda sudah tercatat')
            ->assertSee('17:05 WIB')
            ->assertSee('Tepat waktu')
            ->assertSeeInOrder([
                'id="absensi-pulang"',
                'btn btn-success btn-lg px-4',
                'Absensi pulang tercatat',
            ], false);
    }

    public function test_employee_can_check_out_early_and_cannot_check_out_twice(): void
    {
        $employee = $this->createUser();

        Carbon::setTestNow('2026-12-09 07:00:00');
        $this->actingAs($employee)->post(route('attendance.masuk'));

        Carbon::setTestNow('2026-12-09 15:30:00');
        $this->actingAs($employee)
            ->post(route('attendance.pulang'))
            ->assertSessionHas('success');

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Pulang awal');

        Carbon::setTestNow('2026-12-09 17:10:00');
        $this->actingAs($employee)
            ->post(route('attendance.pulang'))
            ->assertSessionHas('info', 'Absensi pulang Anda hari ini sudah tercatat.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'date' => '2026-12-09',
            'time_out' => '15:30:00',
            'status' => 'hadir',
        ]);
    }

    public function test_employee_on_overnight_shift_can_check_out_next_morning(): void
    {
        config()->set('shifts.items', [
            ['id' => 'normal', 'name' => 'Normal', 'start' => '07:00', 'end' => '17:00'],
            ['id' => 'shift-3', 'name' => 'Shift 3', 'start' => '22:00', 'end' => '07:00'],
        ]);

        $employee = $this->createUser();

        Carbon::setTestNow('2026-12-09 22:00:00');
        $this->actingAs($employee)->post(route('attendance.masuk'));

        Carbon::setTestNow('2026-12-10 07:05:00');
        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Absensi pulang shift sebelumnya')
            ->assertSee('Anda belum melakukan absensi pulang');

        $this->actingAs($employee)
            ->post(route('attendance.pulang'))
            ->assertSessionHas('success', 'Absensi pulang Shift 3 berhasil dicatat pada 07:05 WIB.');

        $attendance = Attendance::where('user_id', $employee->id)
            ->where('date', '2026-12-09')
            ->firstOrFail();

        $this->assertSame('07:05:00', $attendance->time_out);
        $this->assertSame('tepat waktu', $attendance->checkout_status);
    }

    public function test_yesterday_daytime_attendance_without_checkout_does_not_allow_checkout_today(): void
    {
        $employee = $this->createUser();

        Attendance::create([
            'user_id' => $employee->id,
            'date' => '2026-12-08',
            'time_in' => '07:55:00',
            'shift' => 'shift-1',
            'status' => 'terlambat',
        ]);

        Carbon::setTestNow('2026-12-09 08:00:00');
        $this->actingAs($employee)
            ->post(route('attendance.pulang'))
            ->assertSessionHas('error', 'Anda belum melakukan absensi masuk hari ini.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'date' => '2026-12-08',
            'time_out' => null,
        ]);
    }

    public function test_admin_dashboard_displays_checkout_time_and_blocks_admin_from_employee_checkout(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('karyawan');

        Carbon::setTestNow('2026-12-09 07:00:00');
        $this->actingAs($employee)->post(route('attendance.masuk'));

        Carbon::setTestNow('2026-12-09 17:05:00');
        $this->actingAs($employee)->post(route('attendance.pulang'));

        $this->actingAs($admin)
            ->post(route('attendance.pulang'))
            ->assertForbidden();

        $expectedPulangCount = Attendance::where('date', '2026-12-09')
            ->whereNotNull('time_out')
            ->count();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Jam pulang')
            ->assertSee('17:05 WIB')
            ->assertSee($expectedPulangCount.' pulang');
    }
}
