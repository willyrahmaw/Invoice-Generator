import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';
import puppeteer from 'puppeteer-core';

const args = process.argv.slice(2);
const getArg = (name, fallback = null) => {
    const prefix = `--${name}=`;
    const found = args.find((a) => a.startsWith(prefix));
    return found ? found.slice(prefix.length) : fallback;
};
const hasFlag = (name) => args.includes(`--${name}`);

const BASE_URL = (getArg('base-url', process.env.SCREENSHOT_BASE_URL || 'http://127.0.0.1:8010')).replace(/\/+$/, '');
const OUT_DIR = path.resolve(process.cwd(), getArg('out', 'screenshots'));
const INCLUDE_MOBILE = hasFlag('mobile');

const OWNER_EMAIL = getArg('owner-email', process.env.SCREENSHOT_OWNER_EMAIL || 'budi@kopisenja.id');
const OWNER_PASS = getArg('owner-password', process.env.SCREENSHOT_OWNER_PASSWORD || 'password');
const ADMIN_EMAIL = getArg('admin-email', process.env.SCREENSHOT_ADMIN_EMAIL || 'admin@invoiceku.test');
const ADMIN_PASS = getArg('admin-password', process.env.SCREENSHOT_ADMIN_PASSWORD || 'password');

function temukanBrowser() {
    const kandidat = [
        process.env.CHROME_PATH,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    ].filter(Boolean);

    for (const p of kandidat) {
        if (fs.existsSync(p)) {
            return p;
        }
    }

    throw new Error('Browser Chrome/Edge tidak ditemukan. Set env CHROME_PATH ke lokasi executable browser.');
}

async function serverAktif(url) {
    try {
        const res = await fetch(url, { redirect: 'manual' });
        return res.status > 0;
    } catch {
        return false;
    }
}

async function mulaiServerJikaPerlu(baseUrl) {
    if (await serverAktif(baseUrl)) {
        return null;
    }

    const parsed = new URL(baseUrl);
    const host = parsed.hostname || '127.0.0.1';
    const port = parsed.port || '8010';

    console.log(`Menjalankan php artisan serve di ${host}:${port}...`);
    const child = spawn('php', ['artisan', 'serve', `--host=${host}`, `--port=${port}`], {
        stdio: 'ignore',
        detached: false,
    });

    for (let i = 0; i < 30; i++) {
        await new Promise((r) => setTimeout(r, 500));
        if (await serverAktif(baseUrl)) {
            return child;
        }
    }

    child.kill();
    throw new Error(`Gagal menyalakan server Laravel di ${baseUrl}`);
}

function ambilDataDinamisDb() {
    try {
        const phpCode = `
            $klienId = App\\Models\\Klien::value('id');
            $invToken = App\\Models\\Invoice::where('publik_aktif', true)->whereNotNull('token_publik')->value('token_publik');
            $penToken = App\\Models\\Penawaran::where('publik_aktif', true)->whereNotNull('token_publik')->value('token_publik');
            echo json_encode([
                'klien_id' => $klienId,
                'invoice_token' => $invToken,
                'penawaran_token' => $penToken,
            ]);
        `;
        const out = execFileSync('php', ['artisan', 'tinker', `--execute=${phpCode.replace(/\s+/g, ' ').trim()}`], {
            encoding: 'utf8',
        });
        const match = out.match(/\{.*\}/);
        return match ? JSON.parse(match[0]) : {};
    } catch {
        return {};
    }
}

async function loginAkun(page, email, password) {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2', timeout: 30000 });
    await page.waitForSelector('input[type="email"]', { timeout: 10000 });

    await page.evaluate(() => {
        const emailEl = document.querySelector('input[type="email"]');
        const passEl = document.querySelector('input[type="password"]');
        if (emailEl) emailEl.value = '';
        if (passEl) passEl.value = '';
    });

    await page.type('input[type="email"]', email, { delay: 10 });
    await page.type('input[type="password"]', password, { delay: 10 });

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }).catch(() => {}),
        page.click('button[type="submit"]'),
    ]);

    await new Promise((r) => setTimeout(r, 800));
    if (page.url().includes('/login')) {
        throw new Error(`Login gagal untuk akun ${email}. Pastikan seeder sudah dijalankan atau gunakan --owner-email / --admin-email.`);
    }
}

async function logoutAkun(page) {
    await page.evaluate(async () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        await fetch('/logout', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'text/html',
            },
        });
    });
    await new Promise((r) => setTimeout(r, 400));
}

