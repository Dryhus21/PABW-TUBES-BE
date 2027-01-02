<?php

namespace Modules\PortofolioValidasi\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\BuktiKompetensi;
use Modules\PortofolioValidasi\Exceptions\PortofolioException;

/**
 * Penyimpanan berkas bukti kompetensi.
 * Tabel bukti_kompetensi tidak punya kolom path terpisah, jadi path berkas di disk "public"
 * disimpan di kolom nama_file (contoh: portofolio/bukti/abc123.jpg).
 */
class BerkasBukti
{
    private const MAKS_FOTO_DOKUMEN = 10 * 1024 * 1024; // 10 MB
    private const MAKS_VIDEO = 50 * 1024 * 1024;        // 50 MB

    /** Simpan berkas dan kembalikan kolom nama_file, tipe_file, ukuran_file. */
    public function simpan(UploadedFile $berkas): array
    {
        $video = str_starts_with((string) $berkas->getMimeType(), 'video/');
        if ($berkas->getSize() > ($video ? self::MAKS_VIDEO : self::MAKS_FOTO_DOKUMEN)) {
            throw new PortofolioException($video ? 'Video maksimal 50 MB.' : 'Foto dan dokumen maksimal 10 MB.', 413);
        }

        return [
            'nama_file' => $berkas->store('portofolio/bukti', 'public'),
            'tipe_file' => (string) $berkas->getMimeType(),
            'ukuran_file' => $berkas->getSize(),
        ];
    }

    /** Pakai ulang dokumentasi dari hasil pelatihan (UC-06: tidak perlu unggah ulang). */
    public function dariHasilPelatihan(string $path): array
    {
        $disk = Storage::disk('public');

        return [
            'nama_file' => $path,
            'tipe_file' => $disk->exists($path) ? (string) $disk->mimeType($path) : 'application/octet-stream',
            'ukuran_file' => $disk->exists($path) ? $disk->size($path) : 0,
        ];
    }

    public function url(BuktiKompetensi $bukti): ?string
    {
        return $bukti->nama_file ? Storage::disk('public')->url($bukti->nama_file) : null;
    }

    public function hapus(?string $path, ?string $kecuali = null): void
    {
        if ($path && $path !== $kecuali && str_contains($path, '/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
