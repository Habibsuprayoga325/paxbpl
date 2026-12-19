<?php

namespace App\Console\Commands;

use App\Services\WhatsappService;
use Illuminate\Console\Command;

class UjiWhatsappCommand extends Command
{
    protected $signature = 'wa:uji {nomor : Nomor HP/WA tujuan (contoh: 087846073782)} {pesan? : Isi pesan uji}';

    protected $description = 'Mengirim pesan uji langsung ke nomor WhatsApp melalui gateway otomatis';

    public function handle(WhatsappService $whatsapp): int
    {
        $nomor = (string) $this->argument('nomor');
        $pesan = (string) ($this->argument('pesan') ?: 'Uji notifikasi otomatis Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi.');

        $log = $whatsapp->kirimKeNomor($nomor, $pesan, null, '/beranda', true);

        $this->line("Tujuan   : {$log->nomor}");
        $this->line("Provider : {$log->provider}");
        $this->line("Status   : {$log->status}");
        $this->line("Respons  : {$log->respons}");

        return $log->status === 'terkirim' || $log->status === 'simulasi' ? self::SUCCESS : self::FAILURE;
    }
}
