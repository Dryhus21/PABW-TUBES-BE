<?php

namespace Modules\Administrasi\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Core\Models\User;

class PenggunaService
{
    private const TRANSISI_STATUS = [
        'terdaftar' => ['aktif', 'ditolak'],
        'aktif'     => ['nonaktif'],
        'nonaktif'  => ['aktif'],
        'ditolak'   => [],
    ];

    public function __construct(private readonly AdministrasiAuditService $audit) {}

    public function daftar(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = User::query()->with('sekolah:id_sekolah,nama_sekolah,wilayah,status_verifikasi');

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (! empty($filters['status_akun'])) {
            $query->where('status_akun', $filters['status_akun']);
        }

        if (! empty($filters['q'])) {
            $kataKunci = '%' . $filters['q'] . '%';
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('nama', 'like', $kataKunci)
                    ->orWhere('email', 'like', $kataKunci)
                    ->orWhere('username', 'like', $kataKunci);
            });
        }

        return $query->orderByDesc('id_pengguna')->paginate($perPage);
    }

    public function detail(int $idPengguna): ?User
    {
        return User::with('sekolah:id_sekolah,nama_sekolah,wilayah,status_verifikasi')
            ->find($idPengguna);
    }

    public function buat(array $data, User $aktor): User
    {
        return DB::transaction(function () use ($data, $aktor) {
            $tokenAktivasi = Str::random(64);
            $role = $data['role'];

            $payload = [
                'nama'           => $data['nama'],
                'username'       => $data['username'],
                'email'          => $data['email'],
                'password'       => $data['password'] ?? Str::random(16),
                'no_kontak'      => $data['no_kontak'] ?? null,
                'role'           => $role,
                // Akun buatan admin selalu berstatus terdaftar sampai diaktifkan/disetujui.
                'status_akun'    => 'terdaftar',
                'token_aktivasi' => $tokenAktivasi,
            ];

            if ($role === 'guru') {
                $payload['nip'] = $data['nip'] ?? null;
                $payload['id_sekolah'] = $data['id_sekolah'] ?? null;
            } elseif ($role === 'dinas') {
                $payload['wilayah_kerja'] = $data['wilayah_kerja'] ?? null;
                $payload['level_akses'] = $data['level_akses'] ?? null;
            } elseif ($role === 'orang_tua') {
                $payload['status_verifikasi'] = 'belum';
            }

            $pengguna = User::create($payload);

            $this->audit->kirimNotifikasi(
                $pengguna->id_pengguna,
                'Aktivasi Akun InkluSkill',
                "Akun Anda telah dibuat oleh Disnaker. Token aktivasi: {$tokenAktivasi}",
                'akun',
                'aplikasi',
                '/aktivasi'
            );

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Membuat akun pengguna {$pengguna->nama} ({$pengguna->email}) dengan peran {$pengguna->role}"
            );

            return $pengguna->load('sekolah:id_sekolah,nama_sekolah,wilayah,status_verifikasi');
        });
    }

    public function ubah(User $pengguna, array $data, User $aktor): User
    {
        return DB::transaction(function () use ($pengguna, $data, $aktor) {
            $sebelum = $pengguna->only([
                'nama', 'username', 'email', 'role', 'no_kontak',
                'nip', 'id_sekolah', 'status_verifikasi', 'wilayah_kerja', 'level_akses',
            ]);

            $roleLama = $pengguna->role;
            $pengguna->fill($data);

            // Bersihkan atribut spesifik role lama saat peran pengguna dipindahkan agar data tetap konsisten.
            if (isset($data['role']) && $data['role'] !== $roleLama) {
                if ($data['role'] !== 'guru') {
                    $pengguna->nip = null;
                    $pengguna->id_sekolah = null;
                }
                if ($data['role'] !== 'dinas') {
                    $pengguna->wilayah_kerja = null;
                    $pengguna->level_akses = null;
                }
                if ($data['role'] === 'orang_tua') {
                    $pengguna->status_verifikasi ??= 'belum';
                } else {
                    $pengguna->status_verifikasi = null;
                }
            }

            $perubahan = $pengguna->getDirty();
            $pengguna->save();

            $daftarUbah = collect($perubahan)
                ->map(fn ($nilaiBaru, $kolom) => "{$kolom}: " . ($sebelum[$kolom] ?? '-') . " -> " . ($nilaiBaru ?? '-'))
                ->implode(', ');

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memperbarui pengguna #{$pengguna->id_pengguna} ({$pengguna->nama})"
                . ($daftarUbah !== '' ? " [{$daftarUbah}]" : '')
            );

            return $pengguna->load('sekolah:id_sekolah,nama_sekolah,wilayah,status_verifikasi');
        });
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: User}
     */
    public function ubahStatus(User $pengguna, string $statusBaru, ?string $alasan, User $aktor): array
    {
        if ($pengguna->id_pengguna === $aktor->id_pengguna && $statusBaru === 'nonaktif') {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Anda tidak diperbolehkan menonaktifkan akun sendiri.',
            ];
        }

        $statusLama = $pengguna->status_akun;
        $tujuanValid = self::TRANSISI_STATUS[$statusLama] ?? [];

        if (! in_array($statusBaru, $tujuanValid, true)) {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => "Transisi status akun dari '{$statusLama}' ke '{$statusBaru}' tidak diizinkan.",
            ];
        }

        $hasil = DB::transaction(function () use ($pengguna, $statusLama, $statusBaru, $alasan, $aktor) {
            $pengguna->status_akun = $statusBaru;
            if ($statusBaru === 'aktif') {
                $pengguna->token_aktivasi = null;
            }
            $pengguna->save();

            $catatanAlasan = $alasan ? " Alasan: {$alasan}" : '';
            $this->audit->kirimNotifikasi(
                $pengguna->id_pengguna,
                'Perubahan Status Akun',
                "Status akun Anda diubah menjadi '{$statusBaru}'.{$catatanAlasan}",
                'akun',
                'aplikasi'
            );

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Mengubah status pengguna #{$pengguna->id_pengguna} ({$pengguna->nama}) dari {$statusLama} ke {$statusBaru}." . $catatanAlasan
            );

            return $pengguna->load('sekolah:id_sekolah,nama_sekolah,wilayah,status_verifikasi');
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Status akun pengguna berhasil diperbarui.',
            'data'    => $hasil,
        ];
    }

    /**
     * @return array{email: string, reset_url: string}
     */
    public function resetPassword(User $pengguna, User $aktor): array
    {
        $token = Password::broker()->createToken($pengguna);
        $frontendUrl = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
        $resetUrl = "{$frontendUrl}/reset-password?token={$token}&email=" . urlencode($pengguna->email);

        // Gunakan Mail::raw agar log reset password tercatat di MAIL_MAILER=log tanpa bergantung pada route web password.reset.
        Mail::raw(
            "Halo {$pengguna->nama},\n\nSilakan atur ulang kata sandi akun InkluSkill Anda melalui tautan berikut:\n{$resetUrl}\n\nTautan berlaku selama 60 menit.",
            function ($message) use ($pengguna) {
                $message->to($pengguna->email)
                    ->subject('Permintaan Atur Ulang Kata Sandi InkluSkill');
            }
        );

        DB::transaction(function () use ($pengguna, $aktor, $resetUrl) {
            $this->audit->kirimNotifikasi(
                $pengguna->id_pengguna,
                'Atur Ulang Kata Sandi',
                'Tautan atur ulang kata sandi telah dikirim ke email Anda.',
                'akun',
                'email',
                $resetUrl
            );

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Membuat token reset kata sandi untuk pengguna #{$pengguna->id_pengguna} ({$pengguna->email})"
            );
        });

        return [
            'email'     => $pengguna->email,
            'reset_url' => $resetUrl,
        ];
    }
}
