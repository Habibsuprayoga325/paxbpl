<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\AuditService;
use App\Services\WhatsappService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WhatsappController extends Controller
{
    public function __construct(
        private WhatsappService $whatsapp,
        private AuditService $audit,
    ) {}

    public function index(): View
    {
        $cfg = $this->whatsapp->konfigurasi();
        $providers = WhatsappService::PROVIDERS;
        $logs = WhatsappLog::with('user')->orderByDesc('id')->limit(40)->get();

        $ringkasan = [
            'terkirim' => WhatsappLog::where('status', 'terkirim')->count(),
            'simulasi' => WhatsappLog::where('status', 'simulasi')->count(),
            'gagal' => WhatsappLog::where('status', 'gagal')->count(),
            'akun_bernomor' => User::where('aktif', true)
                ->where(function ($q) {
                    $q->whereNotNull('no_hp')->where('no_hp', '!=', '')
                        ->orWhereHas('kader', fn ($k) => $k->whereNotNull('hp')->where('hp', '!=', ''));
                })
                ->count(),
        ];

        return view('whatsapp.index', compact('cfg', 'providers', 'logs', 'ringkasan'));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aktif' => ['nullable', 'boolean'],
            'provider' => ['required', Rule::in(array_keys(WhatsappService::PROVIDERS))],
            'endpoint' => ['nullable', 'string', 'max:255'],
            'token' => ['nullable', 'string', 'max:255'],
            'hapus_token' => ['nullable', 'boolean'],
            'footer' => ['nullable', 'string', 'max:180'],
        ]);

        $data['aktif'] = $request->boolean('aktif');
        $data['hapus_token'] = $request->boolean('hapus_token');

        $this->whatsapp->simpanKonfigurasi($data, $request->user());
        $this->audit->catat(
            $request,
            'Memperbarui pengaturan notifikasi WhatsApp',
            'Status: '.($data['aktif'] ? 'Aktif' : 'Nonaktif').' · Gateway: '.$data['provider']
        );

        return redirect()->route('whatsapp.index')
            ->with('sukses', 'Konfigurasi notifikasi WhatsApp otomatis berhasil disimpan.');
    }

    public function uji(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nomor_uji' => ['required', 'string', 'min:9', 'max:30'],
            'pesan_uji' => ['required', 'string', 'max:500'],
        ], [
            'nomor_uji.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'nomor_uji.min' => 'Nomor WhatsApp minimal 9 digit.',
            'pesan_uji.required' => 'Isi pesan uji wajib diisi.',
        ]);

        $log = $this->whatsapp->kirimKeNomor(
            $data['nomor_uji'],
            $data['pesan_uji'],
            $request->user()->id,
            '/beranda',
            true
        );

        $this->audit->catat($request, 'Menguji pengiriman notifikasi WhatsApp', "{$log->nomor} ({$log->status})");

        if ($log->status === 'terkirim') {
            return redirect()->route('whatsapp.index')->with('sukses', "Pesan uji berhasil terkirim ke WhatsApp {$log->nomor}.");
        }
        if ($log->status === 'simulasi') {
            return redirect()->route('whatsapp.index')->with('sukses', "Mode Simulasi Lokal: pesan uji ke {$log->nomor} telah dicatat pada riwayat di bawah. Ganti provider ke Fonnte / Wablas / Webhook VPS untuk pengiriman nyata.");
        }

        return redirect()->route('whatsapp.index')->with('galat', "Pengiriman uji ke {$log->nomor} gagal: {$log->respons}");
    }
}
