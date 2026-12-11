<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kehadiran {{ $month }}</title>
    <style>
        @page { margin: 20px 30px 56px; }
        body { color:#111827; font-family:DejaVu Sans, sans-serif; font-size:10px; line-height:1.45; margin:0; }
        .letterhead { background:#eceff4; border-bottom:2.5px solid #111827; margin:-20px -30px 18px; padding:14px 28px 12px; }
        .letterhead-table { border-collapse:collapse; width:100%; }
        .letterhead-table td { border:0; padding:0; vertical-align:middle; }
        .letterhead-logo { text-align:left; width:102px; }
        .letterhead-logo img { display:block; height:auto; width:94px; }
        .letterhead-body { padding:0 8px; text-align:center; }
        .letterhead-spacer { width:28px; }
        .company-name { color:#0b2468; font-size:14.5px; font-weight:bold; letter-spacing:0.4px; margin-bottom:3px; text-transform:uppercase; }
        .company-desc { color:#1f2937; font-size:8.3px; font-weight:bold; margin-bottom:2px; }
        .company-address { color:#1f2937; font-size:8.2px; }
        .doc-heading { margin:4px 0 14px; text-align:center; }
        .doc-title { font-size:11.5px; font-weight:bold; text-transform:uppercase; }
        .doc-number { font-size:11px; font-weight:bold; margin-top:2px; }
        .letter-meta { border-collapse:collapse; margin-bottom:14px; width:100%; }
        .letter-meta td { border:0; padding:2px 0; vertical-align:top; }
        .meta-label { width:72px; }
        .meta-colon { text-align:center; width:14px; }
        .intro-text { margin:0 0 12px; text-align:justify; text-indent:24px; }
        .closing-text { margin:12px 0 18px; text-indent:24px; }
        .report-table { border-collapse:collapse; width:100%; }
        .report-table th, .report-table td { border:1px solid #374151; padding:6px 7px; }
        .report-table th { background:#f3f5f8; color:#111827; font-size:9.5px; font-weight:bold; text-align:center; }
        .report-table td { font-size:9.5px; }
        .col-no { text-align:center; width:28px; }
        .col-num { text-align:center; width:54px; }
        .employee-name { font-weight:bold; }
        .employee-meta { color:#4b5563; font-size:8.2px; }
        .empty { color:#4b5563; padding:16px; text-align:center; }
        .signature-wrap { border-collapse:collapse; margin-top:10px; width:100%; }
        .signature-wrap td { border:0; padding:0; vertical-align:top; }
        .signature-box { text-align:left; width:220px; }
        .signature-space { height:48px; }
        .signature-name { font-weight:bold; text-decoration:underline; }
        .signature-role { color:#374151; font-size:9px; }
        .page-footer { border-top:1px solid #111827; bottom:-36px; color:#374151; font-size:8px; left:0; padding-top:6px; position:fixed; right:0; text-align:center; }
    </style>
</head>
<body>
    @php
        $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $month);
        $reportPeriod = $monthDate->translatedFormat('F Y');
        $romanMonths = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $documentNumber = sprintf('HRD/LKK/%s/%s', $romanMonths[$monthDate->month] ?? $monthDate->format('m'), $monthDate->format('Y'));
        $logoPath = public_path('images/nok-logo-kop.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;
        $printedBy = auth()->user()?->name ?: 'Administrator HRD';
    @endphp

    <div class="letterhead">
        <table class="letterhead-table">
            <tr>
                <td class="letterhead-logo">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo PT. NOK Indonesia">
                    @endif
                </td>
                <td class="letterhead-body">
                    <div class="company-name">PT. NOK INDONESIA</div>
                    <div class="company-desc">Perusahaan Manufaktur Spare Part Otomotif (Oil Seal, O-Ring, Gasket, Ultra Bush, Chain-Tensioner &amp; Damper)</div>
                    <div class="company-address">Kawasan Industri MM2100, Jl. Sulawesi II Blok F-3 &amp; F-4, Desa Gandamekar, Kecamatan Cikarang Barat, Kabupaten Bekasi, Jawa Barat</div>
                </td>
                <td class="letterhead-spacer"></td>
            </tr>
        </table>
    </div>

    <div class="doc-heading">
        <div class="doc-title">LAPORAN KEHADIRAN KARYAWAN</div>
        <div class="doc-number">NOMOR: {{ $documentNumber }}</div>
    </div>

    <table class="letter-meta">
        <tr>
            <td class="meta-label">Yth.</td>
            <td class="meta-colon">:</td>
            <td>Pimpinan / Manajemen PT. NOK Indonesia</td>
        </tr>
        <tr>
            <td class="meta-label">Dari</td>
            <td class="meta-colon">:</td>
            <td>HRD &amp; Administrasi Kehadiran</td>
        </tr>
        <tr>
            <td class="meta-label">Hal</td>
            <td class="meta-colon">:</td>
            <td>Rekapitulasi Laporan Kehadiran Karyawan Periode {{ $reportPeriod }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal</td>
            <td class="meta-colon">:</td>
            <td>{{ now()->translatedFormat('d F Y') }}</td>
        </tr>
    </table>

    <p class="intro-text">
        Menindaklanjuti pencatatan absensi harian melalui Sistem Kehadiran Terpadu PT. NOK Indonesia, dengan ini kami sampaikan laporan rekapitulasi kehadiran karyawan untuk periode bulan {{ $reportPeriod }} terhadap <strong>{{ $employees->count() }}</strong> karyawan sebagai berikut:
    </p>

    <table class="report-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th>Nama Karyawan</th>
                <th>NIP / Email</th>
                <th class="col-num">Hadir</th>
                <th class="col-num">Terlambat</th>
                <th class="col-num">Izin</th>
                <th class="col-num">Sakit</th>
                <th class="col-num">Alpa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $employee)
                @php($counts = $employee->report_counts)
                <tr>
                    <td class="col-no">{{ $loop->iteration }}</td>
                    <td class="employee-name">{{ $employee->name }}</td>
                    <td class="employee-meta">{{ $employee->nip ?: $employee->email }}</td>
                    <td class="col-num">{{ $counts['hadir'] }}</td>
                    <td class="col-num">{{ $counts['terlambat'] }}</td>
                    <td class="col-num">{{ $counts['izin'] }}</td>
                    <td class="col-num">{{ $counts['sakit'] }}</td>
                    <td class="col-num">{{ $counts['alpa'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Belum ada data karyawan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="closing-text">
        Demikian laporan kehadiran ini kami sampaikan. Atas perhatian Bapak/Ibu kami ucapkan terima kasih.
    </p>

    <table class="signature-wrap">
        <tr>
            <td></td>
            <td class="signature-box">
                <div>Bekasi, {{ now()->translatedFormat('d F Y') }}</div>
                <div>HRD PT. NOK Indonesia,</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $printedBy }}</div>
                <div class="signature-role">Sistem Kehadiran Terpadu</div>
            </td>
        </tr>
    </table>

    <div class="page-footer">
        Dokumen ini diterbitkan melalui Sistem Kehadiran Terpadu PT. NOK Indonesia &middot; Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB
    </div>
</body>
</html>
