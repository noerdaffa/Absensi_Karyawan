@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="page-heading reveal"><div><span class="page-eyebrow">Panel administrasi</span><h1 class="h2 fw-bold mb-1 mt-2">Dashboard Admin</h1><p class="text-muted mb-0"><i class="bi bi-calendar3 me-1"></i>Ringkasan kehadiran {{ now()->translatedFormat('l, d F Y') }}.</p></div><a class="btn btn-primary" href="{{ route('admin.reports.index') }}"><i class="bi bi-bar-chart-line-fill me-1"></i>Lihat laporan</a></div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><div class="card stat-card h-100"><div class="card-body p-4 position-relative" style="z-index:1"><div class="d-flex align-items-start justify-content-between"><div><div class="text-muted small fw-semibold">Total karyawan</div><div class="stat-number text-primary">{{ $totalKaryawan }}</div></div><span class="rounded-4 bg-primary-subtle text-primary p-3"><i class="bi bi-people-fill fs-4"></i></span></div><small class="text-muted">Terdaftar di sistem</small></div></div></div>
    <div class="col-6 col-xl-3 reveal"><div class="card stat-card h-100"><div class="card-body p-4 position-relative" style="z-index:1"><div class="d-flex align-items-start justify-content-between"><div><div class="text-muted small fw-semibold">Sudah absen masuk</div><div class="stat-number text-success">{{ $hadirHariIni }}</div></div><span class="rounded-4 bg-success-subtle text-success p-3"><i class="bi bi-person-check-fill fs-4"></i></span></div><small class="text-muted">Kehadiran tercatat hari ini</small></div></div></div>
    <div class="col-6 col-xl-3 reveal"><div class="card stat-card h-100"><div class="card-body p-4 position-relative" style="z-index:1"><div class="d-flex align-items-start justify-content-between"><div><div class="text-muted small fw-semibold">Terlambat</div><div class="stat-number text-warning">{{ $terlambatHariIni }}</div></div><span class="rounded-4 bg-warning-subtle text-warning-emphasis p-3"><i class="bi bi-alarm-fill fs-4"></i></span></div><small class="text-muted">Setelah jam mulai shift</small></div></div></div>
    <div class="col-6 col-xl-3 reveal"><div class="card stat-card h-100"><div class="card-body p-4 position-relative" style="z-index:1"><div class="d-flex align-items-start justify-content-between"><div><div class="text-muted small fw-semibold">Menunggu persetujuan</div><div class="stat-number text-danger">{{ $cutiMenunggu }}</div></div><span class="rounded-4 bg-danger-subtle text-danger p-3"><i class="bi bi-clipboard2-pulse-fill fs-4"></i></span></div><small class="text-muted">Izin, sakit, atau cuti</small></div></div></div>
</div>

@include('layouts.partials.shift-schedule')

<div class="row g-4">
    <div class="col-xl-7 reveal"><div class="card h-100"><div class="card-body p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h5 fw-bold mb-0">Absensi hari ini</h2><small class="text-muted">Waktu masuk, pulang, dan shift karyawan.</small></div><div class="d-flex flex-wrap gap-1"><span class="badge text-bg-primary">{{ $hadirHariIni }} hadir</span><span class="badge text-bg-success">{{ $pulangHariIni }} pulang</span></div></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Karyawan</th><th>Jam masuk</th><th>Jam pulang</th><th>Shift</th><th>Status</th></tr></thead><tbody>
        @forelse($attendances as $attendance)
            <tr><td><button class="employee-profile-trigger" type="button" data-bs-toggle="modal" data-bs-target="#employeeProfile{{ $attendance->user->id }}" aria-label="Lihat profil {{ $attendance->user->name }}"><x-user-avatar :user="$attendance->user" /><span><strong class="d-block">{{ $attendance->user->name }}</strong><small class="text-muted d-block">{{ $attendance->user->nip ?: $attendance->user->email }}</small></span></button></td><td>{{ $attendance->time_in ? \Carbon\Carbon::parse($attendance->time_in)->format('H:i').' WIB' : '—' }}</td><td>{{ $attendance->time_out ? \Carbon\Carbon::parse($attendance->time_out)->format('H:i').' WIB' : '—' }}</td><td>{{ $attendance->shift_name ?: '—' }}</td><td><span class="badge text-bg-{{ $attendance->status === 'terlambat' ? 'warning' : 'success' }}">{{ ucfirst($attendance->status) }}</span></td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-calendar-x d-block fs-3 mb-2"></i>Belum ada absensi masuk hari ini.</td></tr>
        @endforelse
    </tbody></table></div></div></div></div>
    @foreach ($attendances as $attendance)
        @include('admin.employees.partials.profile-modal', ['employee' => $attendance->user])
    @endforeach
    <div class="col-xl-5 reveal"><div class="card h-100"><div class="card-body p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h5 fw-bold mb-0">Pengajuan menunggu</h2><small class="text-muted">Tinjau dan putuskan permintaan karyawan.</small></div><i class="bi bi-clipboard2-check text-primary fs-4"></i></div>
        @forelse($pendingLeaves as $leave)
            <div class="border rounded-4 p-3 mb-3"><div class="d-flex justify-content-between gap-2"><div><strong>{{ $leave->user->name }}</strong><small class="text-muted d-block">{{ \Carbon\Carbon::parse($leave->start_date)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($leave->end_date)->translatedFormat('d M Y') }}</small></div><span class="badge text-bg-warning align-self-start">{{ $leave->type_label }}</span></div><p class="small mb-3 mt-2">{{ $leave->reason }}</p>@if ($leave->attachment)<div class="mb-3"><a href="{{ route('leaves.attachment', $leave) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip me-1"></i>Lihat lampiran</a></div>@endif<div class="d-flex gap-2"><form action="{{ route('admin.leaves.update-status', $leave) }}" method="POST">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui</button></form><form action="{{ route('admin.leaves.update-status', $leave) }}" method="POST" data-confirm="Tolak pengajuan {{ $leave->user->name }}?">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Tolak</button></form></div></div>
        @empty
            <div class="text-center text-muted py-5"><i class="bi bi-check2-all d-block fs-2 text-success mb-2"></i>Tidak ada pengajuan yang menunggu.</div>
        @endforelse
    </div></div></div>
</div>
@endsection
