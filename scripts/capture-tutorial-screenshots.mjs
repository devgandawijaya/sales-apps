#!/usr/bin/env node
/**
 * Pengambil Screenshot Otomatis untuk 62 Langkah Tutorial (Modul 01–08).
 *
 * Menggunakan Chrome lokal melalui puppeteer-core (tanpa mengunduh Chromium baru).
 * Setiap gambar disimpan ke: docs/tutorial-ppt/screenshots/modul-0X-langkah-Y.png
 * dengan rasio 1366x810 (16:9.5, cocok presisi dengan bingkai PPTX 6.25 x 3.70 in)
 * serta menyorot area/elemen target dengan bingkai sorotan merah tipis yang rapi.
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');
const OUT_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'screenshots');

const BASE_URL = process.env.APP_URL || 'http://localhost:8080';
const LOGIN_EMAIL = process.env.DEMO_EMAIL || 'superadmin@enterprisesales.co.id';
const LOGIN_PASSWORD = process.env.DEMO_PASSWORD || 'Password2026!';

const CHROME_CANDIDATES = [
  process.env.CHROME_PATH,
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

function findBrowserExecutable() {
  for (const p of CHROME_CANDIDATES) {
    if (fs.existsSync(p)) return p;
  }
  throw new Error('Tidak ditemukan Chrome atau Edge pada sistem ini.');
}

/**
 * Definisi 62 tangkapan layar sesuai 8 modul di docs/tutorial-ppt/modules/modul-*.json.
 * - auth: false = layar publik (sebelum login), true = layar setelah login
 * - scrollToText: mencari heading/section berisi teks tertentu lalu scroll rapi ke posisi atas
 * - scrollY: fallback posisi scroll vertikal (px)
 * - highlightTexts / highlightSelectors: menandai elemen target dengan bingkai merah halus
 */
