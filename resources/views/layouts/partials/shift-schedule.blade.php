<section class="card mb-4 reveal" aria-labelledby="shift-schedule-title">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1" id="shift-schedule-title">Jadwal shift</h2>
                <small class="text-muted">Waktu Indonesia Barat (WIB)</small>
            </div>
            <div class="shift-live-summary" aria-live="polite">
                <div><small class="text-muted d-block">Shift jika absen sekarang</small><strong data-shift-summary>Memuat...</strong></div>
                <span class="shift-live-clock"><i class="bi bi-clock me-1"></i><span data-live-clock>--:--:--</span> WIB</span>
            </div>
        </div>

        <div class="shift-cards-scroll" role="region" aria-label="Daftar shift" tabindex="0">
            <div class="shift-cards-row">
                @foreach (config('shifts.items') as $shift)
                    <article class="shift-card" data-shift-card="{{ $shift['id'] }}">
                        <div class="shift-card-heading">
                            <strong>{{ $shift['name'] }}</strong>
                            <span class="badge rounded-pill text-bg-secondary" data-shift-state="{{ $shift['id'] }}">Terjadwal</span>
                        </div>
                        <p class="shift-card-hours mb-1">{{ $shift['start'] }}–{{ $shift['end'] }} WIB</p>
                        <small class="text-muted">Jam kerja</small>
                    </article>
                @endforeach
            </div>
        </div>
        @if (count(config('shifts.items', [])) > 1)
            <small class="text-muted d-block mt-2"><i class="bi bi-info-circle me-1"></i>Jika jam shift bertumpang tindih, absensi mengikuti shift dengan jam mulai terbaru.</small>
        @else
            <small class="text-muted d-block mt-2"><i class="bi bi-info-circle me-1"></i>Absensi masuk setelah jam mulai shift akan tercatat terlambat.</small>
        @endif
    </div>
</section>
