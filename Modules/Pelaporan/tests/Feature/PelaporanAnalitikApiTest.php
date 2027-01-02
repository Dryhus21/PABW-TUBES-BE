<?php

namespace Modules\Pelaporan\Tests\Feature;

use Database\Seeders\InkluSkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Asesmen;
use Modules\Core\Models\DataAgregat;
use Modules\Core\Models\DetailAsesmen;
use Modules\Core\Models\JadwalLaporan;
use Modules\Core\Models\Laporan;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\Rubrik;
use Modules\Core\Models\User;
use Tests\TestCase;

class PelaporanAnalitikApiTest extends TestCase
{
    use RefreshDatabase;

    private User $guru1;
    private User $guru2;
    private User $ortu1;
    private User $ortu2;
    private User $dinas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InkluSkillSeeder::class);

        $this->guru1 = User::where('email', 'guru@inkluskill.id')->firstOrFail();
        $this->guru2 = User::where('email', 'guru2@inkluskill.id')->firstOrFail();
        $this->ortu1 = User::where('email', 'ortu@inkluskill.id')->firstOrFail();
        $this->ortu2 = User::where('email', 'ortu2@inkluskill.id')->firstOrFail();
        $this->dinas = User::where('email', 'dinas@inkluskill.id')->firstOrFail();
    }

    public function test_progres_abk_dan_perbandingan_asesmen_dengan_isolasi_akses(): void
    {
        $farhan = Abk::where('nisn', '0051234001')->firstOrFail();
        $r1 = Rubrik::firstOrFail();

        // Tambahkan asesmen final lebih lama agar perubahan antar periode terhitung.
        $asesmenLama = Asesmen::create([
            'id_abk'            => $farhan->id_abk,
            'id_guru'           => $this->guru1->id_pengguna,
            'periode'           => '2026-S0',
            'ringkasan_capaian' => 'Awal pembinaan',
            'status'            => 'final',
            'tgl_asesmen'       => '2026-05-10',
        ]);
        DetailAsesmen::create([
            'id_asesmen' => $asesmenLama->id_asesmen,
            'id_rubrik'  => $r1->id_rubrik,
            'nilai'      => 2,
        ]);

        // Guru2 bukan pendamping Farhan -> 404.
        Sanctum::actingAs($this->guru2);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/progres")->assertStatus(404);

        // Orang tua2 bukan wali Farhan -> 404.
        Sanctum::actingAs($this->ortu2);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/progres")->assertStatus(404);

        // Dinas tidak boleh mengakses /progres -> 403.
        Sanctum::actingAs($this->dinas);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/progres")->assertStatus(403);

        // Guru1 & Ortu1 dapat mengakses progres Farhan.
        Sanctum::actingAs($this->guru1);
        $res = $this->getJson("/api/v1/abk/{$farhan->id_abk}/progres")
            ->assertOk()
            ->assertJsonPath('data.abk.nama', 'Farhan Maulana')
            ->assertJsonPath('data.pelatihan.hadir', 1)
            ->assertJsonPath('data.portofolio.total_terverifikasi', 1)
            ->assertJsonPath('data.status_persetujuan.status', 'disetujui')
            ->assertJsonPath('data.penyaluran_terakhir.status', 'menunggu_keputusan');

        $this->assertNotNull($res->json('data.asesmen.perubahan_dari_periode_sebelumnya'));

        Sanctum::actingAs($this->ortu1);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/progres")->assertOk();
    }

    public function test_buat_lihat_detail_template_pdf_dan_jadwal_laporan(): void
    {
        $farhan = Abk::where('nisn', '0051234001')->firstOrFail();
        $sari = Abk::where('nisn', '0061234002')->firstOrFail();

        // Dinas tidak boleh membuat laporan untuk Sari karena persetujuannya masih menunggu_persetujuan -> 404.
        Sanctum::actingAs($this->dinas);
        $this->postJson("/api/v1/abk/{$sari->id_abk}/laporan", [
            'jenis'   => 'perkembangan',
            'periode' => '2027-01',
        ])->assertStatus(404);

        // Dinas boleh membuat laporan untuk Farhan karena persetujuan berstatus disetujui.
        $buat = $this->postJson("/api/v1/abk/{$farhan->id_abk}/laporan", [
            'jenis'   => 'perkembangan',
            'periode' => '2027-01',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'selesai');

        $idLaporan = (int) $buat->json('data.id_laporan');

        $this->getJson("/api/v1/abk/{$farhan->id_abk}/laporan")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $detail = $this->getJson("/api/v1/laporan/{$idLaporan}")
            ->assertOk()
            ->assertJsonPath('data.isi.abk.nama', 'Farhan Maulana');

        // Verifikasi view Blade PDF dapat di-render tanpa error.
        $laporanModel = Laporan::with(['abk.sekolah', 'abk.guru', 'abk.orangTua'])->findOrFail($idLaporan);
        $html = view('pelaporan::pdf.laporan_perkembangan', [
            'laporan' => $laporanModel,
            'isi'     => $detail->json('data.isi'),
            'dicetak' => now(),
        ])->render();
        $this->assertStringContainsString('Farhan Maulana', $html);
        $this->assertStringContainsString('INKLUSKILL', $html);

        // Jadwal laporan: tambah, tolak duplikat (409), dan hapus.
        $jadwal = $this->postJson("/api/v1/laporan/{$idLaporan}/jadwal", [
            'frekuensi'    => 'bulanan',
            'email_tujuan' => 'ortu@inkluskill.id',
        ])->assertStatus(201);

        $this->postJson("/api/v1/laporan/{$idLaporan}/jadwal", [
            'frekuensi'    => 'bulanan',
            'email_tujuan' => 'ORTU@inkluskill.id',
        ])->assertStatus(409);

        $idJadwal = (int) $jadwal->json('data.id_jadwal');
        $this->deleteJson("/api/v1/laporan/{$idLaporan}/jadwal/{$idJadwal}")
            ->assertOk();

        // Paginasi negatif / non-numerik tidak boleh menyusut jadi 1.
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/laporan?per_page=-5")
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/laporan?per_page=abc")
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);

        // Persetujuan yang periode_mulai masih di masa depan tidak memberi akses dinas.
        $rizky = Abk::where('nisn', '0051234003')->firstOrFail();
        Persetujuan::where('id_abk', $rizky->id_abk)->update([
            'periode_mulai' => now()->addMonth()->toDateString(),
        ]);
        $this->postJson("/api/v1/abk/{$rizky->id_abk}/laporan", [
            'jenis'   => 'perkembangan',
            'periode' => '2027-01',
        ])->assertStatus(404);
    }

    public function test_analitik_ringkasan_sebaran_sinkron_ekspor_csv_dan_command_terjadwal(): void
    {
        // Guru tidak boleh mengakses endpoint analitik -> 403.
        Sanctum::actingAs($this->guru1);
        $this->getJson('/api/v1/analitik/ringkasan')->assertStatus(403);

        Sanctum::actingAs($this->dinas);

        $ringkasan = $this->getJson('/api/v1/analitik/ringkasan?wilayah=Kota%20Bandung')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'jumlah_abk_produktif',
                    'jumlah_abk_terverifikasi',
                    'jumlah_lowongan_diterbitkan',
                    'jumlah_penyaluran_ditempatkan',
                ],
            ]);

        $this->assertStringNotContainsString('Farhan', $ringkasan->getContent());

        $sebaran = $this->getJson('/api/v1/analitik/sebaran')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['per_wilayah', 'per_sekolah', 'per_keterampilan'],
            ]);

        $this->assertStringNotContainsString('Farhan', $sebaran->getContent());
        $this->assertStringNotContainsString('Sari Dewi', $sebaran->getContent());

        // Jalankan command sinkron agregat.
        $this->artisan('analitik:sinkron', ['--periode' => '2027-01'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('data_agregat', [
            'wilayah' => 'Kota Bandung',
            'periode' => '2027-01',
        ]);

        // Periode invalid ditolak 422, periode Februari valid berjalan normal.
        $this->getJson('/api/v1/analitik/ringkasan?periode=2027-99')->assertStatus(422);
        $this->getJson('/api/v1/analitik/ringkasan?periode=2027-02')->assertOk();

        // Ekspor CSV dan sanitasi CSV injection.
        DataAgregat::create([
            'wilayah'              => '=CMD|calc',
            'periode'              => '2027-02',
            'jumlah_abk_produktif' => 1,
            'jumlah_lowongan'      => 0,
            'jumlah_tersalurkan'   => 0,
            'waktu_sinkron'        => now(),
        ]);

        $ekspor = $this->get('/api/v1/analitik/ekspor');
        $ekspor->assertOk();
        $csvKonten = $ekspor->streamedContent();
        $this->assertStringContainsString('Kota Bandung', $csvKonten);
        $this->assertStringContainsString('Jumlah ABK Produktif', $csvKonten);
        $this->assertStringContainsString("'=CMD|calc", $csvKonten);

        // Jalankan command kirim laporan terjadwal.
        Mail::fake();
        $jumlahJadwal = JadwalLaporan::count();
        $this->assertGreaterThanOrEqual(1, $jumlahJadwal);

        $jumlahLaporanAwal = DB::table('laporan')->count();
        $this->artisan('laporan:kirim-terjadwal', ['--paksa' => true])
            ->assertExitCode(0);

        $this->assertGreaterThan($jumlahLaporanAwal, DB::table('laporan')->count());
    }
}