const SHOTS = [
  // ===================== MODUL 01: AKSES AKUN & PROFIL (9) =====================
  { file: 'modul-01-langkah-1.png', auth: false, url: '/', highlightTexts: ['Masuk ke Sistem', 'Daftar Perusahaan', 'Masuk'] },
  { file: 'modul-01-langkah-2.png', auth: false, url: '/register-tenant', scrollY: 0, highlightSelectors: ['input[name="company_name"]', 'input[name="subdomain"]'] },
  { file: 'modul-01-langkah-3.png', auth: false, url: '/register-tenant', scrollToText: 'Akun', scrollY: 420, highlightSelectors: ['input[name="admin_email"]', 'button[type="submit"]'] },
  { file: 'modul-01-langkah-4.png', auth: false, url: '/login', highlightSelectors: ['input[name="email"]', 'button[type="submit"]'] },
  { file: 'modul-01-langkah-5.png', auth: false, url: '/forgot-password', highlightSelectors: ['input[name="email"]', 'button[type="submit"]'] },
  { file: 'modul-01-langkah-6.png', auth: false, url: '/reset-password/demo-reset-token-tutorial?email=admin@perusahaan.co.id', highlightSelectors: ['input[name="password"]', 'button[type="submit"]'] },
  { file: 'modul-01-langkah-7.png', auth: true, url: '/profile', scrollY: 0, highlightSelectors: ['form button[type="submit"]'] },
  { file: 'modul-01-langkah-8.png', auth: true, url: '/profile', scrollToText: 'Token', scrollY: 520, highlightTexts: ['Token', 'Mobile', 'Buat Token'] },
  { file: 'modul-01-langkah-9.png', auth: true, url: '/dashboard', scrollSidebarBottom: true, highlightSelectors: ['form[action*="logout"] button', 'a[href*="logout"]'] },

  // ===================== MODUL 02: DASHBOARD EKSEKUTIF (6) =====================
  { file: 'modul-02-langkah-1.png', auth: true, url: '/dashboard', scrollY: 0, waitMs: 600 },
  { file: 'modul-02-langkah-2.png', auth: true, url: '/dashboard?period=this_year', scrollY: 0, waitMs: 600, highlightSelectors: ['select[name="branch_id"]', 'select[name="period"]'] },
  { file: 'modul-02-langkah-3.png', auth: true, url: '/dashboard', scrollToText: 'General Trade', scrollY: 160, waitMs: 600 },
  { file: 'modul-02-langkah-4.png', auth: true, url: '/dashboard', scrollToText: 'Tindakan Diperlukan', scrollY: 500, waitMs: 600 },
  { file: 'modul-02-langkah-5.png', auth: true, url: '/dashboard', scrollToSelector: 'canvas', scrollY: 880, waitMs: 900 },
  { file: 'modul-02-langkah-6.png', auth: true, url: '/dashboard', scrollToText: 'Pesanan Penjualan Terbaru', scrollY: 1380, waitMs: 600 },

  // ===================== MODUL 03: KATALOG, HARGA & RUTE (8) =====================
  { file: 'modul-03-langkah-1.png', auth: true, url: '/categories', scrollY: 0, highlightSelectors: ['form button[type="submit"]'] },
  { file: 'modul-03-langkah-2.png', auth: true, url: '/products/create', scrollY: 0, highlightSelectors: ['input[name="sku"]', 'input[name="barcode"]'] },
  { file: 'modul-03-langkah-3.png', auth: true, url: '/products/create', scrollToText: 'Satuan', scrollY: 560, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-03-langkah-4.png', auth: true, url: '/products', scrollY: 0, highlightTexts: ['Import', 'Bonus', 'Free Goods'] },
  { file: 'modul-03-langkah-5.png', auth: true, url: '/price-lists/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-03-langkah-6.png', auth: true, url: '/price-lists/1', scrollY: 0, highlightTexts: ['Duplikat', 'Clone', 'Setujui'] },
  { file: 'modul-03-langkah-7.png', auth: true, url: '/routes', scrollY: 0 },
  { file: 'modul-03-langkah-8.png', auth: true, url: '/routes', scrollToText: 'Kunjungan', scrollY: 480, highlightTexts: ['GPS', 'Kunjungan', 'Urutkan'] },

  // ===================== MODUL 04: PELANGGAN, KREDIT & MTA (6) =====================
  { file: 'modul-04-langkah-1.png', auth: true, url: '/customers', scrollY: 0, highlightSelectors: ['input[name="search"]', 'a[href*="/customers/create"]'] },
  { file: 'modul-04-langkah-2.png', auth: true, url: '/customers/create', scrollY: 0, highlightSelectors: ['input[name="name"]', 'select[name="channel_type"]'] },
  { file: 'modul-04-langkah-3.png', auth: true, url: '/customers/create', scrollToText: 'Kredit', scrollY: 520, highlightSelectors: ['input[name="credit_limit"]', 'button[type="submit"]'] },
  { file: 'modul-04-langkah-4.png', auth: true, url: '/customers/1', scrollY: 0 },
  { file: 'modul-04-langkah-5.png', auth: true, url: '/customers/1', scrollToText: 'Override', scrollY: 500, highlightTexts: ['Override', 'Plafon', 'Ajukan'] },
  { file: 'modul-04-langkah-6.png', auth: true, url: '/finance', scrollToText: 'Override', scrollY: 950, highlightTexts: ['Override', 'Setujui'] },

  // ===================== MODUL 05: PENJUALAN & DISTRIBUSI O2C (9) =====================
  { file: 'modul-05-langkah-1.png', auth: true, url: '/quotations/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-05-langkah-2.png', auth: true, url: '/quotations/1', scrollY: 0, highlightTexts: ['Konversi', 'Sales Order'] },
  { file: 'modul-05-langkah-3.png', auth: true, url: '/sales-orders/create', scrollY: 0, highlightSelectors: ['select[name="customer_id"]', 'button[type="submit"]'] },
  { file: 'modul-05-langkah-4.png', auth: true, url: '/sales-approvals', scrollY: 0, highlightTexts: ['Setujui', 'Tolak'] },
  { file: 'modul-05-langkah-5.png', auth: true, url: '/sales-orders', scrollY: 0, highlightTexts: ['Ekspor', 'CSV'] },
  { file: 'modul-05-langkah-6.png', auth: true, url: '/delivery-orders/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-05-langkah-7.png', auth: true, url: '/delivery-orders/1', scrollY: 0, highlightTexts: ['Cetak', 'Konfirmasi'] },
  { file: 'modul-05-langkah-8.png', auth: true, url: '/sales-returns/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-05-langkah-9.png', auth: true, url: '/sales-targets', scrollY: 0 },

  // ===================== MODUL 06: LOGISTIK & PERGUDANGAN WMS (9) =====================
  { file: 'modul-06-langkah-1.png', auth: true, url: '/warehouses', scrollY: 0 },
  { file: 'modul-06-langkah-2.png', auth: true, url: '/inventory', scrollY: 0, highlightTexts: ['Petakan Produk', 'Assign', 'Stok Awal'] },
  { file: 'modul-06-langkah-3.png', auth: true, url: '/inventory', scrollToSelector: 'table', scrollY: 320, highlightTexts: ['Reserved', 'Terkunci'] },
  { file: 'modul-06-langkah-4.png', auth: true, url: '/inventory/grn/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-06-langkah-5.png', auth: true, url: '/warehouse-transfers/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-06-langkah-6.png', auth: true, url: '/warehouse-transfers/1', scrollY: 0 },
  { file: 'modul-06-langkah-7.png', auth: true, url: '/stock-opname/1', scrollY: 0 },
  { file: 'modul-06-langkah-8.png', auth: true, url: '/inventory/ledger', scrollY: 0, highlightSelectors: ['input[name="date_from"]', 'a[href*="export"]'] },
  { file: 'modul-06-langkah-9.png', auth: true, url: '/inventory/expiry-alerts', scrollY: 0, highlightTexts: ['Karantina', 'BAD_STOCK'] },

  // ===================== MODUL 07: KEUANGAN & PIUTANG AR (8) =====================
  { file: 'modul-07-langkah-1.png', auth: true, url: '/finance/invoices/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-07-langkah-2.png', auth: true, url: '/finance/invoices/1', scrollY: 0, highlightTexts: ['Cetak', 'Void', 'Batal'] },
  { file: 'modul-07-langkah-3.png', auth: true, url: '/finance/payments/create', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-07-langkah-4.png', auth: true, url: '/finance', scrollToText: 'Giro', scrollY: 460, highlightTexts: ['Kliring', 'Cair', 'Giro'] },
  { file: 'modul-07-langkah-5.png', auth: true, url: '/finance', scrollToText: 'Pembayaran', scrollY: 720, highlightTexts: ['Tolak', 'Bounced', 'Gagal'] },
  { file: 'modul-07-langkah-6.png', auth: true, url: '/finance', scrollToText: 'Credit Note', scrollY: 1120, highlightTexts: ['Credit Note'] },
  { file: 'modul-07-langkah-7.png', auth: true, url: '/finance', scrollToText: 'Rebate', scrollY: 1520, highlightTexts: ['Rebate'] },
  { file: 'modul-07-langkah-8.png', auth: true, url: '/finance', scrollY: 0, highlightTexts: ['Aging', 'Ekspor', 'CSV'] },

  // ===================== MODUL 08: KEAMANAN, ORGANISASI & PLATFORM (7) =====================
  { file: 'modul-08-langkah-1.png', auth: true, url: '/tenant/settings', scrollY: 0, highlightSelectors: ['button[type="submit"]'] },
  { file: 'modul-08-langkah-2.png', auth: true, url: '/branches', scrollY: 0 },
  { file: 'modul-08-langkah-3.png', auth: true, url: '/users', scrollY: 0 },
  { file: 'modul-08-langkah-4.png', auth: true, url: '/roles/1', scrollY: 0 },
  { file: 'modul-08-langkah-5.png', auth: true, url: '/master-options', scrollY: 0 },
  { file: 'modul-08-langkah-6.png', auth: true, url: '/audit-logs', scrollY: 0 },
  { file: 'modul-08-langkah-7.png', auth: true, url: '/superadmin/dashboard', scrollY: 0 },
];

async function login(page) {
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2', timeout: 30000 });
  await page.waitForSelector('input[name="email"]', { timeout: 10000 });
  await page.type('input[name="email"]', LOGIN_EMAIL, { delay: 10 });
  await page.type('input[name="password"]', LOGIN_PASSWORD, { delay: 10 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }),
    page.click('button[type="submit"]'),
  ]);
  const currentUrl = page.url();
  if (currentUrl.includes('/login')) {
    throw new Error(`Login gagal ke ${BASE_URL}/login menggunakan ${LOGIN_EMAIL}`);
  }
  console.log(`[LOGIN OK] Masuk sebagai ${LOGIN_EMAIL} -> ${currentUrl}`);
}

