import crypto from 'node:crypto';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import makeWASocket, {
    Browsers,
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from '@whiskeysockets/baileys';
import pino from 'pino';
import QRCode from 'qrcode';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const AUTH_DIR = path.join(__dirname, 'auth_info');
const HOST = '127.0.0.1'; // Terkunci khusus localhost — jangan pernah diekspos ke internet!
const PORT = Number(process.env.WA_GATEWAY_PORT || 3001);
const GATEWAY_TOKEN = String(process.env.WA_GATEWAY_TOKEN || '').trim();
const SEND_DELAY_MS = Math.max(0, Number(process.env.WA_SEND_DELAY_MS || 900));

let sock = null;
let isConnected = false;
let lastQr = null;
let lastQrAt = 0;
let qrSeq = 0;
let sendQueue = Promise.resolve();
let lastSentAt = 0;

function tokenValid(req) {
    if (!GATEWAY_TOKEN) return true;
    const auth = String(req.headers.authorization || '').trim();
    const provided = auth.startsWith('Bearer ') ? auth.slice(7).trim() : auth;
    const a = Buffer.from(provided, 'utf8');
    const b = Buffer.from(GATEWAY_TOKEN, 'utf8');
    if (a.length !== b.length) return false;
    return crypto.timingSafeEqual(a, b);
}

function kirimAntrean(fn) {
    const task = sendQueue.then(async () => {
        const tunggu = Math.max(0, SEND_DELAY_MS - (Date.now() - lastSentAt));
        if (tunggu > 0) await new Promise((r) => setTimeout(r, tunggu));
        try {
            return await fn();
        } finally {
            lastSentAt = Date.now();
        }
    });
    sendQueue = task.catch(() => undefined);
    return task;
}

function normalisasiNomor(raw) {
    let digits = String(raw || '').replace(/[^0-9]/g, '');
    if (digits.length < 9) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    if (digits.length < 10 || digits.length > 16) return null;
    return digits;
}

async function mulaiBaileys() {
    const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
    let version;
    try {
        const latest = await fetchLatestBaileysVersion();
        version = latest.version;
    } catch {
        version = undefined;
    }

    sock = makeWASocket({
        version,
        auth: state,
        logger: pino({ level: 'silent' }),
        browser: Browsers.ubuntu('Chrome'),
        syncFullHistory: false,
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            lastQr = qr;
            lastQrAt = Date.now();
            qrSeq += 1;
            console.log(`[WA Gateway] QR #${qrSeq} baru tersedia. Gunakan endpoint lokal /qr atau skrip deploy/scan-qr-wa.bat untuk memindai QR PNG beresolusi tinggi.`);
        }

        if (connection === 'open') {
            isConnected = true;
            lastQr = null;
            lastQrAt = 0;
            console.log(`[WA Gateway] TERHUBUNG sebagai ${sock.user?.id || 'WhatsApp'}. Siap mengirim notifikasi otomatis!`);
        } else if (connection === 'close') {
            isConnected = false;
            lastQr = null;
            lastQrAt = 0;
            const statusCode = lastDisconnect?.error?.output?.statusCode;
            const loggedOut = statusCode === DisconnectReason.loggedOut;
            console.log(`[WA Gateway] Koneksi terputus (kode: ${statusCode ?? 'unknown'}).`);
            if (loggedOut) {
                console.log('[WA Gateway] Sesi keluar. Hapus folder wa-gateway/auth_info lalu jalankan ulang untuk scan QR baru.');
            } else {
                setTimeout(() => mulaiBaileys().catch((e) => console.error('[WA Gateway] Reconnect gagal:', e.message)), 3000);
            }
        }
    });
}

function kirimJson(res, status, data) {
    const payload = JSON.stringify(data);
    res.writeHead(status, {
        'Content-Type': 'application/json; charset=utf-8',
        'Content-Length': Buffer.byteLength(payload),
        'Cache-Control': 'no-store',
    });
    res.end(payload);
}

const QR_BASE_OPTIONS = {
    width: 480,
    margin: 4,
    errorCorrectionLevel: 'M',
    color: {
        dark: '#000000',
        light: '#FFFFFF',
    },
};

function bacaBodyJson(req, res, onParsed) {
    let body = '';
    let terlaluBesar = false;
    req.on('data', (chunk) => {
        if (terlaluBesar) return;
        body += chunk;
        if (body.length > 32768) {
            terlaluBesar = true;
            kirimJson(res, 413, { ok: false, error: 'Ukuran payload melebihi batas 32 KB.' });
            req.destroy();
        }
    });
    req.on('end', async () => {
        if (terlaluBesar) return;
        try {
            const data = JSON.parse(body || '{}');
            await onParsed(data);
        } catch (err) {
            console.error('[WA Gateway] Gagal memproses permintaan:', err?.message || err);
            kirimJson(res, 500, { ok: false, error: err?.message || 'Gagal memproses permintaan.' });
        }
    });
}

