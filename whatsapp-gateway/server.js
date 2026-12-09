import express from 'express';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import pino from 'pino';
import QRCode from 'qrcode';
import makeWASocket, {
    Browsers,
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from 'baileys';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = Number(process.env.WHATSAPP_GATEWAY_PORT || 3001);
const HOST = '127.0.0.1';
const LOCAL_SECRET = (process.env.WHATSAPP_LOCAL_SECRET || '').trim();
const EXPECTED_SENDER = normalizePhone(process.env.WHATSAPP_SENDER || '085710044423');
const AUTH_DIR = path.join(__dirname, 'auth_info');

const app = express();
app.use(express.json({ limit: '1mb' }));

let sock = null;
let starting = false;
let reconnectTimer = null;

const gatewayState = {
    status: 'connecting',
    connected: false,
    qrDataUrl: null,
    phone: null,
    name: null,
    expectedSender: EXPECTED_SENDER,
    senderMismatch: false,
    lastError: null,
    updatedAt: new Date().toISOString(),
};

function normalizePhone(raw) {
    const digits = String(raw || '').replace(/\D+/g, '');
    if (!digits) {
        return '';
    }
    if (digits.startsWith('0')) {
        return '62' + digits.slice(1);
    }
    if (digits.startsWith('8')) {
        return '62' + digits;
    }
    return digits;
}

function formatDisplayPhone(digits) {
    if (!digits) {
        return null;
    }
    return digits.startsWith('62') ? '0' + digits.slice(2) : digits;
}

function updateState(patch) {
    Object.assign(gatewayState, patch, {
        updatedAt: new Date().toISOString(),
    });
}

function scheduleReconnect(delayMs = 3000) {
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
    }
    reconnectTimer = setTimeout(() => {
        reconnectTimer = null;
        void startSocket();
    }, delayMs);
}

async function clearAuthDirectory() {
    try {
        if (fs.existsSync(AUTH_DIR)) {
            fs.rmSync(AUTH_DIR, { recursive: true, force: true });
        }
    } catch (err) {
        console.error('Failed clearing auth_info:', err.message);
    }
}

async function startSocket() {
    if (starting) {
        return;
    }
    starting = true;

    try {
        updateState({
            status: 'connecting',
            connected: false,
            lastError: null,
        });

        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
        let version;
        try {
            const latest = await fetchLatestBaileysVersion();
            version = latest.version;
        } catch {
            version = undefined;
        }

        const socketOptions = {
            auth: state,
            logger: pino({ level: 'silent' }),
            browser: Browsers.ubuntu('C-AJI Unit BK'),
            printQRInTerminal: false,
            syncFullHistory: false,
            markOnlineOnConnect: false,
            keepAliveIntervalMs: 25000,
            connectTimeoutMs: 60000,
            defaultQueryTimeoutMs: 60000,
            retryRequestDelayMs: 2000,
        };

        if (version) {
            socketOptions.version = version;
        }

        const currentSocket = makeWASocket(socketOptions);
        sock = currentSocket;

        currentSocket.ev.on('creds.update', saveCreds);

        currentSocket.ev.on('connection.update', async (update) => {
            if (sock !== currentSocket) {
                return;
            }

            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                try {
                    const dataUrl = await QRCode.toDataURL(qr, {
                        width: 280,
                        margin: 2,
                        color: {
                            dark: '#0f172a',
                            light: '#ffffff',
                        },
                    });
                    updateState({
                        status: 'qr',
                        connected: false,
                        qrDataUrl: dataUrl,
                        phone: null,
                        name: null,
                        senderMismatch: false,
                        lastError: null,
                    });
                } catch (qrErr) {
                    updateState({
                        lastError: 'Gagal membuat gambar QR: ' + qrErr.message,
                    });
                }
            }

            if (connection === 'open') {
                const rawJid = currentSocket.user?.id || '';
                const bareDigits = normalizePhone(rawJid.split(':')[0].split('@')[0]);
                const expectedTail = EXPECTED_SENDER.slice(-9);
                const mismatch = Boolean(expectedTail && bareDigits && !bareDigits.endsWith(expectedTail));

                updateState({
                    status: 'connected',
                    connected: true,
                    qrDataUrl: null,
                    phone: formatDisplayPhone(bareDigits),
                    name: currentSocket.user?.name || 'WhatsApp Unit BK',
                    senderMismatch: mismatch,
                    lastError: null,
                });
                console.log(`[WA Gateway] Connected as ${bareDigits} (${currentSocket.user?.name || ''})`);
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const reasonText = lastDisconnect?.error?.message || 'Koneksi terputus.';
                const loggedOut = statusCode === DisconnectReason.loggedOut || statusCode === 401;

                sock = null;
                updateState({
                    status: 'disconnected',
                    connected: false,
                    phone: null,
                    name: null,
                    senderMismatch: false,
                    lastError: loggedOut
                        ? 'Sesi tertaut ditolak server WhatsApp (401). Klik "Putuskan Sesi" jika ingin memutus dan scan QR baru.'
                        : reasonText,
                });

                // Never wipe auth_info automatically; session persists until /logout is explicitly triggered.
                scheduleReconnect(loggedOut ? 15000 : 3000);
            }
        });
    } catch (err) {
        updateState({
            status: 'disconnected',
            connected: false,
            lastError: err?.message || 'Gagal memulai layanan WhatsApp Web.',
        });
        scheduleReconnect(5000);
    } finally {
        starting = false;
    }
}

