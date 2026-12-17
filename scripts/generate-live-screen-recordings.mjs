#!/usr/bin/env node
/**
 * Generator Live Screen-Recording Aplikasi per Modul (.mp4 HD 1280x720) + Narasi Bahasa Indonesia.
 *
 * Merekam interaksi NYATA pada aplikasi live (http://localhost:8080) menggunakan Chrome DevTools
 * Protocol (Page.startScreencast) yang dipompa ke ffmpeg pada framerate tetap 12 FPS,
 * dilengkapi:
 *   - Kursor animasi nyata yang bergerak ke tombol/input/tab tujuan + efek riak klik merah
 *   - Pengetikan langsung (character-by-character), filter real-time, scroll halus & buka modal
 *   - HUD Subtitle sinematik di bagian bawah + branding phoebe.com
 *   - Narasi suara AI Bahasa Indonesia natural (id-ID-GadisNeural) termasuk kredit "Video ini dibuat oleh phoebe.com."
 *   - Output terpecah 1 file .mp4 per modul (Modul 01 s/d Modul 08) di docs/tutorial-ppt/videos-live/
 *
 * Penggunaan:
 *   node scripts/generate-live-screen-recordings.mjs               (semua 8 modul)
 *   node scripts/generate-live-screen-recordings.mjs --only=01     (modul tertentu)
 */

import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { spawn, spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';
import ffmpegPath from 'ffmpeg-static';
import { MsEdgeTTS, OUTPUT_FORMAT } from 'msedge-tts';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');

const BASE_URL = process.env.APP_URL || 'http://localhost:8080';
const LOGIN_EMAIL = process.env.DEMO_EMAIL || 'superadmin@enterprisesales.co.id';
const LOGIN_PASSWORD = process.env.DEMO_PASSWORD || 'Password2026!';
const TTS_VOICE = process.env.TTS_VOICE || 'id-ID-GadisNeural';
const FPS = 12;

const MODULES_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'modules');
const OUT_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'videos-live');
const CACHE_AUDIO_DIR = path.join(OUT_DIR, '.cache', 'audio');
const CACHE_SEG_DIR = path.join(OUT_DIR, '.cache', 'segments');

