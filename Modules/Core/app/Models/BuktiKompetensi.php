<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class BuktiKompetensi extends Model
{
    protected $table = 'bukti_kompetensi';
    protected $primaryKey = 'id_bukti';

    protected $fillable = [
        'id_portofolio',
        'id_keterampilan',
        'id_guru',
        'id_hasil_pelatihan',
        'nama_file',
        'tipe_file',
        'ukuran_file',
        'keterangan',
        'status_validasi',
        'tgl_unggah',
    ];

    protected $casts = [
        'tgl_unggah' => 'date',
    ];

    public function portofolio()
    {
        return $this->belongsTo(Portofolio::class, 'id_portofolio', 'id_portofolio');
    }

    public function keterampilan()
    {
        return $this->belongsTo(Keterampilan::class, 'id_keterampilan', 'id_keterampilan');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'id_guru', 'id_pengguna');
    }

    public function hasilPelatihan()
    {
        return $this->belongsTo(HasilPelatihan::class, 'id_hasil_pelatihan', 'id_hasil');
    }

    public function permintaanValidasi()
    {
        return $this->hasOne(PermintaanValidasi::class, 'id_bukti', 'id_bukti');
    }
}