const server = http.createServer(async (req, res) => {
    const pathname = new URL(req.url || '/', `http://${HOST}:${PORT}`).pathname;

    if (req.method === 'GET' && pathname === '/status') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        return kirimJson(res, 200, {
            ok: true,
            connected: isConnected,
            waiting_qr: Boolean(lastQr),
            qr_seq: qrSeq,
            user: sock?.user?.id || null,
        });
    }

    if (req.method === 'GET' && pathname === '/qr') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        if (isConnected) {
            return kirimJson(res, 200, {
                ok: true,
                connected: true,
                waiting_qr: false,
                qr_seq: qrSeq,
                user: sock?.user?.id || null,
                qr_data_url: null,
            });
        }

        if (!lastQr) {
            return kirimJson(res, 200, {
                ok: true,
                connected: false,
                waiting_qr: false,
                qr_seq: qrSeq,
                user: null,
                qr_data_url: null,
            });
        }

        try {
            const qrDataUrl = await QRCode.toDataURL(lastQr, { ...QR_BASE_OPTIONS, type: 'image/png' });
            return kirimJson(res, 200, {
                ok: true,
                connected: false,
                waiting_qr: true,
                qr_seq: qrSeq,
                qr_updated_at: lastQrAt,
                user: null,
                qr_data_url: qrDataUrl,
            });
        } catch (err) {
            return kirimJson(res, 500, { ok: false, error: err?.message || 'Gagal membuat gambar QR.' });
        }
    }

    if (req.method === 'GET' && pathname === '/qr.png') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        if (isConnected) {
            return kirimJson(res, 409, {
                ok: true,
                connected: true,
                message: 'WhatsApp sudah terhubung.',
                user: sock?.user?.id || null,
            });
        }

        if (!lastQr) {
            return kirimJson(res, 503, {
                ok: false,
                connected: false,
                waiting_qr: false,
                error: 'QR belum tersedia, tunggu beberapa detik lalu coba lagi.',
            });
        }

        try {
            const png = await QRCode.toBuffer(lastQr, { ...QR_BASE_OPTIONS, type: 'png' });
            res.writeHead(200, {
                'Content-Type': 'image/png',
                'Content-Length': png.length,
                'Cache-Control': 'no-store',
                'X-QR-Seq': String(qrSeq),
            });
            res.end(png);
            return;
        } catch (err) {
            return kirimJson(res, 500, { ok: false, error: err?.message || 'Gagal membuat PNG QR.' });
        }
    }

    if (req.method === 'POST' && pathname === '/pairing-code') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        bacaBodyJson(req, res, async (data) => {
            const nomor = normalisasiNomor(data.phone || '');
            if (!nomor) {
                return kirimJson(res, 400, { ok: false, error: 'Nomor WhatsApp tidak valid (contoh: 081234567890).' });
            }
            if (isConnected) {
                return kirimJson(res, 409, { ok: true, connected: true, error: 'WhatsApp sudah terhubung.' });
            }
            if (!sock) {
                return kirimJson(res, 503, { ok: false, error: 'Sesi WhatsApp sedang dimulai, tunggu beberapa detik.' });
            }

            const rawCode = await sock.requestPairingCode(nomor);
            const clean = String(rawCode || '').replace(/[^A-Za-z0-9]/g, '');
            const formatted = clean.length === 8 ? `${clean.slice(0, 4)}-${clean.slice(4)}` : rawCode;
            console.log(`[WA Gateway] Kode tautan (pairing code) dibuat untuk nomor ${nomor.slice(0, 5)}***`);
            return kirimJson(res, 200, {
                ok: true,
                phone: nomor,
                code: formatted,
            });
        });
        return;
    }

    if (req.method === 'POST' && pathname === '/send') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        bacaBodyJson(req, res, async (data) => {
            const nomor = normalisasiNomor(data.phone || data.target || data.chatId || '');
            const text = String(data.message || data.text || '').trim();

            if (!nomor || !text) {
                return kirimJson(res, 400, { ok: false, error: 'Parameter phone dan message wajib diisi.' });
            }
            if (!isConnected || !sock) {
                return kirimJson(res, 503, {
                    ok: false,
                    error: 'WhatsApp belum terhubung. Scan QR sekali untuk menautkan perangkat.',
                });
            }

            const targetJid = await kirimAntrean(async () => {
                const jid = `${nomor}@s.whatsapp.net`;
                const [cek] = await sock.onWhatsApp(jid).catch(() => [null]);
                const resolvedJid = cek?.jid || jid;
                await sock.sendMessage(resolvedJid, { text });
                return resolvedJid;
            });

            console.log(`[WA Gateway] Terkirim ke ${nomor}`);
            return kirimJson(res, 200, { ok: true, jid: targetJid });
        });
        return;
    }

    kirimJson(res, 404, { ok: false, error: 'Endpoint tidak ditemukan.' });
});

function matikanDenganAman(sinyal) {
    console.log(`[WA Gateway] Menerima ${sinyal}, menutup server dengan aman...`);
    server.close(() => {
        try {
            sock?.end(undefined);
        } catch {
            // abaikan galat penutupan soket
        }
        process.exit(0);
    });
    setTimeout(() => process.exit(0), 5000).unref();
}

process.on('SIGTERM', () => matikanDenganAman('SIGTERM'));
process.on('SIGINT', () => matikanDenganAman('SIGINT'));

server.listen(PORT, HOST, () => {
    console.log(`[WA Gateway] Server aktif di http://${HOST}:${PORT} (khusus localhost)`);
    console.log(`[WA Gateway] Proteksi Bearer token: ${GATEWAY_TOKEN ? 'AKTIF' : 'nonaktif (disarankan isi WA_GATEWAY_TOKEN di VPS)'}`);
    mulaiBaileys().catch((err) => console.error('[WA Gateway] Gagal inisialisasi Baileys:', err?.message || err));
});
