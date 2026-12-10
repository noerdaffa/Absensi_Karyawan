<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeaveTest extends TestCase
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
            'name' => $role === 'admin' ? 'Admin Izin' : 'Karyawan Izin',
            'email' => $role.'-leave-'.uniqid().'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_before_check_in_form_shows_all_leave_types(): void
    {
        $employee = $this->createUser();

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Izin')
            ->assertSee('<option value="izin"', false)
            ->assertSee('<option value="sakit"', false)
            ->assertSee('<option value="cuti"', false)
            ->assertSee('<option value="masuk_terlambat"', false)
            ->assertSee('<option value="pulang_duluan"', false);
    }

    public function test_after_check_in_form_stays_open_and_only_shows_pulang_duluan(): void
    {
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-10 07:05:00');

        $this->actingAs($employee)->post(route('attendance.masuk'));

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertDontSee('Pengajuan ditutup hari ini')
            ->assertSee('Pengajuan Izin')
            ->assertSee('<option value="pulang_duluan"', false)
            ->assertDontSee('<option value="izin"', false)
            ->assertDontSee('<option value="sakit"', false)
            ->assertDontSee('<option value="cuti"', false)
            ->assertDontSee('<option value="masuk_terlambat"', false);
    }

    public function test_employee_can_submit_pulang_duluan_after_check_in_and_other_types_are_rejected(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-10 07:00:00');

        $this->actingAs($employee)->post(route('attendance.masuk'));

        foreach (['izin', 'sakit', 'cuti', 'masuk_terlambat'] as $blockedType) {
            $this->actingAs($employee)
                ->from(route('karyawan.dashboard'))
                ->post(route('leaves.store'), [
                    'type' => $blockedType,
                    'start_date' => '2026-12-10',
                    'end_date' => '2026-12-10',
                    'reason' => 'Pengajuan tidak seharusnya diterima setelah absen masuk',
                ])
                ->assertRedirect(route('karyawan.dashboard'))
                ->assertSessionHasErrors('type');
        }

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('leaves.store'), [
                'type' => 'pulang_duluan',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'reason' => 'Ada keperluan keluarga mendadak',
            ])
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('leaves', [
            'user_id' => $employee->id,
            'type' => 'pulang_duluan',
            'status' => 'pending',
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Pulang Duluan')
            ->assertDontSee('pulang_duluan"');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pulang Duluan')
            ->assertSee('Ada keperluan keluarga mendadak');
    }

    public function test_employee_with_masuk_terlambat_today_can_still_submit_pulang_duluan_after_check_in(): void
    {
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-10 06:30:00');

        $this->actingAs($employee)
            ->post(route('leaves.store'), [
                'type' => 'masuk_terlambat',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'reason' => 'Ban kendaraan bocor',
            ])
            ->assertSessionHas('success');

        Carbon::setTestNow('2026-12-10 08:15:00');
        $this->actingAs($employee)->post(route('attendance.masuk'));

        Carbon::setTestNow('2026-12-10 13:00:00');
        $this->actingAs($employee)
            ->post(route('leaves.store'), [
                'type' => 'pulang_duluan',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'reason' => 'Keperluan mendadak siang ini',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(
            2,
            Leave::where('user_id', $employee->id)->whereDate('start_date', '2026-12-10')->count()
        );
    }
}
