<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function store(Request $request)
    {
        $alreadyAttendedToday = Attendance::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('date', today()->toDateString())
            ->whereNotNull('time_in')
            ->exists();

        $allowedTypes = array_keys(Leave::availableTypes($alreadyAttendedToday));

        $data = $request->validate([
            'type' => ['required', Rule::in($allowedTypes)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'type.in' => $alreadyAttendedToday
                ? 'Setelah absen masuk hari ini, pengajuan hanya tersedia untuk Pulang Duluan.'
                : 'Jenis pengajuan tidak valid. Untuk Pulang Duluan, silakan absen masuk terlebih dahulu.',
        ]);

        $hasOverlappingRequest = $request->user()->leaves()
            ->whereIn('status', ['pending', 'approved'])
            ->when(
                $data['type'] === 'pulang_duluan',
                fn ($query) => $query->where('type', '!=', 'masuk_terlambat')
            )
            ->when(
                $data['type'] === 'masuk_terlambat',
                fn ($query) => $query->where('type', '!=', 'pulang_duluan')
            )
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($hasOverlappingRequest) {
            return back()->withInput()->with('error', 'Sudah ada pengajuan izin/cuti pada rentang tanggal tersebut.');
        }

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'public');
            if (! $attachmentPath) {
                return back()->withInput()->withErrors(['attachment' => 'Lampiran belum dapat disimpan. Silakan coba lagi.']);
            }
            $data['attachment'] = $attachmentPath;
        } else {
            unset($data['attachment']);
        }

        $request->user()->leaves()->create($data);

        return back()->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function attachment(Request $request, Leave $leave)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $leave->user_id === $user->id, 403);
        abort_unless($leave->attachment && Storage::disk('public')->exists($leave->attachment), 404);

        return Storage::disk('public')->response($leave->attachment);
    }

    public function updateStatus(Request $request, Leave $leave)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $leave->update($data);

        return back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }
}
