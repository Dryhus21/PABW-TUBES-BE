<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InkluSkillSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('sekolah')->insert([
            ['id_sekolah' => 1, 'nama_sekolah' => 'SLB Negeri 1 Bandung', 'alamat' => 'Jl. Pajajaran No. 52', 'kota_kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat', 'status_verifikasi' => 'terverifikasi', 'created_at' => $now],
            ['id_sekolah' => 2, 'nama_sekolah' => 'SLB Widya Bhakti', 'alamat' => 'Jl. Gatot Subroto No. 10', 'kota_kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat', 'status_verifikasi' => 'terverifikasi', 'created_at' => $now],
            ['id_sekolah' => 3, 'nama_sekolah' => 'SLB Negeri Cileunyi', 'alamat' => 'Jl. Cileunyi Raya No. 5', 'kota_kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat', 'status_verifikasi' => 'terverifikasi', 'created_at' => $now],
        ]);

        $password = Hash::make('password');

        foreach ([
            ['id_user' => 1, 'nama_lengkap' => 'Dita Rahayu', 'email' => 'guru@inkluskill.id', 'password_hash' => $password, 'role' => 'guru', 'status' => 'aktif', 'id_sekolah' => 1, 'kelas_ajar' => 'Kelas X', 'created_at' => $now, 'updated_at' => $now],
            ['id_user' => 2, 'nama_lengkap' => 'Budi Santoso', 'email' => 'guru2@inkluskill.id', 'password_hash' => $password, 'role' => 'guru', 'status' => 'aktif', 'id_sekolah' => 1, 'kelas_ajar' => 'Kelas XI', 'created_at' => $now, 'updated_at' => $now],
            ['id_user' => 3, 'nama_lengkap' => 'Siti Aminah', 'email' => 'ortu@inkluskill.id', 'password_hash' => $password, 'role' => 'orang_tua', 'status' => 'aktif', 'hubungan_abk' => 'orang_tua', 'created_at' => $now, 'updated_at' => $now],
            ['id_user' => 4, 'nama_lengkap' => 'Ahmad Fauzi', 'email' => 'dinas@inkluskill.id', 'password_hash' => $password, 'role' => 'dinas', 'status' => 'aktif', 'unit_kerja' => 'Dinas Sosial Kota Bandung', 'created_at' => $now, 'updated_at' => $now],
        ] as $row) {
            DB::table('users')->insert($row);
        }

        DB::table('siswa_abk')->insert([
            ['id_siswa' => 1, 'nama_lengkap' => 'Farhan Maulana', 'tanggal_lahir' => '2005-03-15', 'jenis_kelamin' => 'L', 'id_sekolah' => 1, 'kelas' => 'Kelas X', 'kategori_disabilitas' => 'Tunarungu', 'tahun_masuk' => 2021, 'status' => 'aktif', 'status_verifikasi_kompetensi' => 'tervalidasi', 'created_at' => $now],
            ['id_siswa' => 2, 'nama_lengkap' => 'Sari Dewi', 'tanggal_lahir' => '2006-07-22', 'jenis_kelamin' => 'P', 'id_sekolah' => 1, 'kelas' => 'Kelas X', 'kategori_disabilitas' => 'Tunagrahita Ringan', 'tahun_masuk' => 2022, 'status' => 'aktif', 'status_verifikasi_kompetensi' => 'menunggu', 'created_at' => $now],
            ['id_siswa' => 3, 'nama_lengkap' => 'Rizky Pratama', 'tanggal_lahir' => '2004-11-10', 'jenis_kelamin' => 'L', 'id_sekolah' => 1, 'kelas' => 'Kelas XI', 'kategori_disabilitas' => 'Tunarungu', 'tahun_masuk' => 2020, 'status' => 'aktif', 'status_verifikasi_kompetensi' => 'tervalidasi', 'created_at' => $now],
            ['id_siswa' => 4, 'nama_lengkap' => 'Ayu Lestari', 'tanggal_lahir' => '2005-05-30', 'jenis_kelamin' => 'P', 'id_sekolah' => 2, 'kelas' => 'Kelas XI', 'kategori_disabilitas' => 'Tunagrahita Sedang', 'tahun_masuk' => 2021, 'status' => 'aktif', 'status_verifikasi_kompetensi' => 'menunggu', 'created_at' => $now],
        ]);

        DB::table('guru_siswa')->insert([
            ['id_guru' => 1, 'id_siswa' => 1, 'tahun_ajaran' => '2024/2025', 'is_aktif' => true],
            ['id_guru' => 1, 'id_siswa' => 2, 'tahun_ajaran' => '2024/2025', 'is_aktif' => true],
            ['id_guru' => 2, 'id_siswa' => 3, 'tahun_ajaran' => '2024/2025', 'is_aktif' => true],
        ]);

        DB::table('siswa_orang_tua')->insert([
            ['id_siswa' => 1, 'id_user' => 3, 'is_primary' => true],
            ['id_siswa' => 2, 'id_user' => 3, 'is_primary' => false],
        ]);

        DB::table('keterampilan')->insert([
            ['id_keterampilan' => 1, 'nama_keterampilan' => 'Menjahit', 'kategori' => 'Kerajinan', 'deskripsi' => 'Menjahit pakaian dan aksesori', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 2, 'nama_keterampilan' => 'Tata Boga', 'kategori' => 'Kuliner', 'deskripsi' => 'Memasak dan mengolah makanan', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 3, 'nama_keterampilan' => 'Sablon', 'kategori' => 'Kerajinan', 'deskripsi' => 'Mencetak desain pada kain', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 4, 'nama_keterampilan' => 'Pertukangan', 'kategori' => 'Konstruksi', 'deskripsi' => 'Membuat furniture kayu', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 5, 'nama_keterampilan' => 'Laundry', 'kategori' => 'Jasa', 'deskripsi' => 'Mencuci dan menyetrika pakaian', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 6, 'nama_keterampilan' => 'Berkebun', 'kategori' => 'Pertanian', 'deskripsi' => 'Menanam dan merawat tanaman', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 7, 'nama_keterampilan' => 'Pembuatan Kue', 'kategori' => 'Kuliner', 'deskripsi' => 'Membuat kue dan roti', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 8, 'nama_keterampilan' => 'Kerajinan Tangan', 'kategori' => 'Kerajinan', 'deskripsi' => 'Berbagai produk kerajinan', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 9, 'nama_keterampilan' => 'Komputer Dasar', 'kategori' => 'Teknologi', 'deskripsi' => 'Mengoperasikan komputer dasar', 'status' => 'aktif', 'created_at' => $now],
            ['id_keterampilan' => 10, 'nama_keterampilan' => 'Batik', 'kategori' => 'Kerajinan', 'deskripsi' => 'Membuat kain batik tulis dan cap', 'status' => 'aktif', 'created_at' => $now],
        ]);

        DB::table('kategori_disabilitas')->insert([
            ['nama' => 'Tunarungu', 'deskripsi' => 'Hambatan pendengaran', 'status' => 'aktif'],
            ['nama' => 'Tunagrahita', 'deskripsi' => 'Hambatan intelektual', 'status' => 'aktif'],
            ['nama' => 'Tunadaksa', 'deskripsi' => 'Hambatan fisik/motorik', 'status' => 'aktif'],
            ['nama' => 'Tunanetra', 'deskripsi' => 'Hambatan penglihatan', 'status' => 'aktif'],
            ['nama' => 'Autisme', 'deskripsi' => 'Gangguan spektrum autisme', 'status' => 'aktif'],
            ['nama' => 'Down Syndrome', 'deskripsi' => 'Sindrom down', 'status' => 'aktif'],
            ['nama' => 'Lainnya', 'deskripsi' => 'Kategori lainnya', 'status' => 'aktif'],
        ]);

        DB::table('log_aktivitas')->insert([
            ['id_log' => 1, 'id_siswa' => 1, 'id_guru' => 1, 'id_keterampilan' => 1, 'id_modul' => 1, 'level_tercapai' => 'dasar', 'kesiapan_kerja' => 'cukup_siap', 'catatan_guru' => 'Farhan mulai mengenal mesin jahit', 'tanggal_sesi' => now()->subDays(12)->toDateString(), 'status_validasi' => 'tervalidasi', 'created_at' => $now],
            ['id_log' => 2, 'id_siswa' => 1, 'id_guru' => 1, 'id_keterampilan' => 1, 'id_modul' => 2, 'level_tercapai' => 'mahir', 'kesiapan_kerja' => 'siap', 'catatan_guru' => 'Farhan sudah bisa menjahit lurus', 'tanggal_sesi' => now()->subDays(9)->toDateString(), 'status_validasi' => 'tervalidasi', 'created_at' => $now],
            ['id_log' => 3, 'id_siswa' => 1, 'id_guru' => 1, 'id_keterampilan' => 2, 'id_modul' => 3, 'level_tercapai' => 'dasar', 'kesiapan_kerja' => 'cukup_siap', 'catatan_guru' => 'Farhan mencoba membuat nasi goreng', 'tanggal_sesi' => now()->subDays(4)->toDateString(), 'status_validasi' => 'tervalidasi', 'created_at' => $now],
            ['id_log' => 4, 'id_siswa' => 2, 'id_guru' => 1, 'id_keterampilan' => 7, 'id_modul' => 4, 'level_tercapai' => 'dasar', 'kesiapan_kerja' => 'belum_siap', 'catatan_guru' => 'Sari antusias membuat cupcake', 'tanggal_sesi' => now()->subDays(6)->toDateString(), 'status_validasi' => 'tervalidasi', 'created_at' => $now],
            ['id_log' => 5, 'id_siswa' => 3, 'id_guru' => 2, 'id_keterampilan' => 3, 'id_modul' => 5, 'level_tercapai' => 'dasar', 'kesiapan_kerja' => 'cukup_siap', 'catatan_guru' => 'Rizky mencoba teknik sablon dasar', 'tanggal_sesi' => now()->subDays(3)->toDateString(), 'status_validasi' => 'tervalidasi', 'created_at' => $now],
        ]);

        DB::table('validasi_kompetensi')->insert([
            ['id_validasi' => 1, 'id_log' => 1, 'id_validator' => 1, 'keputusan' => 'disetujui', 'catatan_validasi' => 'Kompetensi dasar menjahit terpenuhi', 'nilai_rubrik' => json_encode(['ketelitian' => 3, 'kerapian' => 3, 'kecepatan' => 2]), 'tanggal_validasi' => now()->subDays(11)],
            ['id_validasi' => 2, 'id_log' => 2, 'id_validator' => 1, 'keputusan' => 'disetujui', 'catatan_validasi' => 'Level mahir terkonfirmasi', 'nilai_rubrik' => json_encode(['ketelitian' => 4, 'kerapian' => 4, 'kecepatan' => 3]), 'tanggal_validasi' => now()->subDays(8)],
            ['id_validasi' => 3, 'id_log' => 4, 'id_validator' => 1, 'keputusan' => 'disetujui', 'catatan_validasi' => 'Sari menunjukkan kemampuan baik', 'nilai_rubrik' => json_encode(['ketelitian' => 3, 'kerapian' => 4, 'kecepatan' => 3]), 'tanggal_validasi' => now()->subDays(5)],
            ['id_validasi' => 4, 'id_log' => 5, 'id_validator' => 2, 'keputusan' => 'disetujui', 'catatan_validasi' => 'Teknik dasar sablon dikuasai', 'nilai_rubrik' => json_encode(['ketelitian' => 3, 'kerapian' => 3, 'kecepatan' => 2]), 'tanggal_validasi' => now()->subDays(2)],
            ['id_validasi' => 5, 'id_log' => 3, 'id_validator' => 1, 'keputusan' => 'disetujui', 'catatan_validasi' => 'Tervalidasi otomatis saat input log aktivitas', 'nilai_rubrik' => null, 'tanggal_validasi' => now()->subDays(4)],
        ]);

        DB::table('modul_ajar')->insert([
            ['id_modul' => 1, 'id_keterampilan' => 1, 'judul_modul' => 'Pengenalan Mesin Jahit', 'tingkat_kesulitan' => 'dasar', 'deskripsi' => 'Belajar bagian mesin jahit', 'relevansi_industri' => 'Konveksi, Fashion', 'status' => 'aktif', 'created_at' => $now],
            ['id_modul' => 2, 'id_keterampilan' => 1, 'judul_modul' => 'Pola Dasar Pakaian', 'tingkat_kesulitan' => 'menengah', 'deskripsi' => 'Membuat pola baju sederhana', 'relevansi_industri' => 'Konveksi, Boutique', 'status' => 'aktif', 'created_at' => $now],
            ['id_modul' => 3, 'id_keterampilan' => 2, 'judul_modul' => 'Teknik Memasak Dasar', 'tingkat_kesulitan' => 'dasar', 'deskripsi' => 'Alat masak dan teknik dasar', 'relevansi_industri' => 'Katering, Restoran', 'status' => 'aktif', 'created_at' => $now],
            ['id_modul' => 4, 'id_keterampilan' => 7, 'judul_modul' => 'Membuat Kue Kering', 'tingkat_kesulitan' => 'dasar', 'deskripsi' => 'Aneka kue kering cemilan', 'relevansi_industri' => 'Bakeri, Toko Kue', 'status' => 'aktif', 'created_at' => $now],
            ['id_modul' => 5, 'id_keterampilan' => 3, 'judul_modul' => 'Sablon Manual Dasar', 'tingkat_kesulitan' => 'dasar', 'deskripsi' => 'Sablon screen dan cat tekstil', 'relevansi_industri' => 'Percetakan, Konveksi', 'status' => 'aktif', 'created_at' => $now],
        ]);

        DB::table('langkah_modul')->insert([
            ['id_langkah' => 1, 'id_modul' => 1, 'urutan' => 1, 'judul_langkah' => 'Mengenal Bagian Mesin', 'deskripsi' => 'Nama dan fungsi setiap bagian mesin jahit', 'tip_guru' => 'Gunakan gambar besar'],
            ['id_langkah' => 2, 'id_modul' => 1, 'urutan' => 2, 'judul_langkah' => 'Memasang Benang', 'deskripsi' => 'Cara pasang benang atas dan bawah', 'tip_guru' => 'Lakukan bersama siswa'],
            ['id_langkah' => 3, 'id_modul' => 1, 'urutan' => 3, 'judul_langkah' => 'Jahit Lurus Pertama', 'deskripsi' => 'Praktik menjahit garis lurus di kain bekas', 'tip_guru' => 'Beri apresiasi saat berhasil'],
            ['id_langkah' => 4, 'id_modul' => 3, 'urutan' => 1, 'judul_langkah' => 'Mengenal Peralatan Dapur', 'deskripsi' => 'Nama dan fungsi alat masak dasar', 'tip_guru' => 'Tunjukkan alat nyata'],
            ['id_langkah' => 5, 'id_modul' => 3, 'urutan' => 2, 'judul_langkah' => 'Teknik Memotong Bahan', 'deskripsi' => 'Memotong sayuran dengan aman', 'tip_guru' => 'Awasi ketat, pakai pisau plastik untuk pemula'],
        ]);

        DB::table('mitra_industri')->insert([
            ['id_mitra' => 1, 'nama_perusahaan' => 'CV Bandung Konveksi', 'bidang_usaha' => 'Konveksi Pakaian', 'kota_kabupaten' => 'Bandung', 'kontak_pic' => 'Pak Hendra', 'nomor_telepon' => '08123456001', 'status' => 'aktif', 'id_pengelola' => 4, 'created_at' => $now],
            ['id_mitra' => 2, 'nama_perusahaan' => 'UD Roti Mama', 'bidang_usaha' => 'Bakeri dan Kuliner', 'kota_kabupaten' => 'Bandung', 'kontak_pic' => 'Bu Ratna', 'nomor_telepon' => '08123456002', 'status' => 'aktif', 'id_pengelola' => 4, 'created_at' => $now],
            ['id_mitra' => 3, 'nama_perusahaan' => 'Laundry Bersih Jaya', 'bidang_usaha' => 'Laundry', 'kota_kabupaten' => 'Bandung', 'kontak_pic' => 'Pak Dani', 'nomor_telepon' => '08123456003', 'status' => 'aktif', 'id_pengelola' => 4, 'created_at' => $now],
        ]);

        DB::table('lowongan_mitra')->insert([
            ['id_lowongan' => 1, 'id_mitra' => 1, 'id_keterampilan' => 1, 'judul_posisi' => 'Asisten Penjahit', 'jumlah_posisi' => 2, 'deskripsi' => 'Membantu proses penjahitan di konveksi', 'deadline' => now()->addMonth()->toDateString(), 'status' => 'buka', 'created_at' => $now],
            ['id_lowongan' => 2, 'id_mitra' => 2, 'id_keterampilan' => 7, 'judul_posisi' => 'Asisten Pembuat Kue', 'jumlah_posisi' => 1, 'deskripsi' => 'Membantu produksi kue harian', 'deadline' => now()->addMonths(2)->toDateString(), 'status' => 'buka', 'created_at' => $now],
            ['id_lowongan' => 3, 'id_mitra' => 3, 'id_keterampilan' => 5, 'judul_posisi' => 'Operator Laundry', 'jumlah_posisi' => 2, 'deskripsi' => 'Mencuci dan menyetrika pakaian pelanggan', 'deadline' => now()->addWeeks(3)->toDateString(), 'status' => 'buka', 'created_at' => $now],
        ]);

        foreach ([
            ['id_pengajuan' => 1, 'id_siswa' => 1, 'id_guru' => 1, 'keterangan' => 'Farhan sudah menguasai menjahit level mahir, siap disalurkan', 'status' => 'diterima', 'tanggal_pengajuan' => now()->subDays(7), 'tanggal_review' => now()->subDays(6)],
            ['id_pengajuan' => 2, 'id_siswa' => 2, 'id_guru' => 1, 'keterangan' => 'Sari menguasai pembuatan kue dasar, rekomendasi ke bakeri', 'status' => 'diajukan', 'tanggal_pengajuan' => now()->subDays(2)],
        ] as $row) {
            DB::table('pengajuan_ke_dinas')->insert($row);
        }

        DB::table('pipeline_penyaluran')->insert([
            ['id_pipeline' => 1, 'id_pengajuan' => 1, 'id_siswa' => 1, 'id_lowongan' => 1, 'persentase_match' => 100, 'status_tahap' => 'wawancara', 'id_update_oleh' => 4, 'updated_at' => $now],
        ]);

        DB::table('program_pelatihan')->insert([
            ['id_program' => 1, 'nama_program' => 'Pelatihan Menjahit Dasar', 'id_keterampilan' => 1, 'deskripsi' => 'Program menjahit untuk ABK tunarungu', 'target_peserta' => 10, 'tanggal_mulai' => now()->subMonth()->toDateString(), 'tanggal_selesai' => now()->addMonths(2)->toDateString(), 'status' => 'aktif', 'id_pengelola' => 4, 'created_at' => $now],
            ['id_program' => 2, 'nama_program' => 'Kelas Tata Boga', 'id_keterampilan' => 2, 'deskripsi' => 'Memasak untuk ABK tunagrahita ringan', 'target_peserta' => 8, 'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addMonths(3)->toDateString(), 'status' => 'aktif', 'id_pengelola' => 4, 'created_at' => $now],
        ]);

        DB::table('notifikasi')->insert([
            ['id_user' => 1, 'tipe' => 'pengajuan', 'judul' => 'Pengajuan Diterima', 'pesan' => 'Pengajuan Farhan Maulana telah diterima dinas', 'is_read' => false, 'url_target' => '/guru/pengajuan', 'created_at' => now()->subDay()],
            ['id_user' => 4, 'tipe' => 'pengajuan_baru', 'judul' => 'Pengajuan Baru Masuk', 'pesan' => 'Guru Dita mengajukan Sari Dewi untuk penyaluran', 'is_read' => false, 'url_target' => '/dinas/siswa', 'created_at' => now()->subHours(5)],
            ['id_user' => 3, 'tipe' => 'progress', 'judul' => 'Update Progress Farhan', 'pesan' => 'Farhan berhasil meningkat ke level mahir menjahit', 'is_read' => false, 'url_target' => '/orangtua/feed', 'created_at' => now()->subHours(2)],
        ]);

        foreach ([
            ['id_persetujuan' => 1, 'id_siswa' => 1, 'id_mitra' => 1, 'id_lowongan' => 1, 'id_pengajuan' => 1, 'id_pengaju' => 4, 'status' => 'disetujui', 'catatan' => 'Disetujui orang tua', 'tanggal_pengajuan' => now()->subDays(8), 'tanggal_keputusan' => now()->subDays(7), 'created_at' => now()->subDays(8), 'updated_at' => now()->subDays(7)],
            ['id_persetujuan' => 2, 'id_siswa' => 2, 'id_mitra' => 2, 'id_lowongan' => 2, 'id_pengajuan' => 2, 'id_pengaju' => 4, 'status' => 'menunggu', 'catatan' => 'Menunggu persetujuan orang tua', 'tanggal_pengajuan' => now()->subDay(), 'tanggal_keputusan' => null, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()],
        ] as $row) {
            DB::table('persetujuan_data')->insert($row);
        }

        DB::table('modul_ortu')->insert([
            ['id_modul_ortu' => 1, 'id_siswa' => 1, 'id_guru' => 1, 'id_modul' => 1, 'judul' => 'Latihan Menjahit di Rumah', 'deskripsi' => 'Pendampingan latihan menjahit dasar bersama orang tua', 'tugas' => 'Dampingi Farhan mempraktikkan menjahit lurus selama 20 menit dan dokumentasikan hasilnya.', 'deadline' => now()->addWeek()->toDateString(), 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['id_modul_ortu' => 2, 'id_siswa' => 2, 'id_guru' => 1, 'id_modul' => 3, 'judul' => 'Latihan Memasak Sederhana', 'deskripsi' => 'Latihan mengenal alat dapur dan memotong bahan dengan aman', 'tugas' => 'Ajak Sari mengenal peralatan dapur dan mempraktikkan memotong sayuran dengan pengawasan.', 'deadline' => now()->addDays(10)->toDateString(), 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('log_sistem')->insert([
            ['id_user' => 4, 'tipe_aksi' => 'seed', 'level' => 'info', 'deskripsi' => 'Database InkluSkill di-seed', 'created_at' => $now],
        ]);
    }
}
