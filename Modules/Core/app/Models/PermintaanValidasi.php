<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class PermintaanValidasi extends Model
{
    protected $table = 'permintaan_validasi';
    protected $primaryKey = 'id_permintaan';

    protected $fillable = [
        'id_bukti',
        'id_disnaker',
        'status',
        'catatan',
        'tgl_pengajuan',
        'tgl_keputusan',
    ];

    protected $casts = [
        'tgl_pengajuan' => 'date',
        'tgl_keputusan' => 'date',
    ];

    public function bukti()
    {
        return $this->belongsTo(BuktiKompetensi::class, 'id_bukti', 'id_bukti');
    }

    public function disnaker()
    {
        return $this->belongsTo(User::class, 'id_disnaker', 'id_pengguna');
    }
}
