<?php

namespace App\Http\Controllers;

use App\Mail\BalasanSuratMasukMail;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\NotifikasiService;
use App\Services\WhatsappService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Form pengajuan surat permohonan dari Halaman Publik (tanpa login) → Surat Masuk Admin BPL.
 * Terintegrasi penuh dengan Workspace (draf balasan PDF Kop BPL), Email (Mailable + lampiran PDF), dan WhatsApp.
 */
class SuratMasukController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
        private WhatsappService $whatsapp,
    ) {}

    public function kirimPublik(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'dari' => ['required', 'string', 'max:150'],
            'kontak' => ['required', 'string', 'max:100'],
            'perihal' => ['required', 'string', 'max:160'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
            'berkas' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $berkasId = $request->hasFile('berkas')
            ? $this->berkasService->simpanPdf($request->file('berkas'), null, 'berkas')->id
            : null;

        $surat = SuratMasuk::create([
            'dari' => trim($val['dari']),
            'kontak' => trim($val['kontak']),
            'perihal' => trim($val['perihal']),
            'isi' => trim($val['isi']),
            'berkas_id' => $berkasId,
            'status' => 'baru',
        ]);

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_BPL,
            "Surat permohonan baru dari {$surat->dari}: \"{$surat->perihal}\".",
            '/surat-masuk'
        );

        return redirect()->to(route('publik').'#surat-permohonan')
            ->with('sukses_surat', 'Surat permohonan Anda berhasil dikirim ke Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi.');
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $query = SuratMasuk::with(['berkas', 'berkasBalasan', 'oleh'])
            ->orderByRaw("CASE status WHEN 'baru' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['baru', 'ditindaklanjuti'], true)) {
            $query->where('status', $status);
        }

        $suratList = $query->paginate(20)->withQueryString();
        $jumlahBaru = SuratMasuk::where('status', 'baru')->count();
        $mailerAktif = (string) config('mail.default', 'log');

        return view('surat_masuk.index', compact('suratList', 'jumlahBaru', 'status', 'mailerAktif'));
    }

    public function tindaklanjuti(Request $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $val = $request->validate([
            'status' => ['required', Rule::in(['baru', 'ditindaklanjuti'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tujuan_override' => ['nullable', 'string', 'max:150'],
            'kirim_otomatis' => ['nullable', 'boolean'],
        ]);

        $catatan = ! empty($val['catatan']) ? trim((string) $val['catatan']) : null;
        $suratMasuk->update([
            'status' => $val['status'],
            'catatan' => $catatan,
            'oleh_user_id' => $request->user()->id,
            'ditindak_at' => $val['status'] === 'ditindaklanjuti' ? now() : null,
        ]);

        $ringkasanKirim = null;
        if ($val['status'] === 'ditindaklanjuti' && $request->boolean('kirim_otomatis', true)) {
            $ringkasanKirim = $this->prosesPengirimanBalasan(
                $suratMasuk->fresh(['berkasBalasan']),
                trim((string) ($val['tujuan_override'] ?? '')) ?: $suratMasuk->kontak
            );
        }

        $this->audit->catat(
            $request,
            "Memperbarui surat masuk ({$val['status']})",
            "{$suratMasuk->dari} — {$suratMasuk->perihal}".($ringkasanKirim ? " [{$ringkasanKirim['status']}]" : '')
        );

        $pesan = $val['status'] === 'ditindaklanjuti'
            ? 'Surat masuk telah diverifikasi & ditindaklanjuti.'.($ringkasanKirim ? ' '.$ringkasanKirim['pesan'] : '')
            : 'Status surat masuk berhasil diperbarui.';

        return back()->with('sukses', $pesan);
    }

    public function kirimBalasan(Request $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $val = $request->validate([
            'tujuan_override' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        if (array_key_exists('catatan', $val) && $val['catatan'] !== null) {
            $suratMasuk->catatan = trim((string) $val['catatan']) ?: $suratMasuk->catatan;
        }
        if ($suratMasuk->status !== 'ditindaklanjuti') {
            $suratMasuk->status = 'ditindaklanjuti';
            $suratMasuk->oleh_user_id = $request->user()->id;
            $suratMasuk->ditindak_at = now();
        }
        $suratMasuk->save();

        $tujuanRaw = trim((string) ($val['tujuan_override'] ?? '')) ?: $suratMasuk->kontak;
        $hasil = $this->prosesPengirimanBalasan($suratMasuk->fresh(['berkasBalasan']), $tujuanRaw);

        $this->audit->catat(
            $request,
            'Mengirim balasan surat masuk',
            "{$suratMasuk->dari} ({$tujuanRaw}) — {$hasil['status']}: {$hasil['detail']}"
        );

        return back()->with($hasil['status'] === 'gagal' ? 'galat' : 'sukses', $hasil['pesan']);
    }

    /**
     * Kirim balasan surat masuk secara otomatis ke Email dan/atau WhatsApp berdasarkan kontak yang tertera.
     *
     * @return array{status: string, saluran: string, detail: string, pesan: string}
     */
    private function prosesPengirimanBalasan(SuratMasuk $surat, string $tujuanRaw): array
    {
        $tujuan = SuratMasuk::ekstrakTujuan($tujuanRaw);
        $saluran = [];
        $detailList = [];
        $adaTerkirim = false;
        $adaSimulasi = false;
        $adaGagal = false;

        // 1. Kirim via Email (melampirkan PDF balasan dari Workspace jika tersedia)
        if ($tujuan['email']) {
            $saluran[] = 'email';
            $mailer = (string) config('mail.default', 'log');
            try {
                Mail::to($tujuan['email'])->send(new BalasanSuratMasukMail($surat));
                if (in_array($mailer, ['log', 'array'], true)) {
                    $adaSimulasi = true;
                    $detailList[] = "Email ({$tujuan['email']}): tercatat di log lokal (MAIL_MAILER={$mailer}; isi SMTP di .env untuk pengiriman inbox nyata)";
                } else {
                    $adaTerkirim = true;
                    $detailList[] = "Email ({$tujuan['email']}): terkirim".($surat->berkasBalasan ? ' beserta lampiran PDF' : '');
                }
            } catch (\Throwable $e) {
                $adaGagal = true;
                Log::warning('[SuratMasuk Mail] Gagal kirim email balasan', [
                    'surat_masuk_id' => $surat->id,
                    'email' => $tujuan['email'],
                    'error' => $e->getMessage(),
                ]);
                $detailList[] = "Email ({$tujuan['email']}): gagal — ".mb_substr($e->getMessage(), 0, 140);
            }
        }

        // 2. Kirim via WhatsApp (otomatis ke nomor WA yang tercantum)
        if ($tujuan['wa']) {
            $saluran[] = 'whatsapp';
            $perihal = trim((string) ($surat->perihal ?: 'Permohonan Surat'));
            $teksWa = "Assalamu'alaikum Wr. Wb.\nYth. {$surat->dari},\n\n"
                ."Surat permohonan Anda perihal \"{$perihal}\" telah diverifikasi dan ditindaklanjuti oleh Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi."
                .($surat->catatan ? "\n\nCatatan: {$surat->catatan}" : '')
                .($surat->berkasBalasan ? "\n\nSurat balasan resmi telah diterbitkan oleh BPL." : '')
                ."\n\nBillahittaufiq Wal Hidayah, Wassalamu'alaikum Wr. Wb.";

            $waLog = $this->whatsapp->kirimKeNomor($tujuan['wa'], $teksWa, null, null, false);
            if ($waLog->status === 'terkirim') {
                $adaTerkirim = true;
                $detailList[] = "WhatsApp ({$tujuan['wa']}): terkirim";
            } elseif ($waLog->status === 'simulasi') {
                $adaSimulasi = true;
                $detailList[] = "WhatsApp ({$tujuan['wa']}): tercatat simulasi lokal";
            } else {
                $adaGagal = true;
                $detailList[] = "WhatsApp ({$tujuan['wa']}): gagal — ".mb_substr((string) $waLog->respons, 0, 140);
            }
        }

        if ($saluran === []) {
            $statusAkhir = 'gagal';
            $detailTeks = "Kontak \"{$tujuanRaw}\" tidak memuat alamat email maupun nomor WhatsApp yang valid.";
            $pesan = $detailTeks;
        } else {
            $statusAkhir = $adaTerkirim ? 'terkirim' : ($adaSimulasi && ! $adaGagal ? 'simulasi' : 'gagal');
            $detailTeks = implode(' | ', $detailList);
            $pesan = match ($statusAkhir) {
                'terkirim' => 'Balasan berhasil dikirim: '.$detailTeks,
                'simulasi' => 'Balasan diproses (mode lokal): '.$detailTeks,
                default => 'Pengiriman balasan terkendala: '.$detailTeks,
            };
        }

        $surat->update([
            'balasan_dikirim_at' => now(),
            'balasan_saluran' => $saluran !== [] ? implode(',', $saluran) : null,
            'balasan_status' => $statusAkhir,
            'balasan_detail' => $detailTeks,
        ]);

        return [
            'status' => $statusAkhir,
            'saluran' => implode(',', $saluran),
            'detail' => $detailTeks,
            'pesan' => $pesan,
        ];
    }
}
