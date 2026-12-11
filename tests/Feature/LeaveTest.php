<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function test_before_check_in_form_excludes_pulang_duluan_and_renders_upload_box(): void
    {
        $employee = $this->createUser();

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Izin')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="attachment"', false)
            ->assertSee('<option value="izin"', false)
            ->assertSee('<option value="sakit"', false)
            ->assertSee('<option value="cuti"', false)
            ->assertSee('<option value="masuk_terlambat"', false)
            ->assertDontSee('<option value="pulang_duluan"', false);
    }

    public function test_employee_cannot_submit_pulang_duluan_before_check_in(): void
    {
        $employee = $this->createUser();
        Carbon::setTestNow('2026-12-10 06:45:00');

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('leaves.store'), [
                'type' => 'pulang_duluan',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'reason' => 'Ingin pulang duluan sebelum absen masuk',
            ])
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHasErrors('type');

        $this->assertDatabaseMissing('leaves', [
            'user_id' => $employee->id,
            'type' => 'pulang_duluan',
        ]);
    }

    public function test_employee_can_upload_attachment_and_authorized_users_can_view_it(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');
        $employee = $this->createUser();
        $otherEmployee = $this->createUser();

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('leaves.store'), [
                'type' => 'sakit',
                'start_date' => '2026-12-11',
                'end_date' => '2026-12-11',
                'reason' => 'Demam tinggi, surat dokter terlampir',
                'attachment' => UploadedFile::fake()->create('surat-dokter.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $leave = Leave::where('user_id', $employee->id)->latest('id')->firstOrFail();
        $this->assertNotNull($leave->attachment);
        Storage::disk('public')->assertExists($leave->attachment);

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Lihat file');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Lihat lampiran');

        $this->actingAs($employee)->get(route('leaves.attachment', $leave))->assertOk();
        $this->actingAs($admin)->get(route('leaves.attachment', $leave))->assertOk();
        $this->actingAs($otherEmployee)->get(route('leaves.attachment', $leave))->assertForbidden();
    }

    public function test_leave_rejects_invalid_or_oversized_attachment(): void
    {
        Storage::fake('public');
        $employee = $this->createUser();

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('leaves.store'), [
                'type' => 'izin',
                'start_date' => '2026-12-11',
                'end_date' => '2026-12-11',
                'reason' => 'Lampiran tidak valid',
                'attachment' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHasErrors('attachment');

        $this->actingAs($employee)
            ->from(route('karyawan.dashboard'))
            ->post(route('leaves.store'), [
                'type' => 'izin',
                'start_date' => '2026-12-11',
                'end_date' => '2026-12-11',
                'reason' => 'Lampiran terlalu besar',
                'attachment' => UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf'),
            ])
            ->assertRedirect(route('karyawan.dashboard'))
            ->assertSessionHasErrors('attachment');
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