const CHROME_CANDIDATES = [
  process.env.CHROME_PATH,
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

function findBrowser() {
  for (const p of CHROME_CANDIDATES) {
    if (fs.existsSync(p)) return p;
  }
  throw new Error('Browser Chrome/Edge tidak ditemukan.');
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function sanitizeSpeech(text) {
  return String(text || '')
    .replace(/→|->/g, ', lalu ')
    .replace(/\bs\/d\b/gi, 'sampai dengan')
    .replace(/&/g, ' dan ')
    .replace(/</g, ' kurang dari ')
    .replace(/>/g, ' lebih dari ')
    .replace(/["']/g, ' ')
    .replace(/Rp\s*/g, 'Rupiah ')
    .replace(/\|/g, ', ')
    .replace(/\((?:\/[a-z0-9\-_{}\/?=&]+)\)/gi, '')
    .replace(/\s+/g, ' ')
    .trim();
}

/**
 * Skenario aksi live browser (non-destruktif) untuk setiap langkah di 8 modul.
 * Setiap skenario menjalankan navigasi nyata, gerakan kursor, pengetikan demo,
 * highlight elemen, scroll halus, atau pembukaan dropdown/tab/modal!
 */
const LIVE_SCENARIOS = {
  // ===================== MODUL 01: AKSES AKUN & PROFIL =====================
  '01-1': {
    auth: false,
    url: '/',
    actions: [
      { type: 'hoverText', text: 'Masuk', highlight: true },
      { type: 'scroll', y: 420, ms: 1600 },
      { type: 'scroll', y: 0, ms: 1200 },
      { type: 'hoverText', text: 'Daftar', highlight: true },
    ],
  },
  '01-2': {
    auth: false,
    url: '/register-tenant',
    actions: [
      { type: 'type', selector: 'input[name="company_name"]', value: 'PT Sumber Pangan Nusantara' },
      { type: 'type', selector: 'input[name="subdomain"]', value: 'sumber-pangan' },
      { type: 'type', selector: 'input[name="city"]', value: 'Jakarta Pusat' },
    ],
  },
  '01-3': {
    auth: false,
    url: '/register-tenant',
    actions: [
      { type: 'scroll', y: 420, ms: 1000 },
      { type: 'type', selector: 'input[name="admin_name"]', value: 'Budi Santoso' },
      { type: 'type', selector: 'input[name="admin_email"]', value: 'owner@sumberpangan.co.id' },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '01-4': {
    auth: false,
    url: '/login',
    actions: [
      { type: 'type', selector: 'input[name="email"]', value: 'sales@perusahaan.co.id' },
      { type: 'type', selector: 'input[name="password"]', value: 'Password2026!' },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '01-5': {
    auth: false,
    url: '/forgot-password',
    actions: [
      { type: 'type', selector: 'input[name="email"]', value: 'sales@perusahaan.co.id' },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '01-6': {
    auth: false,
    url: '/reset-password/demo-reset-token-live?email=sales@perusahaan.co.id',
    actions: [
      { type: 'type', selector: 'input[name="password"]', value: 'SandiBaru2026!' },
      { type: 'type', selector: 'input[name="password_confirmation"]', value: 'SandiBaru2026!' },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '01-7': {
    auth: true,
    url: '/profile',
    actions: [
      { type: 'hover', selector: 'input[name="name"]', highlight: true },
      { type: 'scroll', y: 260, ms: 1200 },
      { type: 'hover', selector: 'input[name="current_password"]', highlight: true },
    ],
  },
  '01-8': {
    auth: true,
    url: '/profile',
    actions: [
      { type: 'scrollToText', text: 'Token' },
      { type: 'type', selector: 'input[name="device_name"]', value: 'Samsung A55 Salesman' },
      { type: 'hoverText', text: 'Token', highlight: true },
    ],
  },
  '01-9': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'scrollSidebarBottom' },
      { type: 'hover', selector: 'form[action*="logout"] button', highlight: true },
    ],
  },

  // ===================== MODUL 02: DASHBOARD EKSEKUTIF =====================
  '02-1': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'hoverText', text: 'Ringkasan', highlight: true },
      { type: 'scroll', y: 180, ms: 1400 },
      { type: 'scroll', y: 0, ms: 1000 },
    ],
  },
  '02-2': {
    auth: true,
    url: '/dashboard?period=this_year',
    actions: [
      { type: 'hover', selector: 'select[name="branch_id"]', highlight: true },
      { type: 'hover', selector: 'select[name="period"]', highlight: true },
      { type: 'hover', selector: 'form button[type="submit"]', highlight: true },
    ],
  },
  '02-3': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'scrollToText', text: 'General Trade' },
      { type: 'hoverText', text: 'General Trade', highlight: true },
      { type: 'hoverText', text: 'Modern Trade', highlight: true },
    ],
  },
  '02-4': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'scrollToText', text: 'Tindakan Diperlukan' },
      { type: 'hoverText', text: 'Tindakan Diperlukan', highlight: true },
      { type: 'scroll', y: 620, ms: 1400 },
    ],
  },
  '02-5': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'scrollToSelector', selector: 'canvas' },
      { type: 'hover', selector: 'canvas', highlight: true },
      { type: 'scroll', y: 1120, ms: 1600 },
    ],
  },
  '02-6': {
    auth: true,
    url: '/dashboard',
    actions: [
      { type: 'scrollToText', text: 'Aksi Cepat' },
      { type: 'hoverText', text: 'Buat Sales Order', highlight: true },
      { type: 'scrollToText', text: 'Pesanan Penjualan Terbaru' },
    ],
  },

  // ===================== MODUL 03: KATALOG, HARGA & RUTE =====================
  '03-1': {
    auth: true,
    url: '/categories',
    actions: [
      { type: 'type', selector: 'input[name="name"]', value: 'Minuman Kemasan' },
      { type: 'hover', selector: 'form button[type="submit"]', highlight: true },
      { type: 'scroll', y: 360, ms: 1200 },
    ],
  },
  '03-2': {
    auth: true,
    url: '/products/create',
    actions: [
      { type: 'hover', selector: 'input[name="sku"]', highlight: true },
      { type: 'hover', selector: 'input[name="barcode"]', highlight: true },
      { type: 'type', selector: 'input[name="name"]', value: 'Susu UHT Cokelat 250ml' },
    ],
  },
  '03-3': {
    auth: true,
    url: '/products/create',
    actions: [
      { type: 'scroll', y: 560, ms: 1200 },
      { type: 'hoverText', text: 'Satuan', highlight: true },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '03-4': {
    auth: true,
    url: '/products',
    actions: [
      { type: 'type', selector: 'input[name="search"]', value: 'Susu' },
      { type: 'hoverText', text: 'Import', highlight: true },
      { type: 'scroll', y: 400, ms: 1400 },
    ],
  },
  '03-5': {
    auth: true,
    url: '/price-lists/create',
    actions: [
      { type: 'type', selector: 'input[name="name"]', value: 'Harga Modern Trade Q4 2026' },
      { type: 'hover', selector: 'select[name="channel"]', highlight: true },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '03-6': {
    auth: true,
    url: '/price-lists/1',
    actions: [
      { type: 'hoverText', text: 'Duplikat', highlight: true },
      { type: 'scroll', y: 420, ms: 1500 },
      { type: 'scroll', y: 0, ms: 1000 },
    ],
  },
  '03-7': {
    auth: true,
    url: '/routes',
    actions: [
      { type: 'hoverText', text: 'Rute', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '03-8': {
    auth: true,
    url: '/routes',
    actions: [
      { type: 'scrollToText', text: 'Kunjungan' },
      { type: 'hoverText', text: 'GPS', highlight: true },
      { type: 'scroll', y: 780, ms: 1400 },
    ],
  },

  // ===================== MODUL 04: PELANGGAN, KREDIT & MTA =====================
  '04-1': {
    auth: true,
    url: '/customers',
    actions: [
      { type: 'type', selector: 'input[name="search"]', value: 'Toko' },
      { type: 'scroll', y: 340, ms: 1400 },
      { type: 'scroll', y: 0, ms: 900 },
      { type: 'hover', selector: 'a[href*="/customers/create"]', highlight: true },
    ],
  },
  '04-2': {
    auth: true,
    url: '/customers/create',
    actions: [
      { type: 'type', selector: 'input[name="name"]', value: 'Supermarket Makmur Jaya' },
      { type: 'hover', selector: 'select[name="channel"]', highlight: true },
      { type: 'scroll', y: 320, ms: 1100 },
    ],
  },
  '04-3': {
    auth: true,
    url: '/customers/create',
    actions: [
      { type: 'scroll', y: 560, ms: 1200 },
      { type: 'hover', selector: 'input[name="credit_limit"]', highlight: true },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '04-4': {
    auth: true,
    url: '/customers/1',
    actions: [
      { type: 'scroll', y: 340, ms: 1400 },
      { type: 'scroll', y: 680, ms: 1400 },
    ],
  },
  '04-5': {
    auth: true,
    url: '/customers/1',
    actions: [
      { type: 'scrollToText', text: 'Override' },
      { type: 'hoverText', text: 'Override', highlight: true },
      { type: 'type', selector: 'input[name="reason"]', value: 'Lonjakan pesanan promo akhir bulan' },
    ],
  },
  '04-6': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scrollToText', text: 'Override' },
      { type: 'hoverText', text: 'Override', highlight: true },
      { type: 'scroll', y: 1250, ms: 1200 },
    ],
  },

  // ===================== MODUL 05: PENJUALAN & DISTRIBUSI O2C =====================
  '05-1': {
    auth: true,
    url: '/quotations/create',
    actions: [
      { type: 'hover', selector: 'select[name="customer_id"]', highlight: true },
      { type: 'scroll', y: 380, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '05-2': {
    auth: true,
    url: '/quotations/1',
    actions: [
      { type: 'hoverText', text: 'Konversi', highlight: true },
      { type: 'scroll', y: 320, ms: 1400 },
    ],
  },
  '05-3': {
    auth: true,
    url: '/sales-orders/create',
    actions: [
      { type: 'hover', selector: 'select[name="customer_id"]', highlight: true },
      { type: 'hover', selector: 'select[name="order_type"]', highlight: true },
      { type: 'scroll', y: 420, ms: 1400 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '05-4': {
    auth: true,
    url: '/sales-approvals',
    actions: [
      { type: 'hoverText', text: 'Setujui', highlight: true },
      { type: 'scroll', y: 340, ms: 1400 },
    ],
  },
  '05-5': {
    auth: true,
    url: '/sales-orders',
    actions: [
      { type: 'hoverText', text: 'Ekspor', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '05-6': {
    auth: true,
    url: '/delivery-orders/create',
    actions: [
      { type: 'hover', selector: 'select[name="sales_order_id"]', highlight: true },
      { type: 'scroll', y: 360, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '05-7': {
    auth: true,
    url: '/delivery-orders/1',
    actions: [
      { type: 'hoverText', text: 'Cetak', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '05-8': {
    auth: true,
    url: '/sales-returns/create',
    actions: [
      { type: 'hover', selector: 'select[name="sales_order_id"]', highlight: true },
      { type: 'scroll', y: 360, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '05-9': {
    auth: true,
    url: '/sales-targets',
    actions: [
      { type: 'scroll', y: 360, ms: 1400 },
      { type: 'scroll', y: 0, ms: 1000 },
    ],
  },

  // ===================== MODUL 06: LOGISTIK & PERGUDANGAN WMS =====================
  '06-1': {
    auth: true,
    url: '/warehouses',
    actions: [
      { type: 'hoverText', text: 'Tambah', highlight: true },
      { type: 'scroll', y: 360, ms: 1400 },
    ],
  },
  '06-2': {
    auth: true,
    url: '/inventory',
    actions: [
      { type: 'hoverText', text: 'Petakan', highlight: true },
      { type: 'scroll', y: 320, ms: 1300 },
    ],
  },
  '06-3': {
    auth: true,
    url: '/inventory',
    actions: [
      { type: 'scrollToSelector', selector: 'table' },
      { type: 'hoverText', text: 'Reserved', highlight: true },
      { type: 'scroll', y: 520, ms: 1300 },
    ],
  },
  '06-4': {
    auth: true,
    url: '/inventory/grn/create',
    actions: [
      { type: 'type', selector: 'input[name="supplier_name"]', value: 'PT Principal Pangan Utama' },
      { type: 'scroll', y: 360, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '06-5': {
    auth: true,
    url: '/warehouse-transfers/create',
    actions: [
      { type: 'hover', selector: 'select[name="source_warehouse_id"]', highlight: true },
      { type: 'scroll', y: 340, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '06-6': {
    auth: true,
    url: '/warehouse-transfers/1',
    actions: [
      { type: 'scroll', y: 380, ms: 1400 },
      { type: 'scroll', y: 0, ms: 1000 },
    ],
  },
  '06-7': {
    auth: true,
    url: '/stock-opname/1',
    actions: [
      { type: 'scroll', y: 360, ms: 1400 },
      { type: 'scroll', y: 700, ms: 1200 },
    ],
  },
  '06-8': {
    auth: true,
    url: '/inventory/ledger',
    actions: [
      { type: 'hover', selector: 'input[name="date_from"]', highlight: true },
      { type: 'hover', selector: 'a[href*="export"]', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '06-9': {
    auth: true,
    url: '/inventory/expiry-alerts',
    actions: [
      { type: 'hoverText', text: 'Karantina', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },

  // ===================== MODUL 07: KEUANGAN & PIUTANG AR =====================
  '07-1': {
    auth: true,
    url: '/finance/invoices/create',
    actions: [
      { type: 'hover', selector: 'select[name="sales_order_id"]', highlight: true },
      { type: 'scroll', y: 340, ms: 1300 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '07-2': {
    auth: true,
    url: '/finance/invoices/1',
    actions: [
      { type: 'hoverText', text: 'Cetak', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '07-3': {
    auth: true,
    url: '/finance/payments/create',
    actions: [
      { type: 'hover', selector: 'select[name="customer_id"]', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '07-4': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scrollToText', text: 'Giro' },
      { type: 'hoverText', text: 'Giro', highlight: true },
    ],
  },
  '07-5': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scrollToText', text: 'Pembayaran' },
      { type: 'hoverText', text: 'Tolak', highlight: true },
      { type: 'scroll', y: 820, ms: 1200 },
    ],
  },
  '07-6': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scrollToText', text: 'Credit Note' },
      { type: 'hoverText', text: 'Credit Note', highlight: true },
    ],
  },
  '07-7': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scrollToText', text: 'Rebate' },
      { type: 'hoverText', text: 'Rebate', highlight: true },
    ],
  },
  '07-8': {
    auth: true,
    url: '/finance',
    actions: [
      { type: 'scroll', y: 0, ms: 800 },
      { type: 'hoverText', text: 'Aging', highlight: true },
      { type: 'hoverText', text: 'Ekspor', highlight: true },
    ],
  },

  // ===================== MODUL 08: KEAMANAN, ORGANISASI & PLATFORM =====================
  '08-1': {
    auth: true,
    url: '/tenant/settings',
    actions: [
      { type: 'hover', selector: 'input[name="name"]', highlight: true },
      { type: 'scroll', y: 360, ms: 1400 },
      { type: 'hover', selector: 'button[type="submit"]', highlight: true },
    ],
  },
  '08-2': {
    auth: true,
    url: '/branches',
    actions: [
      { type: 'hoverText', text: 'Cabang', highlight: true },
      { type: 'scroll', y: 360, ms: 1300 },
    ],
  },
  '08-3': {
    auth: true,
    url: '/users',
    actions: [
      { type: 'hoverText', text: 'Tambah', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '08-4': {
    auth: true,
    url: '/roles/1',
    actions: [
      { type: 'scroll', y: 360, ms: 1400 },
      { type: 'scroll', y: 740, ms: 1400 },
    ],
  },
  '08-5': {
    auth: true,
    url: '/master-options',
    actions: [
      { type: 'scroll', y: 380, ms: 1400 },
      { type: 'scroll', y: 0, ms: 1000 },
    ],
  },
  '08-6': {
    auth: true,
    url: '/audit-logs',
    actions: [
      { type: 'hover', selector: 'input[name="search"]', highlight: true },
      { type: 'scroll', y: 380, ms: 1400 },
    ],
  },
  '08-7': {
    auth: true,
    url: '/superadmin/dashboard',
    actions: [
      { type: 'scroll', y: 380, ms: 1400 },
      { type: 'navigate', url: '/tutorials' },
      { type: 'hoverText', text: 'Sinkronisasi', highlight: true },
    ],
  },
};

function buildLiveNarration(mod, sceneKind, step = null, isLast = false) {
  if (sceneKind === 'intro') {
    return sanitizeSpeech(
      `Halo, selamat datang di demo langsung aplikasi Enterprise Sales and Distribution. ` +
        `Video ini dibuat oleh phoebe.com. ` +
        `Kali ini kita mempraktikkan langsung ${mod.module_name}, meliputi ${mod.guide_title}. ` +
        `Mari kita simak tampilan langsungnya di layar.`
    );
  }

  let text =
    `Langkah ${step.step_no}: ${step.title}. ` +
    `Kita buka layar ${step.screen_name}. ` +
    `${step.instruction.action} ` +
    `Hasilnya, ${step.instruction.system_response}`;

  if (isLast) {
    text += ` Demikian demo langsung ${mod.module_name}. Video ini dibuat oleh phoebe.com. Terima kasih telah menonton!`;
  }
  return sanitizeSpeech(text);
}

async function generateTtsMp3(text, outPath) {
  if (fs.existsSync(outPath) && fs.statSync(outPath).size > 1024) {
    return outPath;
  }

  let lastErr;
  for (let attempt = 1; attempt <= 4; attempt++) {
    const tts = new MsEdgeTTS({ connectionTimeoutMs: 15000, synthesisTimeoutMs: 60000 });
    try {
      await tts.setMetadata(TTS_VOICE, OUTPUT_FORMAT.AUDIO_24KHZ_48KBITRATE_MONO_MP3);
      const { audioStream } = tts.toStream(text);
      const chunks = [];
      await new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('Timeout menerima stream audio TTS (60s)')), 60000);
        audioStream.on('data', (c) => chunks.push(c));
        audioStream.on('end', () => { clearTimeout(timer); resolve(); });
        audioStream.on('error', (e) => { clearTimeout(timer); reject(e); });
      });
      const buf = Buffer.concat(chunks);
      if (buf.length < 512) throw new Error('Audio stream kosong');
      fs.writeFileSync(outPath, buf);
      return outPath;
    } catch (err) {
      lastErr = err;
      await sleep(800 * attempt);
    } finally {
      try { tts.close(); } catch {}
    }
  }
  throw new Error(`TTS gagal: ${lastErr?.message || lastErr}`);
}

function probeDuration(mediaPath) {
  const res = spawnSync(ffmpegPath, ['-i', mediaPath], { encoding: 'utf8' });
  const m = (res.stderr || '').match(/Duration:\s*(\d+):(\d+):(\d+\.\d+)/);
  if (!m) throw new Error(`Tidak bisa membaca durasi: ${mediaPath}`);
  return parseInt(m[1], 10) * 3600 + parseInt(m[2], 10) * 60 + parseFloat(m[3]);
}

/**
 * Injeksi kursor animasi + HUD subtitle sinematik + helper aksi interaktif ke halaman live.
 */
async function injectDemoOverlay(page, badgeText, titleText, subtitleText, accentHex, pct) {
  await page.evaluate(({ badge, title, subtitle, accent, progress }) => {
    const old = document.getElementById('phoebe-demo-root');
    if (old) old.remove();

    const root = document.createElement('div');
    root.id = 'phoebe-demo-root';
    root.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:2147483646;font-family:"Segoe UI",system-ui,sans-serif;';

    // Animated pointer cursor
    const cursor = document.createElement('div');
    cursor.id = 'phoebe-demo-cursor';
    cursor.style.cssText =
      'position:fixed;left:0;top:0;width:28px;height:28px;transform:translate(640px,360px);' +
      'transition:transform 0.7s cubic-bezier(0.22,1,0.36,1);z-index:2147483647;filter:drop-shadow(0 3px 6px rgba(0,0,0,0.45));';
    cursor.innerHTML =
      '<svg width="28" height="28" viewBox="0 0 24 24" fill="none">' +
      '<path d="M4 2L20 11.5L12.5 13.5L9.5 21L4 2Z" fill="#DC2626" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>' +
      '</svg>';

    // Click ripple ring
    const ripple = document.createElement('div');
    ripple.id = 'phoebe-demo-ripple';
    ripple.style.cssText =
      'position:fixed;left:0;top:0;width:42px;height:42px;border-radius:999px;border:3px solid #DC2626;' +
      'background:rgba(220,38,38,0.22);opacity:0;transform:translate(-100px,-100px) scale(0.4);' +
      'transition:transform 0.45s ease-out, opacity 0.45s ease-out;z-index:2147483646;';

    // Cinema Bottom HUD Bar
    const hud = document.createElement('div');
    hud.id = 'phoebe-demo-hud';
    hud.style.cssText =
      'position:fixed;left:24px;right:24px;bottom:16px;background:rgba(15,23,42,0.92);color:#F8FAFC;' +
      'border:1px solid rgba(148,163,184,0.32);border-left:6px solid ' + accent + ';border-radius:14px;' +
      'padding:11px 18px 9px;box-shadow:0 12px 30px rgba(0,0,0,0.38);backdrop-filter:blur(6px);';
    hud.innerHTML =
      '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:4px;">' +
      '<div style="display:flex;align-items:center;gap:10px;min-width:0;">' +
      '<span style="background:' + accent + ';color:#fff;font-size:11px;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap;">' + badge + '</span>' +
      '<span style="font-size:14px;font-weight:800;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + title + '</span>' +
      '</div>' +
      '<span style="font-size:11px;font-weight:800;color:#93C5FD;white-space:nowrap;">LIVE DEMO • phoebe.com</span>' +
      '</div>' +
      '<div style="font-size:12.5px;color:#E2E8F0;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + subtitle + '</div>' +
      '<div style="height:3px;background:rgba(255,255,255,0.16);border-radius:99px;overflow:hidden;margin-top:7px;">' +
      '<div style="height:100%;width:' + progress + '%;background:' + accent + ';"></div></div>';

    root.appendChild(ripple);
    root.appendChild(cursor);
    root.appendChild(hud);
    document.body.appendChild(root);
  }, {
    badge: escapeHtml(badgeText),
    title: escapeHtml(titleText),
    subtitle: escapeHtml(subtitleText),
    accent: '#' + String(accentHex || '1D4ED8').replace(/^#/, ''),
    progress: pct,
  });
}

async function moveCursorToElement(page, elInfo, doHighlight = true) {
  if (!elInfo) return;
  await page.evaluate(({ x, y, selector, textHint, highlight }) => {
    const cursor = document.getElementById('phoebe-demo-cursor');
    const ripple = document.getElementById('phoebe-demo-ripple');
    if (cursor) {
      cursor.style.transform = `translate(${Math.round(x)}px, ${Math.round(y)}px)`;
    }
    setTimeout(() => {
      if (ripple) {
        ripple.style.transition = 'none';
        ripple.style.opacity = '0.95';
        ripple.style.transform = `translate(${Math.round(x - 18)}px, ${Math.round(y - 18)}px) scale(0.5)`;
        void ripple.offsetWidth;
        ripple.style.transition = 'transform 0.45s ease-out, opacity 0.45s ease-out';
        ripple.style.opacity = '0';
        ripple.style.transform = `translate(${Math.round(x - 18)}px, ${Math.round(y - 18)}px) scale(1.6)`;
      }
    }, 550);
  }, { ...elInfo, highlight: doHighlight });
}

async function findElementCoords(page, { selector, text, highlight }) {
  return page.evaluate(({ sel, kw, hi }) => {
    let el = null;
    if (sel) {
      el = document.querySelector(sel);
    }
    if (!el && kw) {
      const needle = kw.toLowerCase();
      const all = Array.from(document.querySelectorAll('a, button, h1, h2, h3, label, input, select, th'));
      el = all.find((node) => {
        const txt = (node.textContent || '').trim().toLowerCase();
        const r = node.getBoundingClientRect();
        return txt.length > 0 && txt.length < 90 && txt.includes(needle) && r.width > 10 && r.height > 10;
      });
    }
    if (!el) return null;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    const r = el.getBoundingClientRect();
    if (hi) {
      el.style.outline = '3px solid #DC2626';
      el.style.outlineOffset = '3px';
      el.style.boxShadow = '0 0 0 6px rgba(220,38,38,0.22)';
      el.style.borderRadius = el.style.borderRadius || '6px';
    }
    return {
      x: Math.max(20, Math.min(1240, r.left + r.width / 2)),
      y: Math.max(20, Math.min(600, r.top + r.height / 2)),
    };
  }, { sel: selector || null, kw: text || null, hi: !!highlight });
}

async function runLiveActions(page, actions, targetDurationMs) {
  const started = Date.now();
  for (const act of actions || []) {
    if (Date.now() - started > targetDurationMs - 800) break;
    try {
      if (act.type === 'scroll') {
        await page.evaluate((y) => window.scrollTo({ top: y, behavior: 'smooth' }), act.y);
        await sleep(act.ms || 1100);
      } else if (act.type === 'scrollSidebarBottom') {
        await page.evaluate(() => {
          const aside = document.querySelector('aside, nav');
          if (aside) aside.scrollTo({ top: aside.scrollHeight, behavior: 'smooth' });
        });
        await sleep(900);
      } else if (act.type === 'scrollToText') {
        await page.evaluate((kw) => {
          const needle = kw.toLowerCase();
          const el = Array.from(document.querySelectorAll('h1,h2,h3,h4,section,div,th,label,button,a')).find((n) => {
            const t = (n.textContent || '').trim().toLowerCase();
            return t.length > 0 && t.length < 120 && t.includes(needle) && n.getBoundingClientRect().height > 0;
          });
          if (el) {
            const r = el.getBoundingClientRect();
            window.scrollTo({ top: Math.max(0, window.scrollY + r.top - 95), behavior: 'smooth' });
          }
        }, act.text);
        await sleep(1100);
      } else if (act.type === 'scrollToSelector') {
        await page.evaluate((sel) => {
          const el = document.querySelector(sel);
          if (el) {
            const r = el.getBoundingClientRect();
            window.scrollTo({ top: Math.max(0, window.scrollY + r.top - 95), behavior: 'smooth' });
          }
        }, act.selector);
        await sleep(1100);
      } else if (act.type === 'hover' || act.type === 'hoverText') {
        const coords = await findElementCoords(page, { selector: act.selector, text: act.text, highlight: act.highlight !== false });
        if (coords) {
          await moveCursorToElement(page, coords, true);
          await sleep(1350);
        }
      } else if (act.type === 'type') {
        const coords = await findElementCoords(page, { selector: act.selector, highlight: true });
        if (coords) {
          await moveCursorToElement(page, coords, true);
          await sleep(750);
          await page.evaluate((sel) => {
            const el = document.querySelector(sel);
            if (el) { el.focus(); el.value = ''; }
          }, act.selector);
          await page.type(act.selector, act.value, { delay: 45 });
          await sleep(500);
        }
      } else if (act.type === 'navigate') {
        await page.goto(`${BASE_URL}${act.url}`, { waitUntil: 'networkidle2', timeout: 25000 });
        await sleep(900);
      }
    } catch {
      // Lanjutkan aksi berikutnya bila elemen opsional tidak muncul
    }
  }

  // Pastikan durasi rekaman live penuh mengikuti durasi narasi audio dengan gerakan lembut
  let toggle = 0;
  while (Date.now() - started < targetDurationMs) {
    const rem = targetDurationMs - (Date.now() - started);
    if (rem > 2200) {
      toggle++;
      await page.evaluate((stepIdx) => {
        const c = document.getElementById('phoebe-demo-cursor');
        if (c) {
          const x = 420 + ((stepIdx * 170) % 480);
          const y = 240 + ((stepIdx * 95) % 210);
          c.style.transform = `translate(${x}px, ${y}px)`;
        }
      }, toggle);
      await sleep(1600);
    } else {
      await sleep(Math.min(250, rem));
    }
  }
}

/**
 * Merekam live viewport Chrome (via CDP Page.startScreencast) pada 12 FPS tetap
 * dan langsung menggabungkannya dengan audio MP3 menjadi 1 segmen MP4 H.264+AAC.
 */
async function recordLiveSegment(page, cdp, audioMp3, audioDurSec, segMp4, actionRunner) {
  const leadIn = 0.3;
  const tailPad = 0.6;
  const totalDurSec = Math.max(4.0, audioDurSec + leadIn + tailPad);
  const totalFrames = Math.ceil(totalDurSec * FPS);

  // Ambil 1 frame awal agar buffer tidak pernah kosong
  const initShot = await cdp.send('Page.captureScreenshot', { format: 'jpeg', quality: 86 });
  let latestFrame = Buffer.from(initShot.data, 'base64');

  const onFrame = async (params) => {
    try {
      latestFrame = Buffer.from(params.data, 'base64');
      await cdp.send('Page.screencastFrameAck', { sessionId: params.sessionId });
    } catch {}
  };
  cdp.on('Page.screencastFrame', onFrame);

  await cdp.send('Page.startScreencast', {
    format: 'jpeg',
    quality: 86,
    maxWidth: 1280,
    maxHeight: 720,
    everyNthFrame: 1,
  });

  const audioFilter = `adelay=${Math.round(leadIn * 1000)}|${Math.round(leadIn * 1000)},apad=pad_dur=${tailPad}`;
  const ff = spawn(ffmpegPath, [
    '-y',
    '-loglevel', 'error',
    '-f', 'image2pipe',
    '-vcodec', 'mjpeg',
    '-framerate', String(FPS),
    '-i', 'pipe:0',
    '-i', audioMp3,
    '-af', audioFilter,
    '-t', totalDurSec.toFixed(2),
    '-c:v', 'libx264',
    '-preset', 'ultrafast',
    '-crf', '23',
    '-pix_fmt', 'yuv420p',
    '-r', String(FPS),
    '-c:a', 'aac',
    '-b:a', '128k',
    '-ar', '44100',
    '-ac', '2',
    '-movflags', '+faststart',
    segMp4,
  ], { stdio: ['pipe', 'ignore', 'pipe'] });

  let ffErr = '';
  ff.stderr.on('data', (d) => { ffErr += d.toString(); });

  const ffExitPromise = new Promise((resolve, reject) => {
    ff.on('error', reject);
    ff.on('close', (code) => {
      if (code === 0) resolve();
      else reject(new Error(`ffmpeg live segment gagal (code ${code}): ${ffErr.slice(-400)}`));
    });
  });

  // Pompa frame konstan 12 FPS ke stdin ffmpeg secara paralel dengan aksi live di Chrome
  let framesWritten = 0;
  const intervalMs = Math.round(1000 / FPS);
  const pumpPromise = new Promise((resolve) => {
    const timer = setInterval(() => {
      if (framesWritten >= totalFrames || ff.stdin.destroyed) {
        clearInterval(timer);
        try { ff.stdin.end(); } catch {}
        resolve();
        return;
      }
      try {
        ff.stdin.write(latestFrame);
        framesWritten++;
      } catch {
        clearInterval(timer);
        resolve();
      }
    }, intervalMs);
  });

  // Jalankan aksi live browser bersamaan dengan perekaman!
  await Promise.all([
    actionRunner(Math.round(totalDurSec * 1000)),
    pumpPromise,
  ]);

  try { await cdp.send('Page.stopScreencast'); } catch {}
  cdp.off('Page.screencastFrame', onFrame);

  await ffExitPromise;
  return totalDurSec;
}

function renderIntroHtml(mod) {
  const accent = '#' + String(mod.accent_hex || '1D4ED8').replace(/^#/, '');
  return `<!doctype html><html><head><meta charset="utf-8"><style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { width: 1280px; height: 720px; overflow: hidden; font-family: 'Segoe UI', system-ui, sans-serif;
      background: linear-gradient(135deg, #0F172A 0%, #1E293B 62%, ${accent} 145%); color: #fff; display: flex; }
    .stripe { width: 22px; background: ${accent}; }
    .wrap { flex: 1; padding: 56px 64px; display: flex; flex-direction: column; justify-content: space-between; }
    .top { display: flex; justify-content: space-between; align-items: center; }
    .pill { background: #DC2626; color: #fff; font-size: 14px; font-weight: 900; padding: 8px 20px; border-radius: 999px; letter-spacing: 0.7px; }
    .brand { background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.24); padding: 7px 18px; border-radius: 999px; font-size: 14px; font-weight: 700; color: #E2E8F0; }
    h1 { font-size: 46px; font-weight: 900; line-height: 1.15; margin-top: 28px; max-width: 980px; }
    p { font-size: 20px; color: #CBD5E1; line-height: 1.45; margin-top: 18px; max-width: 920px; }
    .box { margin-top: 34px; display: grid; grid-template-columns: 2fr 1fr; gap: 22px; background: rgba(15,23,42,0.72); border: 1px solid rgba(148,163,184,0.3); border-radius: 16px; padding: 22px 26px; }
    .lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; font-weight: 800; margin-bottom: 6px; }
    .val { font-size: 16px; font-weight: 700; color: #fff; line-height: 1.4; }
    .ftr { display: flex; justify-content: space-between; font-size: 14px; color: #CBD5E1; border-top: 1px solid rgba(255,255,255,0.16); padding-top: 16px; }
  </style></head><body>
    <div class="stripe"></div>
    <div class="wrap">
      <div>
        <div class="top">
          <div class="pill">● LIVE SCREEN-RECORDING • MODUL ${escapeHtml(mod.module_no)}</div>
          <div class="brand">Video ini dibuat oleh phoebe.com</div>
        </div>
        <h1>${escapeHtml(mod.module_name)}</h1>
        <p>${escapeHtml(mod.guide_title)}</p>
        <div class="box">
          <div><div class="lbl">Target Role Pengguna</div><div class="val">${escapeHtml(mod.target_roles)}</div></div>
          <div><div class="lbl">Rekaman Langsung Aplikasi</div><div class="val">${mod.steps.length} Skenario Live<br>${escapeHtml(mod.version)}</div></div>
        </div>
      </div>
      <div class="ftr">
        <span>Enterprise Multi-Branch Sales &amp; Distribution SaaS — Demo Aplikasi Langsung</span>
        <strong>phoebe.com</strong>
      </div>
    </div>
  </body></html>`;
}

function concatSegments(segmentPaths, outMp4) {
  const listFile = outMp4 + '.concat.txt';
  fs.writeFileSync(
    listFile,
    segmentPaths.map((p) => `file '${p.replace(/\\/g, '/').replace(/'/g, "'\\''")}'`).join('\n'),
    'utf8'
  );
  const res = spawnSync(
    ffmpegPath,
    ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', listFile, '-c', 'copy', '-movflags', '+faststart', outMp4],
    { encoding: 'utf8', maxBuffer: 10 * 1024 * 1024 }
  );
  try { fs.unlinkSync(listFile); } catch {}
  if (res.status !== 0) {
    throw new Error(`ffmpeg concat gagal: ${(res.stderr || '').slice(-400)}`);
  }
}

function formatTs(sec) {
  const t = Math.max(0, Math.floor(sec));
  return `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(t % 60).padStart(2, '0')}`;
}

function writeLiveIndex(manifestPath) {
  if (!fs.existsSync(manifestPath)) return;
  const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
  const entries = Object.values(manifest).sort((a, b) => a.module_no.localeCompare(b.module_no));

  const lines = [];
  lines.push('# Daftar Video Live Screen-Recording per Modul (MP4 HD + Narasi Bahasa Indonesia)');
  lines.push('');
  lines.push('Seluruh video di bawah ini adalah **rekaman layar langsung (Live Screen-Recording)** aplikasi berjalan (`1280×720 HD, H.264 + AAC`) lengkap dengan kursor animasi, pengetikan langsung, scroll halus, sorotan merah, subtitle HUD, serta narasi suara Bahasa Indonesia (`id-ID-GadisNeural`) dengan kredit **"Video ini dibuat oleh phoebe.com."**.');
  lines.push('');
  lines.push('| No | Nama Modul | File Video Live (`.mp4`) | Durasi | Ukuran | Skenario |');
  lines.push('| :---: | :--- | :--- | :---: | :---: | :---: |');
  for (const e of entries) {
    lines.push(`| **${e.module_no}** | ${e.module_name} | [\`${e.video_filename}\`](./${e.video_filename}) | ${formatTs(e.duration_sec)} | ${e.size_mb} MB | ${e.scene_count} |`);
  }
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Daftar Chapter Timestamp Siap Copy-Paste untuk Deskripsi YouTube');
  lines.push('');
  for (const e of entries) {
    lines.push(`### Modul ${e.module_no} — ${e.module_name}`);
    lines.push('```text');
    lines.push(`LIVE DEMO — ${e.module_name}`);
    lines.push('Video ini dibuat oleh phoebe.com');
    lines.push('');
    for (const ch of e.chapters) {
      lines.push(`${ch.timestamp} ${ch.title}`);
    }
    lines.push('```');
    lines.push('');
  }

  fs.writeFileSync(path.join(OUT_DIR, 'README.md'), lines.join('\n'), 'utf8');
}

async function ensureLoggedIn(page, state) {
  if (state.loggedIn) return;
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle2', timeout: 30000 });
  await page.waitForSelector('input[name="email"]', { timeout: 10000 });
  await page.type('input[name="email"]', LOGIN_EMAIL, { delay: 10 });
  await page.type('input[name="password"]', LOGIN_PASSWORD, { delay: 10 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }),
    page.click('button[type="submit"]'),
  ]);
  state.loggedIn = true;
}

async function ensureLoggedOut(page, state) {
  if (!state.loggedIn) return;
  const client = await page.target().createCDPSession();
  await client.send('Network.clearBrowserCookies');
  await client.detach();
  state.loggedIn = false;
}

async function main() {
  fs.mkdirSync(OUT_DIR, { recursive: true });
  fs.mkdirSync(CACHE_AUDIO_DIR, { recursive: true });
  fs.mkdirSync(CACHE_SEG_DIR, { recursive: true });

  const onlyArg = process.argv.find((a) => a.startsWith('--only='));
  const onlySet = onlyArg
    ? new Set(onlyArg.slice('--only='.length).split(',').map((s) => s.trim().padStart(2, '0')))
    : null;

  const modules = fs
    .readdirSync(MODULES_DIR)
    .filter((f) => /^modul-\d+\.json$/i.test(f))
    .sort()
    .map((f) => JSON.parse(fs.readFileSync(path.join(MODULES_DIR, f), 'utf8')))
    .filter((m) => !onlySet || onlySet.has(String(m.module_no).padStart(2, '0')));

  const manifestPath = path.join(OUT_DIR, 'live-manifest.json');
  const manifest = fs.existsSync(manifestPath) ? JSON.parse(fs.readFileSync(manifestPath, 'utf8')) : {};

  const browser = await puppeteer.launch({
    executablePath: findBrowser(),
    headless: 'new',
    defaultViewport: { width: 1280, height: 720, deviceScaleFactor: 1 },
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-gpu', '--window-size=1280,720'],
  });

  const authState = { loggedIn: false };

  try {
    const page = await browser.newPage();
    page.setDefaultTimeout(25000);
    const cdp = await page.target().createCDPSession();

    for (const mod of modules) {
      const videoFilename = 'Live_' + mod.pptx_filename.replace(/\.pptx$/i, '.mp4');
      const outMp4 = path.join(OUT_DIR, videoFilename);
      const totalSteps = mod.steps.length;
      const totalScenes = 1 + totalSteps;

      console.log(`\n=== Live Recording Modul ${mod.module_no}: ${mod.module_name} (${totalScenes} segmen) ===`);

      const segmentPaths = [];
      const chapters = [];
      let elapsed = 0;

      // 1. Segmen Intro Cover
      {
        const introText = buildLiveNarration(mod, 'intro');
        const hash = crypto.createHash('sha1').update(`${TTS_VOICE}::live::${introText}`).digest('hex').slice(0, 16);
        const audioPath = path.join(CACHE_AUDIO_DIR, `live-${mod.module_no}-00-${hash}.mp3`);
        await generateTtsMp3(introText, audioPath);
        const dur = probeDuration(audioPath);

        await page.setContent(renderIntroHtml(mod), { waitUntil: 'load' });
        const segPath = path.join(CACHE_SEG_DIR, `live-${mod.module_no}-00.mp4`);
        const segDur = await recordLiveSegment(page, cdp, audioPath, dur, segPath, async (ms) => {
          await sleep(ms);
        });
        chapters.push({ timestamp: formatTs(elapsed), title: `Pembukaan — ${mod.module_name}` });
        elapsed += segDur;
        segmentPaths.push(segPath);
        console.log(`  [01/${totalScenes}] Intro Live Demo (${segDur.toFixed(1)} dtk)`);
      }

      // 2. Segmen Langkah 1..N (Interaksi Nyata di Aplikasi)
      for (let i = 0; i < totalSteps; i++) {
        const step = mod.steps[i];
        const isLast = i === totalSteps - 1;
        const key = `${mod.module_no}-${step.step_no}`;
        const scenario = LIVE_SCENARIOS[key] || { auth: true, url: '/dashboard', actions: [{ type: 'scroll', y: 300, ms: 1200 }] };

        const narr = buildLiveNarration(mod, 'step', step, isLast);
        const hash = crypto.createHash('sha1').update(`${TTS_VOICE}::live::${narr}`).digest('hex').slice(0, 16);
        const audioPath = path.join(CACHE_AUDIO_DIR, `live-${mod.module_no}-${String(step.step_no).padStart(2, '0')}-${hash}.mp3`);
        await generateTtsMp3(narr, audioPath);
        const dur = probeDuration(audioPath);

        if (scenario.auth) {
          await ensureLoggedIn(page, authState);
        } else {
          await ensureLoggedOut(page, authState);
        }

        await page.goto(`${BASE_URL}${scenario.url}`, { waitUntil: 'networkidle2', timeout: 30000 });
        await sleep(300);
        await injectDemoOverlay(
          page,
          `MODUL ${mod.module_no} • LANGKAH ${step.step_no}/${totalSteps}`,
          step.title,
          step.instruction.action,
          mod.accent_hex,
          Math.round((step.step_no / totalSteps) * 100)
        );

        const segPath = path.join(CACHE_SEG_DIR, `live-${mod.module_no}-${String(step.step_no).padStart(2, '0')}.mp4`);
        const segDur = await recordLiveSegment(page, cdp, audioPath, dur, segPath, async (ms) => {
          await runLiveActions(page, scenario.actions, ms);
        });

        chapters.push({ timestamp: formatTs(elapsed), title: `Langkah ${step.step_no}: ${step.title}` });
        elapsed += segDur;
        segmentPaths.push(segPath);
        console.log(`  [${String(i + 2).padStart(2, '0')}/${totalScenes}] ${step.title} <- ${scenario.url} (${segDur.toFixed(1)} dtk)`);
      }

      concatSegments(segmentPaths, outMp4);
      const sizeMb = (fs.statSync(outMp4).size / 1048576).toFixed(2);
      console.log(`  [SELESAI] ${path.relative(ROOT_DIR, outMp4)} -> Durasi ${formatTs(elapsed)} (${sizeMb} MB)`);

      manifest[mod.module_no] = {
        module_no: mod.module_no,
        module_name: mod.module_name,
        video_filename: videoFilename,
        duration_sec: Math.round(elapsed),
        size_mb: sizeMb,
        scene_count: totalScenes,
        chapters,
      };
      fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2), 'utf8');
      writeLiveIndex(manifestPath);
    }

    await cdp.detach();
  } finally {
    await browser.close();
  }

  console.log('\nSeluruh Live Screen-Recording selesai dibuat!');
}

main().catch((err) => {
  console.error('Fatal error live screen-recording:', err);
  process.exit(1);
});
