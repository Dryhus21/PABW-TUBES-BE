<?php

namespace Modules\Administrasi\Tests\Feature;

use Database\Seeders\InkluSkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Modules\Core\Models\Keterampilan;
use Modules\Core\Models\MasterData;
use Modules\Core\Models\Rubrik;
use Modules\Core\Models\Sekolah;
use Modules\Core\Models\User;
use Tests\TestCase;

class AdministrasiApiTest extends TestCase
{
    use RefreshDatabase;

    private User $dinas;
    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InkluSkillSeeder::class);

        $this->dinas = User::where('email', 'dinas@inkluskill.id')->firstOrFail();
        $this->guru = User::where('email', 'guru@inkluskill.id')->firstOrFail();
    }

    public function test_non_dinas_ditolak_mengakses_endpoint_administrasi(): void
    {
        Sanctum::actingAs($this->guru);

        $this->getJson('/api/v1/admin/pengguna')
            ->assertStatus(403)
            ->assertJsonPath('status', 'error');
    }

    public function test_dinas_dapat_melihat_membuat_mengubah_status_dan_reset_password_pengguna(): void
    {
        Sanctum::actingAs($this->dinas);

        $this->getJson('/api/v1/admin/pengguna?filter[role]=guru&q=Dita')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data.data');

        $sekolah = Sekolah::firstOrFail();

        $buat = $this->postJson('/api/v1/admin/pengguna', [
            'nama'       => 'Surya Pratama',
            'username'   => 'surya_guru',
            'email'      => 'surya@inkluskill.id',
            'role'       => 'guru',
            'no_kontak'  => '081299998888',
            'nip'        => '199101012020011001',
            'id_sekolah' => $sekolah->id_sekolah,
        ]);

        $buat->assertStatus(201)
            ->assertJsonPath('data.status_akun', 'terdaftar')
            ->assertJsonPath('data.role', 'guru');

        $idBaru = (int) $buat->json('data.id_pengguna');

        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna' => $idBaru,
            'jenis'       => 'akun',
        ]);

        // Transisi tidak valid: terdaftar -> nonaktif harus mengembalikan 409.
        $this->patchJson("/api/v1/admin/pengguna/{$idBaru}/status", [
            'status_akun' => 'nonaktif',
        ])->assertStatus(409);

        // Transisi valid: terdaftar -> aktif -> nonaktif -> aktif.
        $this->patchJson("/api/v1/admin/pengguna/{$idBaru}/status", [
            'status_akun' => 'aktif',
            'alasan'      => 'Dokumen lengkap',
        ])->assertOk()->assertJsonPath('data.status_akun', 'aktif');

        $this->patchJson("/api/v1/admin/pengguna/{$idBaru}/status", [
            'status_akun' => 'nonaktif',
            'alasan'      => 'Mutasi sementara',
        ])->assertOk()->assertJsonPath('data.status_akun', 'nonaktif');

        $this->patchJson("/api/v1/admin/pengguna/{$idBaru}/status", [
            'status_akun' => 'aktif',
        ])->assertOk()->assertJsonPath('data.status_akun', 'aktif');

        // Disnaker tidak boleh menonaktifkan akun sendiri (422).
        $this->patchJson("/api/v1/admin/pengguna/{$this->dinas->id_pengguna}/status", [
            'status_akun' => 'nonaktif',
        ])->assertStatus(422);

        $this->putJson("/api/v1/admin/pengguna/{$idBaru}", [
            'nama'      => 'Surya Pratama M.Pd',
            'no_kontak' => '081200001111',
        ])->assertOk()->assertJsonPath('data.nama', 'Surya Pratama M.Pd');

        $this->postJson("/api/v1/admin/pengguna/{$idBaru}/reset-password")
            ->assertOk()
            ->assertJsonPath('data.email', 'surya@inkluskill.id');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'surya@inkluskill.id',
        ]);
    }

    public function test_kelola_dan_verifikasi_sekolah(): void
    {
        Sanctum::actingAs($this->dinas);

        $buat = $this->postJson('/api/v1/admin/sekolah', [
            'nama_sekolah' => 'SLB Bina Mandiri',
            'wilayah'      => 'Kota Bandung',
        ]);

        $buat->assertStatus(201)
            ->assertJsonPath('data.status_verifikasi', 'menunggu');

        $idSekolah = (int) $buat->json('data.id_sekolah');

        $this->putJson("/api/v1/admin/sekolah/{$idSekolah}", [
            'nama_sekolah' => 'SLB Bina Mandiri Utama',
        ])->assertOk()->assertJsonPath('data.nama_sekolah', 'SLB Bina Mandiri Utama');

        $this->patchJson("/api/v1/admin/sekolah/{$idSekolah}/verifikasi", [
            'status_verifikasi' => 'terverifikasi',
        ])->assertOk()->assertJsonPath('data.status_verifikasi', 'terverifikasi');

        $this->getJson('/api/v1/admin/sekolah?filter[status_verifikasi]=terverifikasi&q=Mandiri')
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }

    public function test_kelola_master_data_proteksi_hapus_dan_impor_csv(): void
    {
        Sanctum::actingAs($this->dinas);

        // Duplikat kode dalam kategori wilayah harus 422.
        $this->postJson('/api/v1/admin/master/wilayah', [
            'kode'  => 'KOTA_BDG',
            'nilai' => 'Kota Bandung Duplikat',
        ])->assertStatus(422);

        $buat = $this->postJson('/api/v1/admin/master/wilayah', [
            'kode'  => 'KAB_BGR',
            'nilai' => 'Kabupaten Bogor',
        ])->assertStatus(201);

        $idBaru = (int) $buat->json('data.id_master');

        $this->putJson("/api/v1/admin/master/wilayah/{$idBaru}", [
            'nilai' => 'Kab. Bogor',
        ])->assertOk()->assertJsonPath('data.nilai', 'Kab. Bogor');

        // Master data yang dipakai sekolah ('Kota Bandung') harus mengembalikan 409 saat dihapus.
        $terpakai = MasterData::where('kategori', 'wilayah')->where('kode', 'KOTA_BDG')->firstOrFail();
        $this->deleteJson("/api/v1/admin/master/wilayah/{$terpakai->id_master}")
            ->assertStatus(409);

        // Master data yang belum dipakai dapat dihapus.
        $this->deleteJson("/api/v1/admin/master/wilayah/{$idBaru}")
            ->assertOk();

        // Impor CSV dengan campuran baris valid, duplikat, dan kosong.
        $csvKonten = implode("\n", [
            'kode,nilai',
            'KOTA_BDG,Kota Bandung',
            'KOTA_BKS,Kota Bekasi',
            'KOTA_DPK,',
            'KOTA_BGR,Kota Bogor',
        ]);
        $file = UploadedFile::fake()->createWithContent('wilayah.csv', $csvKonten);

        $impor = $this->postJson('/api/v1/admin/master/wilayah/impor', [
            'file' => $file,
        ]);

        $impor->assertOk()
            ->assertJsonPath('data.berhasil', 2)
            ->assertJsonPath('data.gagal', 2);
    }

    public function test_kelola_keterampilan_rubrik_dan_log_aktivitas(): void
    {
        Sanctum::actingAs($this->dinas);

        $keterampilan = $this->postJson('/api/v1/admin/keterampilan', [
            'nama_keterampilan' => 'Desain Grafis',
            'kategori'          => 'Teknologi',
        ])->assertStatus(201);

        $idKeterampilan = (int) $keterampilan->json('data.id_keterampilan');
        $this->putJson("/api/v1/admin/keterampilan/{$idKeterampilan}", [
            'nama_keterampilan' => 'Desain Grafis Dasar',
        ])->assertOk()->assertJsonPath('data.nama_keterampilan', 'Desain Grafis Dasar');

        $this->assertTrue(Keterampilan::where('nama_keterampilan', 'Desain Grafis Dasar')->exists());

        $rubrik = $this->postJson('/api/v1/admin/rubrik', [
            'aspek'     => 'Keselamatan Kerja',
            'indikator' => 'Menggunakan alat pelindung diri sesuai prosedur',
            'wajib'     => true,
        ])->assertStatus(201);

        $idRubrik = (int) $rubrik->json('data.id_rubrik');
        $this->putJson("/api/v1/admin/rubrik/{$idRubrik}", [
            'wajib' => false,
        ])->assertOk()->assertJsonPath('data.wajib', false);

        $this->assertTrue(Rubrik::where('id_rubrik', $idRubrik)->where('wajib', false)->exists());

        $this->getJson('/api/v1/admin/log-aktivitas?filter[jenis]=administrasi')
            ->assertOk()
            ->assertJsonPath('status', 'success');

        // Validasi format tanggal log aktivitas & paginasi negatif/string.
        $this->getJson('/api/v1/admin/log-aktivitas?dari=bukan-tanggal')
            ->assertStatus(422);
        $this->getJson('/api/v1/admin/pengguna?per_page=-5')
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);
        $this->getJson('/api/v1/admin/pengguna?per_page=abc')
            ->assertOk()
            ->assertJsonPath('data.per_page', 15);

        // Kategori master > 50 karakter ditolak oleh constraint route (404), bukan 500.
        $kategoriTerlaluPanjang = str_repeat('a', 55);
        $this->postJson("/api/v1/admin/master/{$kategoriTerlaluPanjang}", [
            'kode'  => 'TEST',
            'nilai' => 'Test',
        ])->assertStatus(404);

        // Ubah peran guru menjadi dinas harus membersihkan atribut khusus guru.
        $this->putJson("/api/v1/admin/pengguna/{$this->guru->id_pengguna}", [
            'role'          => 'dinas',
            'wilayah_kerja' => 'Kota Bandung',
        ])->assertOk()
            ->assertJsonPath('data.role', 'dinas')
            ->assertJsonPath('data.nip', null)
            ->assertJsonPath('data.id_sekolah', null);

        $this->assertGreaterThanOrEqual(4, DB::table('log_aktivitas')->where('jenis', 'administrasi')->count());
    }
}