function authorizeRequest(req, res, next) {
    if (!LOCAL_SECRET) {
        return next();
    }
    const provided = String(req.header('x-local-secret') || '').trim();
    if (provided !== LOCAL_SECRET) {
        return res.status(401).json({ status: false, reason: 'Unauthorized local gateway secret.' });
    }
    return next();
}

app.use(authorizeRequest);

app.get('/status', (_req, res) => {
    res.json({
        ...gatewayState,
        expectedSenderDisplay: formatDisplayPhone(EXPECTED_SENDER),
    });
});

app.post('/send', async (req, res) => {
    const rawTarget = req.body?.target || req.body?.phone || '';
    const message = String(req.body?.message || '');
    const targetDigits = normalizePhone(rawTarget);

    if (!targetDigits) {
        return res.status(422).json({
            status: false,
            reason: 'Nomor tujuan tidak valid.',
        });
    }

    if (!message.trim()) {
        return res.status(422).json({
            status: false,
            reason: 'Isi pesan WhatsApp tidak boleh kosong.',
        });
    }

    if (!sock || !gatewayState.connected) {
        return res.status(503).json({
            status: false,
            reason: 'WhatsApp Unit BK (085710044423) belum terhubung. Silakan scan QR Code pada halaman Catat Jadwal terlebih dahulu.',
        });
    }

    try {
        let jid = `${targetDigits}@s.whatsapp.net`;
        try {
            const lookup = await sock.onWhatsApp(targetDigits);
            if (Array.isArray(lookup) && lookup.length > 0 && lookup[0]?.exists === false) {
                return res.status(422).json({
                    status: false,
                    reason: `Nomor ${rawTarget} tidak terdaftar di WhatsApp.`,
                });
            }
            if (Array.isArray(lookup) && lookup.length > 0 && lookup[0]?.jid) {
                jid = lookup[0].jid;
            }
        } catch {
            // Proceed with standard @s.whatsapp.net JID if lookup times out
        }

        const result = await sock.sendMessage(jid, { text: message });

        return res.json({
            status: true,
            id: result?.key?.id || null,
            target: targetDigits,
            sender: gatewayState.phone,
        });
    } catch (err) {
        console.error('[WA Gateway] /send failed:', err?.stack || err);
        return res.status(500).json({
            status: false,
            reason: 'Gagal mengirim pesan WhatsApp: ' + (err?.message || 'Kesalahan tidak diketahui'),
        });
    }
});

app.post('/logout', async (_req, res) => {
    try {
        if (sock) {
            try {
                await sock.logout();
            } catch {
                // Ignore if already disconnected
            }
            sock = null;
        }
        await clearAuthDirectory();
        updateState({
            status: 'connecting',
            connected: false,
            qrDataUrl: null,
            phone: null,
            name: null,
            senderMismatch: false,
            lastError: null,
        });
        scheduleReconnect(500);

        return res.json({ status: true });
    } catch (err) {
        return res.status(500).json({
            status: false,
            reason: err?.message || 'Gagal memutuskan sesi.',
        });
    }
});

app.listen(PORT, HOST, () => {
    console.log(`[WA Gateway] Listening on http://${HOST}:${PORT}`);
    void startSocket();
});
