<?php

namespace Modules\Penyaluran\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email ringkasan kandidat ABK yang dikirim ke mitra industri.
 */
class RingkasanKandidatMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array{mitra: string, posisi: string, kandidat: array<int, array{nama: string, keterampilan: array<int, string>, link_portofolio: string}>} $data
     */
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ringkasan Kandidat - '.$this->data['posisi'],
        );
    }

    public function content(): Content
    {
        $baris = '';
        foreach ($this->data['kandidat'] as $kandidat) {
            $nama = e($kandidat['nama']);
            $keterampilan = $kandidat['keterampilan']
                ? e(implode(', ', $kandidat['keterampilan']))
                : 'Belum ada keterampilan terverifikasi';
            $link = e($kandidat['link_portofolio']);

            $baris .= "<li><strong>{$nama}</strong><br>Keterampilan terverifikasi: {$keterampilan}<br>Portofolio: <a href=\"{$link}\">{$link}</a></li>";
        }

        $mitra = e($this->data['mitra']);
        $posisi = e($this->data['posisi']);

        $html = "<h2>Ringkasan Kandidat</h2>"
            ."<p>Yth. {$mitra}, berikut kandidat ABK yang dikirim untuk posisi <strong>{$posisi}</strong>.</p>"
            ."<ul>{$baris}</ul>"
            ."<p>Silakan membuka aplikasi InkluSkill untuk mencatat keputusan mitra.</p>";

        return new Content(htmlString: $html);
    }

    public function attachments(): array
    {
        return [];
    }
}
