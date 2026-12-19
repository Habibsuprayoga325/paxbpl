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
const HOST = '127.0.0.1';
const PORT = Number(process.env.WA_GATEWAY_PORT || 3001);

let sock = null;
let isConnected = false;
let lastQr = null;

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
        return kirimJson(res, 200, {
            ok: true,
            connected: isConnected,
            waiting_qr: Boolean(lastQr),
            user: sock?.user?.id || null,
        });
    }

    if (req.method === 'POST' && req.url === '/send') {
        let body = '';
        req.on('data', (chunk) => {
            body += chunk;
            if (body.length > 32768) {
                req.destroy();
            }
        });
        req.on('end', async () => {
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
                        error: 'WhatsApp belum terhubung. Jalankan Hubungkan-WhatsApp.bat lalu scan QR sekali.',
                    });
                }

                const jid = `${nomor}@s.whatsapp.net`;
                const [cek] = await sock.onWhatsApp(jid).catch(() => [null]);
                const targetJid = cek?.jid || jid;

                await sock.sendMessage(targetJid, { text });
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

server.listen(PORT, HOST, () => {
    console.log(`[WA Gateway] Server aktif di http://${HOST}:${PORT} (khusus localhost)`);
    mulaiBaileys().catch((err) => console.error('[WA Gateway] Gagal inisialisasi Baileys:', err?.message || err));
});
