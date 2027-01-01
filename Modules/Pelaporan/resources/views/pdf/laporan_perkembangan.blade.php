<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perkembangan Siswa ABK - {{ $isi['abk']['nama'] ?? 'InkluSkill' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 16mm 22mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.45;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .kop {
            border-bottom: 2px solid #0f4c81;
            padding-bottom: 10px;
            margin-bottom: 14px;
            width: 100%;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f4c81;
            margin: 0 0 2px 0;
            letter-spacing: 0.3px;
        }
        .kop-sub {
            font-size: 9.5px;
            color: #475569;
            margin: 0;
        }
        .kop-badge {
            text-align: right;
            vertical-align: top;
        }
        .badge-box {
            display: inline-block;
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .section {
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f4c81;
            border-left: 3px solid #0f4c81;
            padding-left: 8px;
            margin: 0 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .meta-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .meta-label {
            width: 18%;
            font-weight: bold;
            color: #475569;
            background-color: #f1f5f9;
        }
        .meta-val {
            width: 32%;
            color: #0f172a;
        }
        .metrics-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px;
        }
        .metric-card {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #0f4c81;
            padding: 8px;
            text-align: center;
            vertical-align: top;
        }
        .metric-value {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .metric-label {
            font-size: 8.5px;
            color: #64748b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .data-table th {
            background-color: #0f4c81;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 8px;
            font-size: 9px;
            border: 1px solid #0f4c81;
        }
        .data-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .text-center {
            text-align: center;
        }
        .catatan-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 3px solid #64748b;
            padding: 8px 10px;
            font-size: 9.5px;
            color: #334155;
        }
        .footer {
            position: fixed;
            bottom: -14mm;
            left: 0;
            right: 0;
            height: 12mm;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 8.5px;
            color: #64748b;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .page-num:after {
            content: "Halaman " counter(page);
        }
        .muted {
            color: #64748b;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>InkluSkill &bull; Laporan Perkembangan Siswa ABK (#{{ $laporan->id_laporan }})</td>
                <td style="text-align: right;">
                    Dicetak: {{ $dicetak->format('d/m/Y H:i') }} &nbsp;|&nbsp; <span class="page-num"></span>
                </td>
            </tr>
        </table>
    </div>

    <div class="kop">
        <table class="kop-table">
            <tr>
                <td>
                    <div class="kop-title">INKLUSKILL</div>
                    <p class="kop-sub">Sistem Informasi Pelatihan, Validasi Kompetensi &amp; Penyaluran Kerja Siswa ABK</p>
                    <p class="kop-sub">Dokumen Resmi Laporan Perkembangan Peserta Didik</p>
                </td>
                <td class="kop-badge">
                    <div class="badge-box">
                        LAPORAN {{ strtoupper($laporan->jenis) }}<br>
                        Periode: {{ $laporan->periode }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2 class="section-title">Identitas Siswa &amp; Laporan</h2>
        <table class="meta-table">
            <tr>
                <td class="meta-label">Nama Siswa</td>
                <td class="meta-val">{{ $isi['abk']['nama'] ?? '-' }}</td>
                <td class="meta-label">NISN</td>
                <td class="meta-val">{{ $isi['abk']['nisn'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Sekolah</td>
                <td class="meta-val">{{ $isi['abk']['sekolah'] ?? '-' }}</td>
                <td class="meta-label">Wilayah</td>
                <td class="meta-val">{{ $isi['abk']['wilayah'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Kategori Kebutuhan</td>
                <td class="meta-val">{{ $isi['abk']['kategori_kebutuhan'] ?? '-' }}</td>
                <td class="meta-label">Tanggal Lahir</td>
                <td class="meta-val">{{ $isi['abk']['tgl_lahir'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Guru Pendamping</td>
                <td class="meta-val">{{ $isi['abk']['guru_pendamping'] ?? '-' }}</td>
                <td class="meta-label">Orang Tua / Wali</td>
                <td class="meta-val">{{ $isi['abk']['orang_tua'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Periode Laporan</td>
                <td class="meta-val">{{ $laporan->periode }}</td>
                <td class="meta-label">Tanggal Dibuat</td>
                <td class="meta-val">{{ $laporan->tgl_dibuat?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2 class="section-title">Ringkasan Metrik Perkembangan</h2>
        <table class="metrics-table">
            <tr>
                <td class="metric-card">
                    <div class="metric-value">{{ $isi['asesmen']['rata_rata_terakhir'] ?? '-' }}</div>
                    <div class="metric-label">Rata-rata Asesmen Final</div>
                </td>
                <td class="metric-card">
                    <div class="metric-value">{{ $isi['pelatihan']['hadir'] }} / {{ $isi['pelatihan']['total_sesi'] }}</div>
                    <div class="metric-label">Kehadiran Pelatihan</div>
                </td>
                <td class="metric-card">
                    <div class="metric-value">{{ $isi['pelatihan']['nilai_praktik_rata_rata'] ?? '-' }}</div>
                    <div class="metric-label">Rata-rata Nilai Praktik</div>
                </td>
                <td class="metric-card">
                    <div class="metric-value">{{ $isi['portofolio']['total_terverifikasi'] }}</div>
                    <div class="metric-label">Bukti Terverifikasi</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2 class="section-title">Asesmen Final Terakhir</h2>
        @if ($isi['asesmen']['terakhir'])
            <p style="margin: 0 0 6px 0;">
                <strong>Periode:</strong> {{ $isi['asesmen']['terakhir']['periode'] }}
                &nbsp;|&nbsp; <strong>Tanggal:</strong> {{ $isi['asesmen']['terakhir']['tgl_asesmen'] ?? '-' }}
                @if ($isi['asesmen']['perubahan_dari_periode_sebelumnya'] !== null)
                    &nbsp;|&nbsp; <strong>Perubahan dari Periode Sebelumnya:</strong>
                    {{ $isi['asesmen']['perubahan_dari_periode_sebelumnya'] >= 0 ? '+' : '' }}{{ $isi['asesmen']['perubahan_dari_periode_sebelumnya'] }}
                @endif
            </p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 22%;">Aspek</th>
                        <th style="width: 36%;">Indikator</th>
                        <th style="width: 10%; text-align: center;">Nilai</th>
                        <th style="width: 32%;">Catatan Observasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($isi['asesmen']['terakhir']['detail'] as $det)
                        <tr>
                            <td>{{ $det['aspek'] ?? '-' }}</td>
                            <td>{{ $det['indikator'] ?? '-' }}</td>
                            <td class="text-center">{{ $det['nilai'] ?? '-' }}</td>
                            <td>{{ $det['catatan_observasi'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">Belum terdapat data asesmen berstatus final.</p>
        @endif
    </div>

    <div class="section">
        <h2 class="section-title">Riwayat Pelatihan</h2>
        @if (count($isi['pelatihan']['riwayat']) > 0)
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Modul Pelatihan</th>
                        <th style="width: 18%;">Kompetensi</th>
                        <th style="width: 14%;">Tanggal</th>
                        <th style="width: 13%;">Kehadiran</th>
                        <th style="width: 10%; text-align: center;">Nilai</th>
                        <th style="width: 15%;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($isi['pelatihan']['riwayat'] as $item)
                        <tr>
                            <td>{{ $item['judul_modul'] ?? '-' }}</td>
                            <td>{{ $item['kompetensi'] ?? '-' }}</td>
                            <td>{{ $item['tanggal'] ?? '-' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $item['kehadiran'] ?? '-')) }}</td>
                            <td class="text-center">{{ $item['nilai_praktik'] ?? '-' }}</td>
                            <td>{{ $item['catatan'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">Belum ada catatan hasil pelatihan.</p>
        @endif
    </div>

    <div class="section">
        <h2 class="section-title">Kompetensi Terverifikasi</h2>
        @if (count($isi['portofolio']['per_keterampilan']) > 0)
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 45%;">Keterampilan</th>
                        <th style="width: 35%;">Kategori</th>
                        <th style="width: 20%; text-align: center;">Jumlah Bukti Terverifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($isi['portofolio']['per_keterampilan'] as $ket)
                        <tr>
                            <td>{{ $ket['nama_keterampilan'] }}</td>
                            <td>{{ $ket['kategori'] }}</td>
                            <td class="text-center">{{ $ket['jumlah_terverifikasi'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">Belum ada bukti kompetensi yang terverifikasi.</p>
        @endif
    </div>

    <div class="section">
        <h2 class="section-title">Status Persetujuan &amp; Penyaluran Kerja</h2>
        <table class="meta-table">
            <tr>
                <td class="meta-label">Status Persetujuan</td>
                <td class="meta-val">{{ $isi['status_persetujuan']['status'] ?? 'Belum ada' }}</td>
                <td class="meta-label">Status Penyaluran</td>
                <td class="meta-val">{{ $isi['penyaluran_terakhir']['status'] ?? 'Belum ada' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Jenis Data Diizinkan</td>
                <td class="meta-val">
                    {{ count($isi['status_persetujuan']['jenis_data_diizinkan'] ?? []) > 0 ? implode(', ', $isi['status_persetujuan']['jenis_data_diizinkan']) : '-' }}
                </td>
                <td class="meta-label">Mitra &amp; Posisi</td>
                <td class="meta-val">
                    @if ($isi['penyaluran_terakhir'])
                        {{ $isi['penyaluran_terakhir']['perusahaan'] ?? '-' }} ({{ $isi['penyaluran_terakhir']['posisi'] ?? '-' }})
                    @else
                        -
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @if ($laporan->catatan_data)
        <div class="section">
            <h2 class="section-title">Catatan Data</h2>
            <div class="catatan-box">{{ $laporan->catatan_data }}</div>
        </div>
    @endif
</body>
</html>
