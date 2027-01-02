<?php

namespace Modules\Persetujuan\Tests\Feature;

use Database\Seeders\InkluSkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\User;
use Modules\Persetujuan\Services\PersetujuanService;
use Tests\TestCase;

class PersetujuanApiTest extends TestCase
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

    public function test_guru_mengajukan_persetujuan_dan_deteksi_status_verifikasi_orang_tua(): void
    {
        $farhan = Abk::where('nisn', '0051234001')->firstOrFail();
        $ayu = Abk::where('nisn', '0061234004')->firstOrFail();

        // Guru2 tidak mendampingi Farhan -> 404.
        Sanctum::actingAs($this->guru2);
        $this->postJson("/api/v1/abk/{$farhan->id_abk}/persetujuan", [
            'tujuan_pemrosesan' => 'Penyaluran kerja',
            'jenis_data'        => 'profil,asesmen',
            'periode_mulai'     => '2027-01-01',
            'periode_selesai'   => '2027-06-30',
        ])->assertStatus(404);

        // Guru1 mendampingi Farhan (ortu1 aktif & terverifikasi) -> menunggu_persetujuan.
        Sanctum::actingAs($this->guru1);
        $this->postJson("/api/v1/abk/{$farhan->id_abk}/persetujuan", [
            'tujuan_pemrosesan' => 'Pelaporan perkembangan',
            'jenis_data'        => 'profil,asesmen,portofolio',
            'periode_mulai'     => '2027-01-01',
            'periode_selesai'   => '2027-06-30',
        ])->assertStatus(201)->assertJsonPath('data.status', 'menunggu_persetujuan');

        // Guru2 mendampingi Ayu (ortu3 belum terverifikasi) -> perlu_verifikasi_akun.
        Sanctum::actingAs($this->guru2);
        $this->postJson("/api/v1/abk/{$ayu->id_abk}/persetujuan", [
            'tujuan_pemrosesan' => 'Pencocokan kerja',
            'jenis_data'        => ['profil'],
            'periode_mulai'     => '2027-01-01',
            'periode_selesai'   => '2027-06-30',
        ])->assertStatus(201)->assertJsonPath('data.status', 'perlu_verifikasi_akun');
    }

    public function test_orang_tua_melihat_menyetujui_sebagian_dan_mencabut_persetujuan(): void
    {
        $sari = Abk::where('nisn', '0061234002')->firstOrFail();
        $menunggu = Persetujuan::where('id_abk', $sari->id_abk)
            ->where('status', 'menunggu_persetujuan')
            ->firstOrFail();

        // Orang tua lain tidak boleh mengakses -> 404.
        Sanctum::actingAs($this->ortu2);
        $this->getJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}")->assertStatus(404);
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/setujui", [
            'jenis_data' => 'profil',
        ])->assertStatus(404);

        // Orang tua Sari melihat daftar dan detail.
        Sanctum::actingAs($this->ortu1);
        $this->getJson('/api/v1/persetujuan?filter[status]=menunggu_persetujuan')
            ->assertOk()
            ->assertJsonCount(1, 'data.data');

        $this->getJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}")
            ->assertOk()
            ->assertJsonPath('data.id_persetujuan', $menunggu->id_persetujuan);

        // Cabut sebelum disetujui -> 409.
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/cabut")
            ->assertStatus(409);

        // Setujui sebagian (profil & portofolio saja, tanpa asesmen).
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/setujui", [
            'jenis_data' => 'profil,portofolio',
        ])->assertOk()
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.keputusan', 'setuju');

        $this->assertDatabaseHas('hak_akses', [
            'id_persetujuan' => $menunggu->id_persetujuan,
            'role_pihak'     => 'dinas',
            'jenis_data'     => 'profil',
            'izin'           => 1,
        ]);
        $this->assertDatabaseHas('hak_akses', [
            'id_persetujuan' => $menunggu->id_persetujuan,
            'role_pihak'     => 'dinas',
            'jenis_data'     => 'asesmen',
            'izin'           => 0,
        ]);

        // Setujui ulang saat sudah disetujui -> 409.
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/setujui", [
            'jenis_data' => 'profil',
        ])->assertStatus(409);

        // Cek service publik sudahDisetujui.
        $service = app(PersetujuanService::class);
        $this->assertTrue($service->sudahDisetujui($sari->id_abk));
        $this->assertTrue($service->sudahDisetujui($sari->id_abk, 'profil'));
        $this->assertFalse($service->sudahDisetujui($sari->id_abk, 'asesmen'));

        // Cabut persetujuan.
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/cabut")
            ->assertOk()
            ->assertJsonPath('data.status', 'kedaluwarsa')
            ->assertJsonPath('data.keputusan', 'cabut');

        $this->assertFalse($service->sudahDisetujui($sari->id_abk));
        $this->assertSame(0, DB::table('hak_akses')->where('id_persetujuan', $menunggu->id_persetujuan)->where('izin', true)->count());
    }

    public function test_orang_tua_menolak_dan_status_persetujuan_untuk_guru_dinas(): void
    {
        $sari = Abk::where('nisn', '0061234002')->firstOrFail();
        $menunggu = Persetujuan::where('id_abk', $sari->id_abk)
            ->where('status', 'menunggu_persetujuan')
            ->firstOrFail();

        Sanctum::actingAs($this->ortu1);
        $this->postJson("/api/v1/persetujuan/{$menunggu->id_persetujuan}/tolak")
            ->assertOk()
            ->assertJsonPath('data.status', 'kedaluwarsa')
            ->assertJsonPath('data.keputusan', 'tolak');

        // Guru pendamping & dinas dapat melihat status terakhir ABK.
        Sanctum::actingAs($this->guru1);
        $this->getJson("/api/v1/abk/{$sari->id_abk}/status-persetujuan")
            ->assertOk()
            ->assertJsonPath('data.status_persetujuan', 'kedaluwarsa');

        // Guru bukan pendamping -> 404.
        Sanctum::actingAs($this->guru2);
        $this->getJson("/api/v1/abk/{$sari->id_abk}/status-persetujuan")
            ->assertStatus(404);

        Sanctum::actingAs($this->dinas);
        $farhan = Abk::where('nisn', '0051234001')->firstOrFail();
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/status-persetujuan")
            ->assertOk()
            ->assertJsonPath('data.status_persetujuan', 'disetujui');

        // Paginasi negatif/non-numerik mengembalikan default 15.
        Sanctum::actingAs($this->ortu1);
        $this->getJson('/api/v1/persetujuan?per_page=-5')
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);
        $this->getJson('/api/v1/persetujuan?per_page=abc')
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);
    }

    public function test_command_kedaluwarsa_menonaktifkan_persetujuan_lewat_periode(): void
    {
        $farhan = Abk::where('nisn', '0051234001')->firstOrFail();
        $aktif = Persetujuan::where('id_abk', $farhan->id_abk)
            ->where('status', 'disetujui')
            ->firstOrFail();

        // Periode mulai di masa depan belum mengizinkan akses.
        $aktif->update(['periode_mulai' => now()->addDays(5)->toDateString()]);
        $service = app(PersetujuanService::class);
        $this->assertFalse($service->sudahDisetujui($farhan->id_abk));

        // Periode selesai yang sudah lewat tidak mengembalikan jenis_data_diizinkan meski cron belum jalan.
        $aktif->update([
            'periode_mulai'   => now()->subMonth()->toDateString(),
            'periode_selesai' => now()->subDay()->toDateString(),
        ]);

        Sanctum::actingAs($this->dinas);
        $this->getJson("/api/v1/abk/{$farhan->id_abk}/status-persetujuan")
            ->assertOk()
            ->assertJsonCount(0, 'data.jenis_data_diizinkan');

        $this->artisan('persetujuan:kedaluwarsa')
            ->assertExitCode(0);

        $this->assertDatabaseHas('persetujuan', [
            'id_persetujuan' => $aktif->id_persetujuan,
            'status'         => 'kedaluwarsa',
        ]);
        $this->assertSame(0, DB::table('hak_akses')->where('id_persetujuan', $aktif->id_persetujuan)->where('izin', true)->count());
    }
}