async function applyScrollAndHighlights(page, shot) {
  await page.evaluate((cfg) => {
    // 1. Scroll sidebar jika diminta (misal tombol logout di bawah sidebar)
    if (cfg.scrollSidebarBottom) {
      const aside = document.querySelector('aside, nav');
      if (aside) aside.scrollTop = aside.scrollHeight;
    }

    // 2. Scroll ke selector / teks / Y tertentu
    let scrolled = false;
    if (cfg.scrollToSelector) {
      const el = document.querySelector(cfg.scrollToSelector);
      if (el) {
        const rect = el.getBoundingClientRect();
        window.scrollTo({ top: Math.max(0, window.scrollY + rect.top - 90), behavior: 'instant' });
        scrolled = true;
      }
    }
    if (!scrolled && cfg.scrollToText) {
      const needle = cfg.scrollToText.toLowerCase();
      const candidates = Array.from(document.querySelectorAll('h1, h2, h3, h4, section, div, th, label, button, a'));
      const found = candidates.find((el) => {
        const txt = (el.textContent || '').trim().toLowerCase();
        return txt.length > 0 && txt.length < 120 && txt.includes(needle);
      });
      if (found) {
        const rect = found.getBoundingClientRect();
        if (rect.height > 0 && rect.width > 0) {
          window.scrollTo({ top: Math.max(0, window.scrollY + rect.top - 90), behavior: 'instant' });
          scrolled = true;
        }
      }
    }
    if (!scrolled && typeof cfg.scrollY === 'number') {
      window.scrollTo({ top: cfg.scrollY, behavior: 'instant' });
    }

    // 3. Tambahkan bingkai sorotan merah tipis (visual cue) pada elemen target (maks 2 elemen)
    const marked = new Set();
    const markElement = (el) => {
      if (!el || marked.has(el) || marked.size >= 2) return;
      const r = el.getBoundingClientRect();
      if (r.width < 12 || r.height < 12) return;
      el.style.outline = '3px solid #DC2626';
      el.style.outlineOffset = '3px';
      el.style.boxShadow = '0 0 0 6px rgba(220, 38, 38, 0.20)';
      el.style.borderRadius = el.style.borderRadius || '6px';
      marked.add(el);
    };

    if (Array.isArray(cfg.highlightSelectors)) {
      for (const sel of cfg.highlightSelectors) {
        const el = document.querySelector(sel);
        if (el) markElement(el);
      }
    }
    if (Array.isArray(cfg.highlightTexts) && marked.size < 2) {
      const clickables = Array.from(document.querySelectorAll('a, button, h2, h3, summary, input, select'));
      for (const kw of cfg.highlightTexts) {
        const lower = kw.toLowerCase();
        const hit = clickables.find((el) => {
          const txt = (el.textContent || '').trim().toLowerCase();
          return txt.length > 0 && txt.length < 80 && txt.includes(lower);
        });
        if (hit) markElement(hit);
      }
    }
  }, shot);
}

