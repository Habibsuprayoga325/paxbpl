#!/usr/bin/env node
/**
 * Pembantu lokal untuk memindai QR WhatsApp (Baileys) di VPS secara otomatis.
 *
 * Cara kerja aman:
 * - Membaca alamat VPS dari .hostinger/vps.json (tidak menyimpan IP/token di Git).
 * - Mengambil gambar QR PNG resolusi tinggi melalui SSH ke endpoint localhost VPS.
 * - Membuka halaman lokal 127.0.0.1 di browser dengan latar putih bersih + auto-refresh.
 * - Otomatis berhenti begitu WhatsApp terhubung atau setelah 10 menit.
 */

import { execFile } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT_DIR = path.resolve(__dirname, '..');
const VPS_META_PATH = path.join(ROOT_DIR, '.hostinger', 'vps.json');

function ambilArgumen(nama) {
    const idx = process.argv.indexOf(nama);
    if (idx >= 0 && process.argv[idx + 1]) return process.argv[idx + 1].trim();
    return '';
}

function bacaHostVps() {
    const dariArg = ambilArgumen('--host');
    if (dariArg) return dariArg;

    const dariEnv = String(process.env.PABPL_VPS_HOST || '').trim();
    if (dariEnv) return dariEnv;

    if (fs.existsSync(VPS_META_PATH)) {
        try {
            const meta = JSON.parse(fs.readFileSync(VPS_META_PATH, 'utf8'));
            if (meta?.ipv4) return String(meta.ipv4).trim();
            if (meta?.hostname) return String(meta.hostname).trim();
        } catch {
            // abaikan jika file rusak
        }
    }

    return '';
}

const VPS_USER = ambilArgumen('--user') || String(process.env.PABPL_VPS_USER || 'root').trim();
const VPS_HOST = bacaHostVps();
const NO_OPEN = process.argv.includes('--no-open');

if (!VPS_HOST) {
    console.error('Alamat IP VPS belum ditemukan.');
    console.error('Jalankan dengan: node deploy/scan-qr-wa.mjs --host <IP_VPS>');
    process.exit(1);
}

if (!/^[a-zA-Z0-9._-]+$/.test(VPS_HOST) || !/^[a-zA-Z0-9._-]+$/.test(VPS_USER)) {
    console.error('Format host atau user VPS tidak valid.');
    process.exit(1);
}

function jalankanSsh(perintahRemote) {
    return new Promise((resolve, reject) => {
        execFile(
            'ssh',
            [
                '-o', 'BatchMode=yes',
                '-o', 'ConnectTimeout=10',
                '-o', 'StrictHostKeyChecking=accept-new',
                `${VPS_USER}@${VPS_HOST}`,
                perintahRemote,
            ],
            { timeout: 15000, maxBuffer: 2 * 1024 * 1024 },
            (err, stdout, stderr) => {
                if (err) {
                    reject(new Error((stderr || err.message || 'Gagal terhubung SSH ke VPS').trim()));
                    return;
                }
                resolve(String(stdout || '').trim());
            }
        );
    });
}

function bukaBrowser(url) {
    if (NO_OPEN) return;
    if (process.platform === 'win32') {
        execFile('cmd.exe', ['/c', 'start', '', url], { windowsHide: true }, () => {});
    } else if (process.platform === 'darwin') {
        execFile('open', [url], () => {});
    } else {
        execFile('xdg-open', [url], () => {});
    }
}

const HTML_PAGE = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Scan QR WhatsApp — Dashboard PA × BPL</title>
<style>
  :root {
    --emerald: #047857;
    --emerald-soft: #ecfdf5;
    --border: #e5e7eb;
    --ink: #111827;
    --muted: #6b7280;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background: #f3f4f6;
    color: var(--ink);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
  }
  .card {
    width: 100%;
    max-width: 520px;
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 28px;
    box-shadow: 0 12px 32px rgba(17, 24, 39, 0.08);
  }
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--emerald-soft);
    color: var(--emerald);
    margin-bottom: 12px;
  }
  h1 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 700;
  }
  .sub {
    margin: 0 0 20px;
    font-size: 13px;
    color: var(--muted);
    line-height: 1.5;
  }
  .qr-stage {
    background: #ffffff;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    padding: 20px;
    min-height: 360px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
  }
  .qr-stage img {
    width: 320px;
    height: 320px;
    max-width: 100%;
    image-rendering: pixelated;
    display: block;
    background: #ffffff;
  }
  .status-line {
    margin-top: 12px;
    font-size: 13px;
    color: var(--muted);
  }
  .ok-box {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    border-radius: 14px;
    padding: 24px 18px;
    width: 100%;
  }
  .ok-box h2 { margin: 0 0 8px; font-size: 20px; }
  .ok-box p { margin: 0; font-size: 14px; }
  .err-box {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
    border-radius: 12px;
    padding: 14px;
    font-size: 13px;
    width: 100%;
  }
  .steps {
    margin: 18px 0 0;
    padding: 14px 16px 14px 32px;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    font-size: 13px;
    color: #374151;
    line-height: 1.65;
  }
  details {
    margin-top: 16px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 12px 14px;
    background: #ffffff;
  }
  summary {
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
  }
  .pair-row {
    display: flex;
    gap: 8px;
    margin-top: 12px;
  }
  .pair-row input {
    flex: 1;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 10px;
    font-size: 14px;
  }
  .btn {
    padding: 10px 16px;
    border: 0;
    border-radius: 10px;
    background: var(--emerald);
    color: #ffffff;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
  }
  .btn:disabled { opacity: 0.6; cursor: wait; }
  .pair-code {
    margin-top: 12px;
    padding: 14px;
    border-radius: 10px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    text-align: center;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: 4px;
    color: #065f46;
  }
