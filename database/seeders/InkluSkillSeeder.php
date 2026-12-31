<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Data contoh untuk semua modul, dengan status yang beragam supaya setiap anggota
// bisa menguji modulnya tanpa menunggu modul lain selesai (sampai Fase 3).
// Semua akun memakai kata sandi: password
class InkluSkillSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $ts = ['created_at' => $now, 'updated_at' => $now];
        $pw = Hash::make('password');
        $id = fn (string $table, array $row) => DB::table($table)->insertGetId($row + $ts);
        $idNoTs = fn (string $table, array $row) => DB::table($table)->insertGetId($row);

        // ---------- Institusi ----------
        $slb1 = $id('sekolah', ['nama_sekolah' => 'SLB Negeri 1 Bandung', 'wilayah' => 'Kota Bandung', 'status_verifikasi' => 'terverifikasi']);
        $slb2 = $id('sekolah', ['nama_sekolah' => 'SLB Widya Bhakti', 'wilayah' => 'Kabupaten Bandung', 'status_verifikasi' => 'terverifikasi']);
        $id('sekolah', ['nama_sekolah' => 'SLB Harapan Baru', 'wilayah' => 'Kota Cimahi', 'status_verifikasi' => 'menunggu']);

        // ---------- Pengguna ----------
        $dinas = $id('users', ['username' => 'dinas', 'email' => 'dinas@inkluskill.id', 'password' => $pw, 'nama' => 'Ahmad Fauzi', 'role' => 'dinas', 'status_akun' => 'aktif', 'wilayah_kerja' => 'Kota Bandung', 'level_akses' => 'admin']);
        $guru1 = $id('users', ['username' => 'guru', 'email' => 'guru@inkluskill.id', 'password' => $pw, 'nama' => 'Dita Rahayu', 'role' => 'guru', 'status_akun' => 'aktif', 'nip' => '198705122010012001', 'id_sekolah' => $slb1]);
        $guru2 = $id('users', ['username' => 'guru2', 'email' => 'guru2@inkluskill.id', 'password' => $pw, 'nama' => 'Budi Santoso', 'role' => 'guru', 'status_akun' => 'aktif', 'nip' => '199001032015031002', 'id_sekolah' => $slb2]);
        $id('users', ['username' => 'guru3', 'email' => 'guru3@inkluskill.id', 'password' => $pw, 'nama' => 'Rina Kartika', 'role' => 'guru', 'status_akun' => 'terdaftar', 'id_sekolah' => $slb2]);
        $ortu1 = $id('users', ['username' => 'ortu', 'email' => 'ortu@inkluskill.id', 'password' => $pw, 'nama' => 'Siti Aminah', 'role' => 'orang_tua', 'status_akun' => 'aktif', 'status_verifikasi' => 'terverifikasi', 'no_kontak' => '081234567001']);
        $ortu2 = $id('users', ['username' => 'ortu2', 'email' => 'ortu2@inkluskill.id', 'password' => $pw, 'nama' => 'Hendra Wijaya', 'role' => 'orang_tua', 'status_akun' => 'aktif', 'status_verifikasi' => 'terverifikasi', 'no_kontak' => '081234567002']);
        $ortu3 = $id('users', ['username' => 'ortu3', 'email' => 'ortu3@inkluskill.id', 'password' => $pw, 'nama' => 'Maya Sari', 'role' => 'orang_tua', 'status_akun' => 'terdaftar', 'status_verifikasi' => 'belum', 'token_aktivasi' => 'contoh-token-undangan']);

        // ---------- Administrasi ----------
        foreach ([
            ['wilayah', 'KOTA_BDG', 'Kota Bandung'], ['wilayah', 'KAB_BDG', 'Kabupaten Bandung'], ['wilayah', 'KOTA_CMH', 'Kota Cimahi'],
            ['kategori_kebutuhan', 'TUNARUNGU', 'Tunarungu'], ['kategori_kebutuhan', 'TUNAGRAHITA', 'Tunagrahita'],
            ['kategori_kebutuhan', 'TUNADAKSA', 'Tunadaksa'], ['kategori_kebutuhan', 'AUTISME', 'Autisme'],
        ] as [$k, $kode, $nilai]) {
            $id('master_data', ['kategori' => $k, 'kode' => $kode, 'nilai' => $nilai]);
        }
        $jahit = $id('keterampilan', ['nama_keterampilan' => 'Menjahit', 'kategori' => 'Kerajinan']);
        $boga = $id('keterampilan', ['nama_keterampilan' => 'Tata Boga', 'kategori' => 'Kuliner']);
        $laundry = $id('keterampilan', ['nama_keterampilan' => 'Laundry', 'kategori' => 'Jasa']);
        $id('keterampilan', ['nama_keterampilan' => 'Komputer Dasar', 'kategori' => 'Teknologi']);
        $r1 = $id('rubrik', ['aspek' => 'Motorik halus', 'indikator' => 'Mampu memegang dan mengarahkan alat kerja dengan stabil', 'wajib' => true]);
        $r2 = $id('rubrik', ['aspek' => 'Kemandirian', 'indikator' => 'Menyelesaikan tugas tanpa bantuan langsung', 'wajib' => true]);
        $r3 = $id('rubrik', ['aspek' => 'Komunikasi', 'indikator' => 'Menyampaikan kebutuhan dengan cara yang dipahami orang lain', 'wajib' => false]);

        // ---------- ABK ----------
        $farhan = $id('abk', ['nisn' => '0051234001', 'nama' => 'Farhan Maulana', 'tgl_lahir' => '2006-03-15', 'kategori_kebutuhan' => 'Tunarungu', 'minat' => 'Menjahit, desain pakaian', 'kemampuan_awal' => 'Teliti, motorik halus baik', 'kebutuhan_akomodasi' => 'Instruksi tertulis atau bahasa isyarat', 'status_profil' => 'aktif', 'id_sekolah' => $slb1, 'id_guru' => $guru1, 'id_orang_tua' => $ortu1]);
        $sari = $id('abk', ['nisn' => '0061234002', 'nama' => 'Sari Dewi', 'tgl_lahir' => '2007-07-22', 'kategori_kebutuhan' => 'Tunagrahita', 'minat' => 'Memasak kue', 'kemampuan_awal' => 'Mengikuti langkah sederhana', 'kebutuhan_akomodasi' => 'Langkah kerja bergambar', 'status_profil' => 'aktif', 'id_sekolah' => $slb1, 'id_guru' => $guru1, 'id_orang_tua' => $ortu1]);
        $rizky = $id('abk', ['nisn' => '0051234003', 'nama' => 'Rizky Pratama', 'tgl_lahir' => '2005-11-10', 'kategori_kebutuhan' => 'Tunadaksa', 'minat' => 'Laundry, administrasi', 'kemampuan_awal' => 'Rapi dan disiplin', 'kebutuhan_akomodasi' => 'Akses kursi roda', 'status_profil' => 'aktif', 'id_sekolah' => $slb2, 'id_guru' => $guru2, 'id_orang_tua' => $ortu2]);
        $ayu = $id('abk', ['nisn' => '0061234004', 'nama' => 'Ayu Lestari', 'tgl_lahir' => '2007-05-30', 'kategori_kebutuhan' => 'Autisme', 'minat' => 'Menyusun dan merapikan barang', 'status_profil' => 'draft', 'id_sekolah' => $slb2, 'id_guru' => $guru2, 'id_orang_tua' => $ortu3]);

        // ---------- Asesmen ----------
        $as1 = $id('asesmen', ['id_abk' => $farhan, 'id_guru' => $guru1, 'periode' => '2026-S1', 'ringkasan_capaian' => 'Siap kerja di bidang konveksi', 'status' => 'final', 'tgl_asesmen' => '2026-11-20']);
        $as2 = $id('asesmen', ['id_abk' => $sari, 'id_guru' => $guru1, 'periode' => '2026-S1', 'status' => 'draft', 'tgl_asesmen' => '2026-12-10']);
        $as3 = $id('asesmen', ['id_abk' => $rizky, 'id_guru' => $guru2, 'periode' => '2026-S1', 'ringkasan_capaian' => 'Mandiri untuk pekerjaan laundry', 'status' => 'final', 'tgl_asesmen' => '2026-11-25']);
        foreach ([[$as1, $r1, 4], [$as1, $r2, 4], [$as1, $r3, 3], [$as2, $r1, 3], [$as3, $r1, 3], [$as3, $r2, 4]] as [$a, $r, $n]) {
            $id('detail_asesmen', ['id_asesmen' => $a, 'id_rubrik' => $r, 'nilai' => $n, 'catatan_observasi' => 'Observasi praktik di kelas']);
        }

        // ---------- Persetujuan ----------
        $p1 = $id('persetujuan', ['id_abk' => $farhan, 'id_orang_tua' => $ortu1, 'tujuan_pemrosesan' => 'Pencocokan kerja dengan mitra industri', 'jenis_data' => 'profil,asesmen,portofolio', 'status' => 'disetujui', 'keputusan' => 'setuju', 'periode_mulai' => '2026-12-01', 'periode_selesai' => '2027-06-30', 'waktu_persetujuan' => '2026-12-01 09:00:00']);
        $id('persetujuan', ['id_abk' => $sari, 'id_orang_tua' => $ortu1, 'tujuan_pemrosesan' => 'Pencocokan kerja dengan mitra industri', 'jenis_data' => 'profil,asesmen,portofolio', 'status' => 'menunggu_persetujuan']);
        $p3 = $id('persetujuan', ['id_abk' => $rizky, 'id_orang_tua' => $ortu2, 'tujuan_pemrosesan' => 'Pencocokan kerja dengan mitra industri', 'jenis_data' => 'profil,portofolio', 'status' => 'disetujui', 'keputusan' => 'setuju', 'periode_mulai' => '2026-12-05', 'periode_selesai' => '2027-06-30', 'waktu_persetujuan' => '2026-12-05 10:00:00']);
        $id('persetujuan', ['id_abk' => $ayu, 'id_orang_tua' => $ortu3, 'tujuan_pemrosesan' => 'Pencocokan kerja dengan mitra industri', 'jenis_data' => 'profil', 'status' => 'perlu_verifikasi_akun']);
        foreach ([[$p1, 'dinas', 'profil'], [$p1, 'dinas', 'portofolio'], [$p3, 'dinas', 'profil'], [$p3, 'dinas', 'portofolio']] as [$p, $role, $jenis]) {
            $id('hak_akses', ['id_persetujuan' => $p, 'role_pihak' => $role, 'jenis_data' => $jenis, 'izin' => true]);
        }

        // ---------- Pelatihan ----------
        $mJahit = $id('modul_pelatihan', ['id_penyusun' => $guru1, 'judul' => 'Menjahit Lurus dengan Mesin', 'kompetensi' => 'Menjahit', 'level' => 1, 'langkah' => "1. Kenali bagian mesin\n2. Pasang benang\n3. Jahit garis lurus", 'alat_bahan' => 'Mesin jahit, kain perca, benang', 'status' => 'diterbitkan']);
        $mBoga = $id('modul_pelatihan', ['id_penyusun' => $guru1, 'judul' => 'Membuat Kue Kering', 'kompetensi' => 'Tata Boga', 'level' => 1, 'status' => 'draft']);
        $mLaundry = $id('modul_pelatihan', ['id_penyusun' => $dinas, 'judul' => 'Mencuci dan Melipat Pakaian', 'kompetensi' => 'Laundry', 'level' => 1, 'status' => 'diterbitkan']);
        $tna = $id('kebutuhan_tna', ['id_disnaker' => $dinas, 'wilayah' => 'Kota Bandung', 'kompetensi' => 'Menjahit', 'periode' => '2027']);
        DB::table('kebutuhan_tna_modul')->insert(['id_tna' => $tna, 'id_modul' => $mJahit]);
        $j1 = $id('jadwal_pelatihan', ['id_modul' => $mJahit, 'id_guru' => $guru1, 'tanggal' => '2026-12-15', 'lokasi' => 'Ruang Keterampilan SLB N 1', 'status' => 'selesai']);
        $j2 = $id('jadwal_pelatihan', ['id_modul' => $mLaundry, 'id_guru' => $guru2, 'tanggal' => '2026-12-18', 'lokasi' => 'Ruang Praktik SLB Widya Bhakti', 'status' => 'terlaksana']);
        $id('jadwal_pelatihan', ['id_modul' => $mJahit, 'id_guru' => $guru1, 'tanggal' => '2027-01-12', 'lokasi' => 'Ruang Keterampilan SLB N 1', 'status' => 'dijadwalkan']);
        $h1 = $id('hasil_pelatihan', ['id_jadwal' => $j1, 'id_abk' => $farhan, 'kehadiran' => 'hadir', 'nilai_praktik' => 88, 'catatan' => 'Jahitan rapi dan lurus', 'file_dokumentasi' => 'dokumentasi/farhan-jahit.jpg', 'status' => 'final']);
        $id('hasil_pelatihan', ['id_jadwal' => $j1, 'id_abk' => $sari, 'kehadiran' => 'izin', 'status' => 'final']);
        $h3 = $id('hasil_pelatihan', ['id_jadwal' => $j2, 'id_abk' => $rizky, 'kehadiran' => 'hadir', 'nilai_praktik' => 80, 'catatan' => 'Melipat rapi', 'status' => 'draft']);
        $mo = $id('modul_ortu', ['id_abk' => $farhan, 'id_guru' => $guru1, 'id_modul' => $mJahit, 'judul' => 'Latihan Menjahit di Rumah', 'tugas' => 'Dampingi Farhan menjahit lurus 20 menit lalu foto hasilnya', 'deadline' => '2027-01-10', 'status' => 'aktif']);
        $id('log_latihan_rumah', ['id_modul_ortu' => $mo, 'id_abk' => $farhan, 'id_orang_tua' => $ortu1, 'catatan' => 'Latihan 20 menit, lancar']);

        // ---------- Portofolio dan Validasi ----------
        $porto = [];
        foreach ([$farhan, $sari, $rizky, $ayu] as $abk) {
            $porto[$abk] = $id('portofolio', ['id_abk' => $abk]);
        }
        $b1 = $id('bukti_kompetensi', ['id_portofolio' => $porto[$farhan], 'id_keterampilan' => $jahit, 'id_guru' => $guru1, 'id_hasil_pelatihan' => $h1, 'nama_file' => 'farhan-jahit.jpg', 'tipe_file' => 'image/jpeg', 'ukuran_file' => 420000, 'keterangan' => 'Hasil jahitan lurus', 'status_validasi' => 'terverifikasi', 'tgl_unggah' => '2026-12-15']);
        $b2 = $id('bukti_kompetensi', ['id_portofolio' => $porto[$sari], 'id_keterampilan' => $boga, 'id_guru' => $guru1, 'nama_file' => 'sari-kue.mp4', 'tipe_file' => 'video/mp4', 'ukuran_file' => 8500000, 'keterangan' => 'Membuat kue kering', 'status_validasi' => 'menunggu_validasi', 'tgl_unggah' => '2026-12-20']);
        $b3 = $id('bukti_kompetensi', ['id_portofolio' => $porto[$rizky], 'id_keterampilan' => $laundry, 'id_guru' => $guru2, 'id_hasil_pelatihan' => $h3, 'nama_file' => 'rizky-laundry.jpg', 'tipe_file' => 'image/jpeg', 'ukuran_file' => 380000, 'keterangan' => 'Melipat pakaian', 'status_validasi' => 'terverifikasi', 'tgl_unggah' => '2026-12-18']);
        $b4 = $id('bukti_kompetensi', ['id_portofolio' => $porto[$rizky], 'id_keterampilan' => $laundry, 'id_guru' => $guru2, 'nama_file' => 'rizky-setrika.jpg', 'tipe_file' => 'image/jpeg', 'ukuran_file' => 0, 'keterangan' => 'Menyetrika', 'status_validasi' => 'perlu_unggah_ulang', 'tgl_unggah' => '2026-12-19']);
        $id('bukti_kompetensi', ['id_portofolio' => $porto[$farhan], 'id_keterampilan' => $jahit, 'id_guru' => $guru1, 'nama_file' => 'farhan-pola.jpg', 'tipe_file' => 'image/jpeg', 'ukuran_file' => 300000, 'keterangan' => 'Membuat pola', 'status_validasi' => 'belum_diajukan', 'tgl_unggah' => '2026-12-22']);
        $id('permintaan_validasi', ['id_bukti' => $b1, 'id_disnaker' => $dinas, 'status' => 'terverifikasi', 'catatan' => 'Sesuai standar', 'tgl_pengajuan' => '2026-12-15', 'tgl_keputusan' => '2026-12-16']);
        $id('permintaan_validasi', ['id_bukti' => $b2, 'status' => 'menunggu_validasi', 'tgl_pengajuan' => '2026-12-20']);
        $id('permintaan_validasi', ['id_bukti' => $b3, 'id_disnaker' => $dinas, 'status' => 'terverifikasi', 'tgl_pengajuan' => '2026-12-18', 'tgl_keputusan' => '2026-12-19']);
        $id('permintaan_validasi', ['id_bukti' => $b4, 'id_disnaker' => $dinas, 'status' => 'perlu_unggah_ulang', 'catatan' => 'File tidak bisa dibuka', 'tgl_pengajuan' => '2026-12-19', 'tgl_keputusan' => '2026-12-20']);

        // ---------- Karier ----------
        $mitra1 = $id('mitra_industri', ['id_disnaker' => $dinas, 'nama_perusahaan' => 'CV Bandung Konveksi', 'bidang' => 'Konveksi', 'alamat' => 'Jl. Soekarno-Hatta No. 10, Bandung', 'email_kontak' => 'hrd@bandungkonveksi.test', 'status_kerja_sama' => 'aktif']);
        $mitra2 = $id('mitra_industri', ['id_disnaker' => $dinas, 'nama_perusahaan' => 'Laundry Bersih Jaya', 'bidang' => 'Jasa laundry', 'alamat' => 'Jl. Cibaduyut No. 5, Bandung', 'email_kontak' => 'admin@bersihjaya.test', 'status_kerja_sama' => 'aktif']);
        $mitra3 = $id('mitra_industri', ['id_disnaker' => $dinas, 'nama_perusahaan' => 'UD Roti Mama', 'bidang' => 'Bakeri', 'alamat' => 'Jl. Dago No. 21, Bandung', 'email_kontak' => 'roti@mama.test', 'status_kerja_sama' => 'nonaktif']);
        $low1 = $id('lowongan', ['id_mitra' => $mitra1, 'id_disnaker' => $dinas, 'posisi' => 'Asisten Penjahit', 'tugas' => 'Menjahit bagian lurus pakaian', 'kualifikasi' => 'Keterampilan menjahit terverifikasi', 'lokasi' => 'Kota Bandung', 'kuota' => 2, 'sisa_kuota' => 2, 'akomodasi' => 'Instruksi tertulis', 'batas_waktu' => '2027-02-28', 'status' => 'diterbitkan']);
        $low2 = $id('lowongan', ['id_mitra' => $mitra2, 'id_disnaker' => $dinas, 'posisi' => 'Operator Laundry', 'lokasi' => 'Kota Bandung', 'kuota' => 1, 'sisa_kuota' => 0, 'akomodasi' => 'Area kerja ramah kursi roda', 'batas_waktu' => '2027-01-31', 'status' => 'ditutup']);
        $id('lowongan', ['id_mitra' => $mitra1, 'id_disnaker' => $dinas, 'posisi' => 'Staf Gudang Kain', 'lokasi' => 'Kota Bandung', 'kuota' => 1, 'sisa_kuota' => 1, 'status' => 'draft']);
        foreach ([[$low1, 'Kesesuaian keterampilan', 0.6], [$low1, 'Jarak lokasi', 0.2], [$low1, 'Kesesuaian akomodasi', 0.2], [$low2, 'Kesesuaian keterampilan', 1.0]] as [$l, $n, $b]) {
            $id('kriteria_matching', ['id_lowongan' => $l, 'nama_kriteria' => $n, 'bobot' => $b]);
        }
        $id('hasil_matching', ['id_lowongan' => $low1, 'id_abk' => $farhan, 'skor' => 86, 'alasan' => 'Keterampilan menjahit terverifikasi, lokasi dekat', 'data_lengkap' => true]);
        $id('hasil_matching', ['id_lowongan' => $low2, 'id_abk' => $rizky, 'skor' => 82, 'alasan' => 'Keterampilan laundry terverifikasi', 'data_lengkap' => true]);
        $sh1 = $id('shortlist', ['id_lowongan' => $low1, 'id_abk' => $farhan, 'id_disnaker' => $dinas, 'status' => 'disalurkan', 'tgl_dibuat' => '2026-12-22']);
        $sh2 = $id('shortlist', ['id_lowongan' => $low2, 'id_abk' => $rizky, 'id_disnaker' => $dinas, 'status' => 'disalurkan', 'tgl_dibuat' => '2026-12-20']);
        $id('minat_pekerjaan', ['id_abk' => $farhan, 'id_lowongan' => $low1, 'pilihan' => 'Asisten Penjahit', 'dicatat_oleh' => $ortu1, 'tanggal' => '2026-12-21']);
        $id('minat_pekerjaan', ['id_abk' => $sari, 'pilihan' => 'Pembuat kue', 'dicatat_oleh' => $guru1, 'tanggal' => '2026-12-21']);

        // ---------- Penyaluran ----------
        $py1 = $id('penyaluran', ['id_shortlist' => $sh1, 'id_mitra' => $mitra1, 'status' => 'menunggu_keputusan', 'tgl_kirim' => '2026-12-23']);
        $py2 = $id('penyaluran', ['id_shortlist' => $sh2, 'id_mitra' => $mitra2, 'status' => 'ditempatkan', 'keputusan' => 'diterima', 'catatan_mitra' => 'Lolos masa percobaan', 'tgl_kirim' => '2026-12-20']);
        $id('penempatan', ['id_penyaluran' => $py2, 'posisi' => 'Operator Laundry', 'tgl_mulai' => '2027-01-05', 'akomodasi' => 'Area kerja ramah kursi roda', 'status' => 'aktif']);
        foreach ([[$py1, 'menunggu_keputusan', null], [$py2, 'menunggu_keputusan', null], [$py2, 'diterima', 'Wawancara lancar'], [$py2, 'ditempatkan', 'Mulai bekerja 5 Januari']] as [$p, $s, $a]) {
            $idNoTs('riwayat_status', ['id_penyaluran' => $p, 'status' => $s, 'alasan' => $a, 'waktu' => $now]);
        }

        // ---------- Pelaporan ----------
        $lap = $idNoTs('laporan', ['id_pengguna' => $guru1, 'id_abk' => $farhan, 'jenis' => 'perkembangan', 'periode' => '2026-S1', 'status' => 'selesai', 'file_path' => 'laporan/farhan-2026-s1.pdf', 'tgl_dibuat' => $now]);
        $id('jadwal_laporan', ['id_laporan' => $lap, 'frekuensi' => 'bulanan', 'email_tujuan' => 'ortu@inkluskill.id']);
        $idNoTs('data_agregat', ['wilayah' => 'Kota Bandung', 'periode' => '2026-12', 'jumlah_abk_produktif' => 3, 'jumlah_lowongan' => 3, 'jumlah_tersalurkan' => 1, 'waktu_sinkron' => $now]);
        $idNoTs('data_agregat', ['wilayah' => 'Kabupaten Bandung', 'periode' => '2026-12', 'jumlah_abk_produktif' => 1, 'jumlah_lowongan' => 0, 'jumlah_tersalurkan' => 0, 'waktu_sinkron' => $now]);

        // ---------- Akun dan jejak ----------
        $n1 = $idNoTs('notifikasi', ['id_pengguna' => $ortu1, 'judul' => 'Permintaan persetujuan data', 'pesan' => 'Sekolah meminta izin memakai data Sari untuk pencocokan kerja.', 'jenis' => 'persetujuan', 'kanal' => 'aplikasi', 'status_baca' => false, 'url_tujuan' => '/orangtua/persetujuan', 'waktu_kirim' => $now]);
        $idNoTs('notifikasi', ['id_pengguna' => $guru2, 'judul' => 'Bukti perlu diunggah ulang', 'pesan' => 'File bukti menyetrika milik Rizky tidak bisa dibuka.', 'jenis' => 'validasi', 'kanal' => 'aplikasi', 'status_baca' => false, 'url_tujuan' => '/guru/portofolio-validasi', 'waktu_kirim' => $now]);
        $n3 = $idNoTs('notifikasi', ['id_pengguna' => $ortu3, 'judul' => 'Aktivasi akun', 'pesan' => 'Silakan aktivasi akun InkluSkill Anda.', 'jenis' => 'akun', 'kanal' => 'email', 'status_baca' => false, 'waktu_kirim' => $now]);
        $id('antrian_notifikasi', ['id_notifikasi' => $n3, 'jumlah_percobaan' => 1, 'status' => 'gagal']);
        $idNoTs('log_aktivitas', ['id_pengguna' => $dinas, 'jenis' => 'seed', 'aktivitas' => 'Database InkluSkill diisi data contoh', 'hasil' => 'berhasil', 'waktu' => $now]);
    }
}