async function main() {
  const executablePath = findBrowserExecutable();
  console.log(`Browser ditemukan: ${executablePath}`);
  fs.mkdirSync(OUT_DIR, { recursive: true });

  const browser = await puppeteer.launch({
    executablePath,
    headless: 'new',
    defaultViewport: { width: 1366, height: 810, deviceScaleFactor: 1.5 },
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
      '--disable-gpu',
      '--window-size=1366,810',
    ],
  });

  try {
    const page = await browser.newPage();
    page.setDefaultTimeout(25000);

    // 1. Ambil seluruh layar publik (auth: false) terlebih dahulu
    const publicShots = SHOTS.filter((s) => !s.auth);
    const authShots = SHOTS.filter((s) => s.auth);

    let okCount = 0;
    const errors = [];

    const captureOne = async (shot, idx, total) => {
      const targetUrl = `${BASE_URL}${shot.url}`;
      try {
        const resp = await page.goto(targetUrl, { waitUntil: 'networkidle2', timeout: 30000 });
        const status = resp ? resp.status() : 0;
        if (shot.waitMs) {
          await new Promise((r) => setTimeout(r, shot.waitMs));
        } else {
          await new Promise((r) => setTimeout(r, 250));
        }
        await applyScrollAndHighlights(page, shot);
        await new Promise((r) => setTimeout(r, 150));

        const outPath = path.join(OUT_DIR, shot.file);
        await page.screenshot({ path: outPath, type: 'png' });
        okCount++;
        console.log(`  [${String(idx).padStart(2, '0')}/${total}] OK (${status}) ${shot.file} <- ${shot.url}`);
      } catch (err) {
        errors.push({ file: shot.file, url: shot.url, error: err.message });
        console.error(`  [ERR] ${shot.file} (${shot.url}): ${err.message}`);
      }
    };

    let counter = 0;
    const total = SHOTS.length;

    console.log(`Mengambil ${publicShots.length} screenshot halaman publik...`);
    for (const shot of publicShots) {
      counter++;
      await captureOne(shot, counter, total);
    }

    // 2. Login dan ambil seluruh layar terautentikasi
    await login(page);

    console.log(`Mengambil ${authShots.length} screenshot halaman aplikasi terautentikasi...`);
    for (const shot of authShots) {
      counter++;
      await captureOne(shot, counter, total);
    }

    console.log(`\nRingkasan Capture: ${okCount}/${total} screenshot berhasil disimpan ke ${path.relative(ROOT_DIR, OUT_DIR)}`);
    if (errors.length > 0) {
      console.error(`Terdapat ${errors.length} error:`, errors);
      process.exitCode = 1;
    }
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error('Fatal error capture screenshot:', err);
  process.exit(1);
});