</style>
</head>
<body>
  <div class="card">
    <div class="badge">● WhatsApp Gateway (Baileys · Localhost Aman)</div>
    <h1>Tautkan WhatsApp Notifikasi</h1>
    <p class="sub">QR di bawah beresolusi tinggi (hitam di atas putih) dan diperbarui otomatis agar selalu aktif saat dipindai.</p>

    <div class="qr-stage" id="stage">
      <div class="status-line">Mengambil kode QR terbaru dari server...</div>
    </div>

    <ol class="steps">
      <li>Buka aplikasi <strong>WhatsApp</strong> di HP (disarankan nomor khusus organisasi).</li>
      <li>Ketuk <strong>ikon tiga titik (⋮)</strong> atau <strong>Pengaturan</strong> → <strong>Perangkat Tertaut</strong>.</li>
      <li>Ketuk <strong>Tautkan Perangkat</strong> lalu arahkan kamera ke QR di atas.</li>
    </ol>

    <details>
      <summary>Kamera bermasalah? Tautkan dengan Kode 8 Digit (Nomor HP)</summary>
      <p class="sub" style="margin:8px 0 0;">Di WhatsApp HP pilih <strong>Tautkan Perangkat</strong> → <strong>Tautkan dengan nomor telepon saja</strong>, lalu masukkan nomor HP WhatsApp pengirim di sini:</p>
      <div class="pair-row">
        <input id="phoneInput" type="tel" placeholder="Contoh: 081234567890" autocomplete="off">
        <button class="btn" id="pairBtn" type="button">Minta Kode</button>
      </div>
      <div id="pairOut"></div>
    </details>
  </div>

<script>
const stage = document.getElementById('stage');
const pairBtn = document.getElementById('pairBtn');
const phoneInput = document.getElementById('phoneInput');
const pairOut = document.getElementById('pairOut');
let polling = true;
let inFlight = false;

async function segarkanQr() {
  if (!polling || inFlight) return;
  inFlight = true;
  try {
    const res = await fetch('/api/qr', { cache: 'no-store' });
    const data = await res.json();

    if (!data.ok) {
      stage.innerHTML = '<div class="err-box">' + escapeHtml(data.error || 'Gagal mengambil QR dari VPS.') + '</div>';
      return;
    }

    if (data.connected) {
      polling = false;
      const nomor = (data.user || '').split(':')[0] || 'WhatsApp';
      stage.innerHTML =
        '<div class="ok-box">' +
        '<h2>✓ WhatsApp Berhasil Terhubung!</h2>' +
        '<p>Terhubung sebagai <strong>' + escapeHtml(nomor) + '</strong>.<br>Notifikasi otomatis sekarang aktif. Halaman ini boleh ditutup.</p>' +
        '</div>';
      return;
    }

    if (data.waiting_qr && data.qr_data_url) {
      stage.innerHTML =
        '<img src="' + data.qr_data_url + '" alt="QR WhatsApp">' +
        '<div class="status-line">QR #' + Number(data.qr_seq || 1) + ' aktif · diperbarui otomatis setiap 4 detik</div>';
    } else {
      stage.innerHTML = '<div class="status-line">Menunggu server menyiapkan kode QR baru (biasanya 3–5 detik)...</div>';
    }
  } catch (err) {
    stage.innerHTML = '<div class="err-box">Koneksi ke pembantu lokal terputus. Jalankan ulang deploy/scan-qr-wa.bat jika masih ingin menautkan.</div>';
  } finally {
    inFlight = false;
  }
}

