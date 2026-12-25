import crypto from 'node:crypto';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import makeWASocket, {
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
        browser: ['Dashboard PA x BPL', 'Chrome', '1.0.0'],
        syncFullHistory: false,
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            lastQr = qr;
            console.log('\n==============================================================');
            console.log(' SCAN QR WHATSAPP (Buka WhatsApp HP -> Perangkat Tertaut):');
            console.log('==============================================================');
            try {
                console.log(await QRCode.toString(qr, { type: 'terminal', small: true }));
            } catch {
                console.log('QR string:', qr);
            }
        }

        if (connection === 'open') {
            isConnected = true;
            lastQr = null;
            console.log(`[WA Gateway] TERHUBUNG sebagai ${sock.user?.id || 'WhatsApp'}. Siap mengirim notifikasi otomatis!`);
        } else if (connection === 'close') {
            isConnected = false;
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
    });
    res.end(payload);
}

const server = http.createServer((req, res) => {
    if (req.method === 'GET' && req.url === '/status') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

        return kirimJson(res, 200, {
            ok: true,
            connected: isConnected,
            waiting_qr: Boolean(lastQr),
            user: sock?.user?.id || null,
        });
    }

    if (req.method === 'POST' && req.url === '/send') {
        if (!tokenValid(req)) {
            return kirimJson(res, 401, { ok: false, error: 'Token otorisasi tidak valid.' });
        }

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
            } catch (err) {
                console.error('[WA Gateway] Gagal kirim:', err?.message || err);
                return kirimJson(res, 500, { ok: false, error: err?.message || 'Gagal mengirim pesan WhatsApp.' });
            }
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
