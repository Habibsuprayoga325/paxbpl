<?php

namespace App\Mail;

use App\Models\SuratMasuk;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class BalasanSuratMasukMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SuratMasuk $suratMasuk,
    ) {}

    public function envelope(): Envelope
    {
        $perihal = trim((string) ($this->suratMasuk->perihal ?: 'Permohonan Surat'));

        return new Envelope(
            subject: "Balasan Surat Permohonan: {$perihal} — BPL HMI Kab. Bekasi",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.balasan-surat-masuk',
            with: [
                'surat' => $this->suratMasuk,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $berkas = $this->suratMasuk->berkasBalasan;
        if (! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path)) {
            return [];
        }

        return [
            Attachment::fromStorageDisk($berkas->disk, $berkas->path)
                ->as($berkas->nama_asli ?: 'Surat_Balasan_BPL.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