function escapeHtml(text) {
  return String(text || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

pairBtn.addEventListener('click', async () => {
  const phone = phoneInput.value.replace(/[^0-9]/g, '');
  if (phone.length < 9 || phone.length > 16) {
    pairOut.innerHTML = '<div class="err-box" style="margin-top:10px;">Masukkan nomor WhatsApp yang valid (contoh: 081234567890).</div>';
    return;
  }
  pairBtn.disabled = true;
  pairOut.innerHTML = '<div class="status-line">Meminta kode 8 digit ke WhatsApp...</div>';
  try {
    const res = await fetch('/api/pairing-code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone }),
    });
    const data = await res.json();
    if (!data.ok) {
      pairOut.innerHTML = '<div class="err-box" style="margin-top:10px;">' + escapeHtml(data.error || 'Gagal meminta kode 8 digit.') + '</div>';
    } else {
      pairOut.innerHTML =
        '<div class="pair-code">' + escapeHtml(data.code) + '</div>' +
        '<div class="status-line">Masukkan kode 8 digit di atas pada WhatsApp HP Anda (berlaku ±2 menit).</div>';
    }
  } catch {
    pairOut.innerHTML = '<div class="err-box" style="margin-top:10px;">Gagal menghubungi server.</div>';
  } finally {
    pairBtn.disabled = false;
  }
});

segarkanQr();
setInterval(segarkanQr, 4000);
</script>
</body>
</html>`;

let sudahTerhubung = false;

function kirimJson(res, status, data) {
    const body = JSON.stringify(data);
    res.writeHead(status, {
        'Content-Type': 'application/json; charset=utf-8',
        'Content-Length': Buffer.byteLength(body),
        'Cache-Control': 'no-store',
    });
    res.end(body);
}

const server = http.createServer(async (req, res) => {
    const pathname = new URL(req.url || '/', 'http://127.0.0.1').pathname;

    if (req.method === 'GET' && pathname === '/') {
        res.writeHead(200, {
            'Content-Type': 'text/html; charset=utf-8',
            'Cache-Control': 'no-store',
        });
        res.end(HTML_PAGE);
        return;
    }

    if (req.method === 'GET' && pathname === '/api/qr') {
        try {
            const raw = await jalankanSsh('/usr/local/sbin/pabpl-wa-qr-json');
            const parsed = JSON.parse(raw);
            if (parsed.connected && !sudahTerhubung) {
                sudahTerhubung = true;
                console.log(`[OK] WhatsApp terhubung sebagai ${parsed.user || 'WhatsApp'}!`);
                setTimeout(() => {
                    server.close(() => process.exit(0));
                }, 15000).unref();
            }
            return kirimJson(res, 200, parsed);
        } catch (err) {
            return kirimJson(res, 502, { ok: false, error: err.message });
        }
    }

    if (req.method === 'POST' && pathname === '/api/pairing-code') {
        let body = '';
        req.on('data', (c) => {
            if (body.length < 4096) body += c;
        });
        req.on('end', async () => {
            try {
                const payload = JSON.parse(body || '{}');
                const digits = String(payload.phone || '').replace(/[^0-9]/g, '');
                if (!/^[0-9]{9,16}$/.test(digits)) {
                    return kirimJson(res, 400, { ok: false, error: 'Nomor WhatsApp harus berupa 9–16 digit angka.' });
                }
                const raw = await jalankanSsh(`/usr/local/sbin/pabpl-wa-pairing ${digits}`);
                const parsed = JSON.parse(raw);
                return kirimJson(res, parsed.ok ? 200 : 400, parsed);
            } catch (err) {
                return kirimJson(res, 502, { ok: false, error: err.message });
            }
        });
        return;
    }

    kirimJson(res, 404, { ok: false, error: 'Not found' });
});

server.listen(0, '127.0.0.1', () => {
    const addr = server.address();
    const url = `http://127.0.0.1:${addr.port}/`;
    console.log('==============================================================');
    console.log(`  Pembantu Scan QR WhatsApp aktif di: ${url}`);
    console.log('  Tekan Ctrl+C untuk menutup (otomatis mati saat terhubung).');
    console.log('==============================================================');
    bukaBrowser(url);
});

// Tutup otomatis setelah 10 menit agar tidak menumpuk di latar belakang
setTimeout(() => {
    console.log('[Info] Waktu sesi pembantu QR (10 menit) berakhir. Jalankan ulang jika masih dibutuhkan.');
    server.close(() => process.exit(0));
}, 10 * 60 * 1000).unref();