async function tangkapLayar(page, folder, nama, urlPath) {
    const target = `${BASE_URL}${urlPath}`;
    try {
        await page.goto(target, { waitUntil: 'networkidle2', timeout: 30000 });
        await new Promise((r) => setTimeout(r, 600));

        const outPath = path.join(OUT_DIR, folder, `${nama}.png`);
        await page.screenshot({ path: outPath, fullPage: true });
        console.log(`[OK] ${folder}/${nama}.png -> ${urlPath}`);
        return true;
    } catch (err) {
        console.error(`[GAGAL] ${folder}/${nama}.png (${urlPath}): ${err.message}`);
        return false;
    }
}

async function jalankan() {
    const browserPath = temukanBrowser();
    const serverProc = await mulaiServerJikaPerlu(BASE_URL);
    const dinamis = ambilDataDinamisDb();

    fs.mkdirSync(path.join(OUT_DIR, 'desktop'), { recursive: true });
    if (INCLUDE_MOBILE) {
        fs.mkdirSync(path.join(OUT_DIR, 'mobile'), { recursive: true });
    }

    const browser = await puppeteer.launch({
        executablePath: browserPath,
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox'],
    });

    try {
        const viewports = [{ name: 'desktop', width: 1440, height: 900 }];
        if (INCLUDE_MOBILE) {
            viewports.push({ name: 'mobile', width: 390, height: 844 });
        }

        const ruteTamu = [
            ['01-login', '/login'],
            ['02-daftar', '/daftar'],
            ['03-lupa-password', '/lupa-password'],
        ];
        if (dinamis.invoice_token) {
            ruteTamu.push(['18-publik-invoice', `/i/${dinamis.invoice_token}`]);
        }
        if (dinamis.penawaran_token) {
            ruteTamu.push(['19-publik-penawaran', `/q/${dinamis.penawaran_token}`]);
        }

        const rutePemilik = [
            ['04-dashboard', '/dashboard'],
            ['05-invoice-daftar', '/invoice'],
            ['06-invoice-buat', '/invoice/buat'],
            ['07-invoice-berulang', '/invoice/berulang'],
            ['08-penawaran-daftar', '/penawaran'],
            ['09-penawaran-buat', '/penawaran/buat'],
            ['10-surat-jalan-daftar', '/surat-jalan'],
            ['11-surat-jalan-buat', '/surat-jalan/buat'],
            ['12-pengeluaran', '/pengeluaran'],
            ['13-produk', '/produk'],
            ['14-klien', '/klien'],
            ['16-pengaturan-usaha', '/pengaturan/usaha'],
            ['17-pengaturan-akun', '/pengaturan/akun'],
        ];
        if (dinamis.klien_id) {
            rutePemilik.splice(11, 0, ['15-klien-detail', `/klien/${dinamis.klien_id}`]);
        }

        const ruteAdmin = [
            ['20-admin-panel', '/admin'],
            ['21-admin-audit', '/admin/audit'],
            ['22-admin-sistem', '/admin/sistem'],
            ['23-admin-visitor', '/admin/visitor'],
            ['24-admin-ban-ip', '/admin/ban-ip'],
            ['25-admin-pengaturan-website', '/admin/pengaturan-website'],
        ];

        for (const vp of viewports) {
            const context = await browser.createBrowserContext();
            const page = await context.newPage();
            await page.setViewport({ width: vp.width, height: vp.height, deviceScaleFactor: 1 });

            console.log(`\n=== Mengambil screenshot (${vp.name} ${vp.width}x${vp.height}) ===`);

            // 1. Halaman Tamu & Publik
            for (const [nama, rute] of ruteTamu) {
                await tangkapLayar(page, vp.name, nama, rute);
            }

            // 2. Halaman Pemilik Usaha
            try {
                await loginAkun(page, OWNER_EMAIL, OWNER_PASS);
                for (const [nama, rute] of rutePemilik) {
                    await tangkapLayar(page, vp.name, nama, rute);
                }
                await logoutAkun(page);
            } catch (err) {
                console.warn(`[LEWATI PEMILIK] ${err.message}`);
            }

            // 3. Halaman Super Admin
            try {
                await loginAkun(page, ADMIN_EMAIL, ADMIN_PASS);
                for (const [nama, rute] of ruteAdmin) {
                    await tangkapLayar(page, vp.name, nama, rute);
                }
                await logoutAkun(page);
            } catch (err) {
                console.warn(`[LEWATI ADMIN] ${err.message}`);
            }

            await context.close();
        }

        console.log(`\nSelesai! Semua screenshot tersimpan di: ${OUT_DIR}`);
    } finally {
        await browser.close();
        if (serverProc) {
            serverProc.kill();
        }
    }
}

jalankan().catch((err) => {
    console.error(err);
    process.exit(1);
});
