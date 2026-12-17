#!/usr/bin/env node
/**
 * Generator 1 Dokumen PPTX: Spesifikasi Teknis & Infrastruktur Penerapan Aplikasi
 * Enterprise Multi-Branch Sales & Distribution SaaS (v2.0)
 *
 * Output: docs/Spesifikasi_Penerapan_Aplikasi_Enterprise_Sales_Distribution.pptx
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import PptxGenJS from 'pptxgenjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');
const OUT_FILE = path.join(ROOT_DIR, 'docs', 'Spesifikasi_Penerapan_Aplikasi_Enterprise_Sales_Distribution.pptx');

const FONT = 'Segoe UI';
const TOTAL_SLIDES = 10;

const C = {
  NAVY: '0F172A',
  SLATE_800: '1E293B',
  SLATE_600: '475569',
  SLATE_400: '94A3B8',
  SLATE_200: 'E2E8F0',
  SLATE_100: 'F1F5F9',
  BG: 'F8FAFC',
  WHITE: 'FFFFFF',
  BLUE: '1D4ED8',
  BLUE_LIGHT: 'EFF6FF',
  BLUE_BORDER: 'BFDBFE',
  TEAL: '0F766E',
  TEAL_LIGHT: 'F0FDFA',
  EMERALD: '059669',
  EMERALD_LIGHT: 'ECFDF5',
  AMBER: 'D97706',
  AMBER_LIGHT: 'FFFBEB',
  PURPLE: '6D28D9',
  PURPLE_LIGHT: 'F5F3FF',
  RED: 'DC2626',
  RED_LIGHT: 'FEF2F2',
};

function addHeader(slide, pptx, title, subtitle, sectionTag, accent = C.BLUE) {
  slide.background = { color: C.BG };
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 13.333, h: 0.96, fill: { color: C.NAVY }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0.96, w: 13.333, h: 0.06, fill: { color: accent }, line: { type: 'none' } });

  slide.addText(title, {
    x: 0.48,
    y: 0.14,
    w: 9.8,
    h: 0.42,
    fontFace: FONT,
    fontSize: 20,
    bold: true,
    color: C.WHITE,
    margin: 0,
  });
  slide.addText(subtitle, {
    x: 0.48,
    y: 0.57,
    w: 9.8,
    h: 0.28,
    fontFace: FONT,
    fontSize: 10.5,
    color: C.SLATE_200,
    margin: 0,
  });

  slide.addShape(pptx.ShapeType.roundRect, {
    x: 10.65,
    y: 0.25,
    w: 2.2,
    h: 0.44,
    fill: { color: accent },
    line: { type: 'none' },
    rectRadius: 0.14,
  });
  slide.addText(sectionTag, {
    x: 10.65,
    y: 0.25,
    w: 2.2,
    h: 0.44,
    fontFace: FONT,
    fontSize: 9.5,
    bold: true,
    color: C.WHITE,
    align: 'center',
    valign: 'middle',
    margin: 0,
  });
}

function addFooter(slide, slideNo) {
  slide.addText('Spesifikasi Penerapan & Infrastruktur  •  Enterprise Multi-Branch Sales & Distribution SaaS (v2.0)', {
    x: 0.48,
    y: 7.16,
    w: 9.8,
    h: 0.24,
    fontFace: FONT,
    fontSize: 8.5,
    color: C.SLATE_600,
    margin: 0,
  });
  slide.addText(`Slide ${slideNo} / ${TOTAL_SLIDES}`, {
    x: 10.8,
    y: 7.16,
    w: 2.05,
    h: 0.24,
    fontFace: FONT,
    fontSize: 8.5,
    bold: true,
    color: C.SLATE_600,
    align: 'right',
    margin: 0,
  });
}

function addCard(slide, pptx, x, y, w, h, title, items, opts = {}) {
  const accent = opts.accent || C.BLUE;
  const fill = opts.fill || C.WHITE;
  const border = opts.border || C.SLATE_200;
  const headerFill = opts.headerFill || C.SLATE_100;
  const fontSize = opts.fontSize || 10;

  slide.addShape(pptx.ShapeType.roundRect, {
    x,
    y,
    w,
    h,
    fill: { color: fill },
    line: { color: border, pt: 1 },
    rectRadius: 0.06,
  });
  slide.addShape(pptx.ShapeType.rect, { x, y, w, h: 0.42, fill: { color: headerFill }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x, y, w: 0.1, h: 0.42, fill: { color: accent }, line: { type: 'none' } });
  slide.addText(title, {
    x: x + 0.18,
    y: y + 0.06,
    w: w - 0.28,
    h: 0.3,
    fontFace: FONT,
    fontSize: 10.5,
    bold: true,
    color: C.NAVY,
    valign: 'middle',
    margin: 0,
  });

  if (Array.isArray(items) && items.length > 0) {
    const runs = items.map((line) => ({
      text: `▸  ${line}`,
      options: { breakLine: true, paraSpaceAfter: 6 },
    }));
    slide.addText(runs, {
      x: x + 0.18,
      y: y + 0.52,
      w: w - 0.34,
      h: h - 0.62,
      fontFace: FONT,
      fontSize,
      color: C.SLATE_800,
      valign: 'top',
      margin: 0,
    });
  }
}

async function buildDeck() {
  const pptx = new PptxGenJS();
  pptx.layout = 'LAYOUT_WIDE';
  pptx.author = 'Enterprise Multi-Branch Sales & Distribution SaaS';
  pptx.title = 'Spesifikasi Teknis & Infrastruktur Penerapan Aplikasi';
  pptx.subject = 'Panduan Minimum, Rekomendasi & Maksimum Deployment Aplikasi';

  // =========================================================================
  // SLIDE 1: COVER
  // =========================================================================
  {
    const s = pptx.addSlide();
    s.background = { color: C.NAVY };

    s.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 0.25, h: 7.5, fill: { color: C.BLUE }, line: { type: 'none' } });
    s.addShape(pptx.ShapeType.rect, { x: 9.75, y: 0, w: 3.583, h: 7.5, fill: { color: C.SLATE_800 }, line: { type: 'none' } });
    s.addShape(pptx.ShapeType.rect, { x: 9.75, y: 0, w: 0.06, h: 7.5, fill: { color: C.BLUE }, line: { type: 'none' } });

    s.addShape(pptx.ShapeType.roundRect, { x: 0.75, y: 0.85, w: 3.3, h: 0.44, fill: { color: C.BLUE }, line: { type: 'none' }, rectRadius: 0.14 });
    s.addText('DOKUMEN SPESIFIKASI DEPLOYMENT', {
      x: 0.75,
      y: 0.85,
      w: 3.3,
      h: 0.44,
      fontFace: FONT,
      fontSize: 10.5,
      bold: true,
      color: C.WHITE,
      align: 'center',
      valign: 'middle',
      margin: 0,
    });

    s.addText('Spesifikasi Teknis &\nInfrastruktur Penerapan\nAplikasi', {
      x: 0.75,
      y: 1.55,
      w: 8.6,
      h: 2.25,
      fontFace: FONT,
      fontSize: 34,
      bold: true,
      color: C.WHITE,
      margin: 0,
    });

    s.addText(
      'Panduan lengkap kebutuhan Server (Minimum, Rekomendasi & Maksimum/Enterprise), Perangkat Pengguna, Jaringan, Keamanan, Backup & Kesiapan Go-Live.',
      {
        x: 0.75,
        y: 3.9,
        w: 8.5,
        h: 0.95,
        fontFace: FONT,
        fontSize: 14,
        color: C.SLATE_200,
        margin: 0,
      }
    );

    s.addShape(pptx.ShapeType.roundRect, {
      x: 0.75,
      y: 5.15,
      w: 8.55,
      h: 1.45,
      fill: { color: C.SLATE_800 },
      line: { color: C.SLATE_600, pt: 1 },
      rectRadius: 0.08,
    });
    s.addText('PLATFORM & STACK UTAMA', { x: 1.0, y: 5.3, w: 4.4, h: 0.25, fontFace: FONT, fontSize: 9.5, bold: true, color: C.SLATE_400, margin: 0 });
    s.addText('Laravel 11 • PHP 8.3-FPM • Nginx\nPostgreSQL 16 • Redis 7 • Docker', {
      x: 1.0,
      y: 5.6,
      w: 4.5,
      h: 0.8,
      fontFace: FONT,
      fontSize: 12.5,
      bold: true,
      color: C.WHITE,
      margin: 0,
    });
    s.addText('TARGET AUDIENS & VERSI', { x: 5.7, y: 5.3, w: 3.4, h: 0.25, fontFace: FONT, fontSize: 9.5, bold: true, color: C.SLATE_400, margin: 0 });
    s.addText('Tim IT, DevOps, Manajemen & Klien\nVersi 2.0 — Multi-Branch SaaS', {
      x: 5.7,
      y: 5.6,
      w: 3.4,
      h: 0.8,
      fontFace: FONT,
      fontSize: 11.5,
      color: C.SLATE_200,
      margin: 0,
    });

    // Right column TOC
    s.addText('CAKUPAN DOKUMEN', { x: 10.1, y: 0.95, w: 2.95, h: 0.3, fontFace: FONT, fontSize: 10.5, bold: true, color: C.SLATE_400, margin: 0 });
    const toc = [
      '01. Arsitektur & Tech Stack',
      '02. Spesifikasi Server (Min/Rek/Max)',
      '03. Perangkat Pengguna & Lapangan',
      '04. Software, OS & Ekstensi Wajib',
      '05. Estimasi Storage & Bandwidth',
      '06. Jaringan, Domain, SSL & Port',
      '07. Keamanan & Hardening Produksi',
      '08. Strategi Backup & DR (RPO/RTO)',
      '09. Estimasi Biaya & Checklist Go-Live',
    ];
    s.addText(
      toc.map((t) => ({ text: t, options: { breakLine: true, paraSpaceAfter: 9 } })),
      { x: 10.1, y: 1.45, w: 2.95, h: 5.2, fontFace: FONT, fontSize: 10.5, color: C.SLATE_200, margin: 0 }
    );

    s.addText('Enterprise Multi-Branch Sales & Distribution SaaS  •  Dokumen Kesiapan Implementasi', {
      x: 0.75,
      y: 6.95,
      w: 8.8,
      h: 0.3,
      fontFace: FONT,
      fontSize: 9.5,
      color: C.SLATE_400,
      margin: 0,
    });
  }

  // =========================================================================
  // SLIDE 2: ARSITEKTUR SISTEM & TECHNOLOGY STACK
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Arsitektur Sistem & Technology Stack', 'Topologi layanan kontainer produksi yang modular, cepat, dan siap scale-out', '01 • ARSITEKTUR', C.BLUE);

    // Visual Flow Diagram (Top Half)
    const boxes = [
      { x: 0.48, w: 2.25, title: 'PERANGKAT KLIEN', body: 'Browser Desktop/Mobile\nAPI Mobile Salesman\n(HTTPS 443)', fill: C.BLUE_LIGHT, border: C.BLUE },
      { x: 3.05, w: 2.25, title: 'WEB SERVER / SSL', body: 'Nginx Alpine\nSSL/TLS Termination\nGzip & Static Assets', fill: C.TEAL_LIGHT, border: C.TEAL },
      { x: 5.62, w: 3.1, title: 'APLIKASI & WORKER', body: 'Laravel 11 (PHP 8.3-FPM)\n• sales_app (Web & API)\n• sales_queue_worker\n• sales_scheduler (Cron)', fill: C.PURPLE_LIGHT, border: C.PURPLE },
      { x: 9.04, w: 3.81, title: 'DATA, CACHE & STORAGE', body: '• PostgreSQL 16 (Transaksi ACID)\n• Redis 7 (Session, Cache, Queue, Lock)\n• Local NVMe / S3 (Gambar & Dokumen)', fill: C.EMERALD_LIGHT, border: C.EMERALD },
    ];

    boxes.forEach((b, idx) => {
      s.addShape(pptx.ShapeType.roundRect, {
        x: b.x,
        y: 1.22,
        w: b.w,
        h: 1.85,
        fill: { color: b.fill },
        line: { color: b.border, pt: 1.4 },
        rectRadius: 0.08,
      });
      s.addShape(pptx.ShapeType.rect, { x: b.x, y: 1.22, w: b.w, h: 0.36, fill: { color: b.border }, line: { type: 'none' } });
      s.addText(b.title, {
        x: b.x + 0.08,
        y: 1.25,
        w: b.w - 0.16,
        h: 0.3,
        fontFace: FONT,
        fontSize: 9.5,
        bold: true,
        color: C.WHITE,
        align: 'center',
        valign: 'middle',
        margin: 0,
      });
      s.addText(b.body, {
        x: b.x + 0.12,
        y: 1.66,
        w: b.w - 0.24,
        h: 1.32,
        fontFace: FONT,
        fontSize: 9.5,
        color: C.NAVY,
        valign: 'middle',
        margin: 0,
      });
      if (idx < boxes.length - 1) {
        s.addText('➜', {
          x: b.x + b.w,
          y: 1.92,
          w: 0.32,
          h: 0.4,
          fontFace: FONT,
          fontSize: 16,
          bold: true,
          color: C.SLATE_600,
          align: 'center',
          valign: 'middle',
          margin: 0,
        });
      }
    });

    // Bottom 2 cards: Key Architecture Strengths + Container Inventory
    addCard(
      s,
      pptx,
      0.48,
      3.32,
      6.1,
      3.62,
      'KEUNGGULAN ARSITEKTUR PRODUKSI',
      [
        'Multi-Tenant Ketat: 1 instalasi mendukung banyak perusahaan dengan isolasi data tenant_id di seluruh tabel, cache Redis, dan sequence nomor dokumen.',
        'Self-Hosted Assets (Zero CDN): Tailwind CSS, Font Plus Jakarta Sans, dan Chart.js dikemas lokal di server sehingga cepat & stabil meski internet terbatas.',
        'Transaksi Atomik & Ledger Permanen: Menggunakan PostgreSQL row-level locking (lockForUpdate) untuk stok FEFO, kredit pelanggan, dan buku besar stok.',
        'Background Worker Terpisah: Tugas berat (ekspor, email, scheduler jatuh tempo) berjalan di container worker tanpa memperlambat layar user.',
      ],
      { accent: C.BLUE, fontSize: 10 }
    );

    addCard(
      s,
      pptx,
      6.8,
      3.32,
      6.05,
      3.62,
      '6 KOMPONEN LAYANAN DOCKER COMPOSE',
      [
        'sales_webserver (Nginx Alpine) — Reverse proxy HTTP/HTTPS & static asset caching.',
        'sales_app (PHP 8.3-FPM + OPcache) — Engine aplikasi web Blade & REST API Mobile.',
        'sales_queue_worker — Pemroses antrean Redis (queue: high, default, low).',
        'sales_scheduler — Cron otomatis harian (sinkron faktur jatuh tempo & override kredit).',
        'sales_postgres (PostgreSQL 16) — Basis data relasional utama ACID + indexing.',
        'sales_redis (Redis 7) — Cache KPI dashboard, session, rate limit & atomic lock.',
      ],
      { accent: C.TEAL, fontSize: 10 }
    );

    addFooter(s, 2);
  }

  // =========================================================================
  // SLIDE 3: MATRIKS SPESIFIKASI SERVER (MINIMUM vs REKOMENDASI vs MAKSIMUM)
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Spesifikasi Server: Minimum, Rekomendasi & Maksimum', 'Acuan kapasitas infrastruktur berdasarkan jumlah perusahaan, cabang, dan pengguna aktif bersamaan', '02 • SIZING SERVER', C.BLUE);

    const rows = [
      [
        { text: 'Parameter Infrastruktur', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY } } },
        { text: 'MINIMUM\n(Pilot / 1 Cabang)', options: { bold: true, color: C.WHITE, fill: { color: C.SLATE_600 }, align: 'center' } },
        { text: 'REKOMENDASI\n(Produksi Standar)', options: { bold: true, color: C.WHITE, fill: { color: C.BLUE }, align: 'center' } },
        { text: 'MAKSIMUM / ENTERPRISE\n(Multi-Tenant Skala Besar)', options: { bold: true, color: C.WHITE, fill: { color: C.PURPLE }, align: 'center' } },
      ],
      [
        { text: 'Kapasitas Bisnis', options: { bold: true } },
        '1 Perusahaan • 1–3 Cabang\n≤ 25 User (≤ 10 concurrent)',
        '1–10 Perusahaan • 3–15 Cabang\n25–150 User (≤ 50 concurrent)',
        '10–100+ Perusahaan • 15–100+ Cabang\n150–1.000+ User (200+ concurrent)',
      ],
      [
        { text: 'CPU (vCPU / Core)', options: { bold: true } },
        '2 vCPU (x86_64 / ARM64)',
        '4 – 8 vCPU (Dedicated vCPU)',
        '16 – 32+ vCPU (2–4 App Nodes + LB)',
      ],
      [
        { text: 'Memori (RAM)', options: { bold: true } },
        '4 GB RAM (+ 2 GB Swap)',
        '8 – 16 GB RAM ECC',
        '32 – 64+ GB RAM (App + DB Terpisah)',
      ],
      [
        { text: 'Penyimpanan (Disk)', options: { bold: true } },
        '40 – 60 GB SSD / NVMe',
        '150 – 250 GB NVMe SSD (RAID-1/10)',
        '500 GB – 2 TB NVMe + S3 Object Storage',
      ],
      [
        { text: 'Database & Cache', options: { bold: true } },
        'PostgreSQL 16 + Redis 7\n(1 server bersama aplikasi)',
        'PostgreSQL 16 (4 GB RAM) +\nRedis 7 (1–2 GB RAM) teroptimasi',
        'Managed PostgreSQL HA + Read Replica\nRedis Sentinel / Cluster (4–8 GB RAM)',
      ],
      [
        { text: 'Koneksi Jaringan', options: { bold: true } },
        '10 – 25 Mbps stabil',
        '50 – 100 Mbps (Dedicated IP)',
        '1 Gbps+ dengan Load Balancer & WAF',
      ],
      [
        { text: 'Topologi Deployment', options: { bold: true } },
        'Single VPS / On-Premise\n(Docker Compose All-in-One)',
        '1 Server App + 1 Managed DB/Redis\n(atau 1 VPS 8 vCPU/16 GB)',
        'Multi-Node Kubernetes / Docker Swarm\n+ Auto-Scaling + Multi-AZ Failover',
      ],
    ];

    s.addTable(rows, {
      x: 0.48,
      y: 1.2,
      w: 12.37,
      colW: [2.35, 3.15, 3.35, 3.52],
      fontFace: FONT,
      fontSize: 9.5,
      color: C.NAVY,
      border: { type: 'solid', pt: 0.75, color: C.SLATE_200 },
      valign: 'middle',
      rowH: [0.58, 0.62, 0.48, 0.48, 0.5, 0.66, 0.48, 0.62],
      autoPage: false,
      fill: { color: C.WHITE },
    });

    // Bottom note strip
    s.addShape(pptx.ShapeType.roundRect, {
      x: 0.48,
      y: 5.88,
      w: 12.37,
      h: 1.08,
      fill: { color: C.AMBER_LIGHT },
      line: { color: C.AMBER, pt: 1 },
      rectRadius: 0.06,
    });
    s.addShape(pptx.ShapeType.rect, { x: 0.48, y: 5.88, w: 0.12, h: 1.08, fill: { color: C.AMBER }, line: { type: 'none' } });
    s.addText('ALOKASI MEMORI KONTAINER (ACUAN SERVER REKOMENDASI 16 GB RAM)', {
      x: 0.72,
      y: 5.96,
      w: 11.9,
      h: 0.25,
      fontFace: FONT,
      fontSize: 9.5,
      bold: true,
      color: C.AMBER,
      margin: 0,
    });
    s.addText(
      '• PostgreSQL 16: 4–6 GB (shared_buffers 25% RAM DB)   • PHP-FPM App (sales_app): 3–4 GB (OPcache 256 MB)   • Queue Worker & Scheduler: 1–2 GB\n• Redis 7: 1–2 GB (maxmemory-policy allkeys-lru untuk cache, terpisah dari queue/session)   • Nginx + OS Overhead: 2 GB',
      {
        x: 0.72,
        y: 6.24,
        w: 11.9,
        h: 0.64,
        fontFace: FONT,
        fontSize: 9.5,
        color: C.NAVY,
        margin: 0,
      }
    );

    addFooter(s, 3);
  }

  // =========================================================================
  // SLIDE 4: SPESIFIKASI PERANGKAT PENGGUNA (END-USER & LAPANGAN)
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Spesifikasi Perangkat Pengguna & Periferal', 'Kebutuhan PC/Laptop kantor, smartphone salesman lapangan, serta perangkat pendukung gudang & kasir', '03 • PERANGKAT USER', C.TEAL);

    addCard(
      s,
      pptx,
      0.48,
      1.22,
      4.0,
      5.68,
      'DESKTOP / LAPTOP KANTOR',
      [
        'Role: Admin Sales, Gudang, Finance, Manajer & Direksi.',
        'Minimum: Dual-Core CPU, RAM 4 GB, SSD/HDD, Layar 1366×768 px.',
        'Rekomendasi: Intel i3/i5 atau Ryzen 3/5, RAM 8 GB+, SSD, Layar Full HD 1920×1080 px.',
        'OS: Windows 10/11, macOS 13+, atau Linux Desktop.',
        'Browser Wajib (Terbaru): Google Chrome 115+, Microsoft Edge 115+, Firefox 115+, atau Safari 16+.',
        'Aplikasi 100% berbasis Web — tidak perlu instalasi software tambahan di komputer karyawan.',
      ],
      { accent: C.BLUE, fontSize: 10 }
    );

    addCard(
      s,
      pptx,
      4.68,
      1.22,
      4.0,
      5.68,
      'SMARTPHONE SALESMAN LAPANGAN',
      [
        'Role: Salesman Taking Order, Kanvas & Key Account Manager.',
        'Minimum: Android 10 / iOS 15, RAM 3 GB, Storage kosong min 1 GB.',
        'Rekomendasi: Android 12+ / iOS 16+, RAM 6 GB+, Baterai ≥ 4.500 mAh.',
        'Sensor GPS Wajib Akurat: Dibutuhkan untuk validasi Geofence < 50 meter saat check-in kunjungan toko.',
        'Kamera: Min 8 MP untuk dokumentasi kunjungan / foto outlet.',
        'Koneksi: Paket data 4G/5G stabil; mendukung akses web responsif & Mobile Bearer Token API (/api/v1/mobile/*).',
      ],
      { accent: C.TEAL, fontSize: 10 }
    );

    addCard(
      s,
      pptx,
      8.88,
      1.22,
      3.97,
      5.68,
      'PERANGKAT GUDANG & KASIR (OPSIONAL)',
      [
        'Barcode Scanner: Scanner USB atau Bluetooth (1D/2D) mode HID keyboard — langsung kompatibel dengan Barcode EAN-13 yang di-auto-generate katalog.',
        'Printer Dokumen A4/Laser: Untuk cetak Faktur Penjualan (NSFP), Surat Jalan (DO), Berita Acara Stock Opname, dan Tanda Terima Tukar Faktur.',
        'Printer Dot-Matrix (Opsional): Mendukung cetak rangkap kertas NCR untuk Surat Jalan gudang.',
        'UPS Kantor/Gudang: Disarankan 650–1200 VA untuk menjaga operasional komputer gudang & router saat listrik padam.',
      ],
      { accent: C.PURPLE, fontSize: 10 }
    );

    addFooter(s, 4);
  }

  // =========================================================================
  // SLIDE 5: SPESIFIKASI SOFTWARE, RUNTIME & EKSTENSI WAJIB
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Spesifikasi Perangkat Lunak, Runtime & Ekstensi', 'Dependensi resmi server sesuai arsitektur Dockerfile & Laravel 11 di codebase produksi', '04 • SOFTWARE STACK', C.PURPLE);

    addCard(
      s,
      pptx,
      0.48,
      1.22,
      6.05,
      3.35,
      'SISTEM OPERASI & CONTAINER RUNTIME',
      [
        'OS Server Direkomendasikan: Ubuntu Server 22.04 / 24.04 LTS (64-bit), Debian 12, atau Rocky Linux 9.',
        'Mode Deployment Utama (Direkomendasikan): Docker Engine 24.0+ & Docker Compose Plugin v2.20+ (instalasi konsisten & mudah rollback).',
        'Mode Alternatif (Bare-Metal / VM): PHP 8.3-FPM, Nginx 1.24+, PostgreSQL 16+, Redis 7+, Supervisor (Queue) & Cron (Scheduler).',
        'Build Tool Aset (Saat Deployment/Update UI): Node.js 20+ / 24+ & npm untuk menjalankan npm run build.',
      ],
      { accent: C.PURPLE, fontSize: 10 }
    );

    addCard(
      s,
      pptx,
      6.78,
      1.22,
      6.07,
      3.35,
      'EKSTENSI PHP 8.3 WAJIB & TUNING',
      [
        'Ekstensi Wajib: pdo_pgsql, mbstring, zip, exif, pcntl, bcmath, intl, opcache, gd, redis (phpredis).',
        'PHP OPcache Produksi: opcache.enable=1, memory_consumption=256, validate_timestamps=0 (di-reload saat deploy).',
        'Batas Upload & Memori PHP: memory_limit=512M, upload_max_filesize=20M, post_max_size=25M, max_execution_time=60.',
        'Timezone & Locale: APP_TIMEZONE=Asia/Jakarta, APP_LOCALE=id.',
      ],
      { accent: C.BLUE, fontSize: 10 }
    );

    addCard(
      s,
      pptx,
      0.48,
      4.78,
      12.37,
      2.15,
      'LAYANAN BACKGROUND WAJIB AKTIF 24/7 (QUEUE & SCHEDULER)',
      [
        'Queue Worker (php artisan queue:work redis --queue=high,default,low --tries=3 --timeout=90): Menjalankan proses asinkron agar antarmuka web tetap cepat.',
        'Task Scheduler (php artisan schedule:work atau Crontab tiap menit): Menjalankan sinkronisasi otomatis harian — app:sync-overdue-invoices (00:10 WIB) dan app:expire-credit-overrides (00:15 WIB).',
        'Manajemen Tutorial: Perintah opsional php artisan app:sync-tutorials untuk sinkronisasi otomatis kartu modul PPT & Video.',
      ],
      { accent: C.EMERALD, fill: C.EMERALD_LIGHT, border: C.EMERALD, fontSize: 9.8 }
    );

    addFooter(s, 5);
  }

  // =========================================================================
  // SLIDE 6: ESTIMASI STORAGE & BANDWIDTH JARINGAN
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Estimasi Kapasitas Penyimpanan (Storage) & Bandwidth', 'Proyeksi pertumbuhan data transaksi, gambar produk, audit log, dan konsumsi kuota jaringan', '05 • KAPASITAS', C.EMERALD);

    const storageRows = [
      [
        { text: 'Skala Operasional', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY } } },
        { text: 'Volume Transaksi / Bulan', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY }, align: 'center' } },
        { text: 'Database PostgreSQL / Thn', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY }, align: 'center' } },
        { text: 'Media & Backup / Thn', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY }, align: 'center' } },
        { text: 'Total Disk Disarankan (3 Thn)', options: { bold: true, color: C.WHITE, fill: { color: C.EMERALD }, align: 'center' } },
      ],
      [
        { text: 'Minimum (1–3 Cabang)', options: { bold: true } },
        '1.000 – 5.000 SO & Faktur',
        '1 – 3 GB',
        '5 – 10 GB',
        { text: '50 – 80 GB NVMe', options: { bold: true } },
      ],
      [
        { text: 'Rekomendasi (3–15 Cabang)', options: { bold: true } },
        '5.000 – 30.000 SO & Faktur',
        '5 – 15 GB',
        '25 – 60 GB',
        { text: '200 – 300 GB NVMe', options: { bold: true } },
      ],
      [
        { text: 'Maksimum (SaaS Enterprise)', options: { bold: true } },
        '50.000 – 250.000+ SO & Faktur',
        '30 – 120 GB',
        '150 – 500 GB',
        { text: '1 – 2 TB NVMe + S3', options: { bold: true } },
      ],
    ];

    s.addTable(storageRows, {
      x: 0.48,
      y: 1.22,
      w: 12.37,
      colW: [2.75, 2.55, 2.35, 2.35, 2.37],
      fontFace: FONT,
      fontSize: 9.8,
      color: C.NAVY,
      border: { type: 'solid', pt: 0.75, color: C.SLATE_200 },
      valign: 'middle',
      rowH: [0.52, 0.54, 0.54, 0.54],
      fill: { color: C.WHITE },
    });

    addCard(
      s,
      pptx,
      0.48,
      3.65,
      6.05,
      3.28,
      'KEBUTUHAN BANDWIDTH INTERNET PER LOKASI',
      [
        'Kantor Pusat / Server On-Premise: Minimal 50 Mbps simetris (upload & download setara) dengan IP Publik Statis jika diakses dari cabang luar.',
        'Kantor Cabang / Gudang (5–20 staf): Minimal 20–30 Mbps stabil (latency < 80 ms ke server aplikasi).',
        'Salesman Lapangan (Mobile): Cukup jaringan 4G standar (~1–3 Mbps); konsumsi kuota hemat (~300–500 MB/bulan/salesman).',
        'Keunggulan Self-Hosted Asset: Seluruh CSS, font, dan grafik lokal terkompresi Gzip (~120 KB load pertama, lalu ter-cache browser).',
      ],
      { accent: C.BLUE, fontSize: 9.8 }
    );

    addCard(
      s,
      pptx,
      6.78,
      3.65,
      6.07,
      3.28,
      'OPTIMASI PERFORMA DATA JANGKA PANJANG',
      [
        'PostgreSQL Autovacuum & Index: Index komposit pada tenant_id, tanggal transaksi, status, SKU, dan batch FEFO menjaga query < 50 ms.',
        'Redis Cache Bertingkat: Metrik Dashboard & AR Aging di-cache per tenant + cabang + periode dan otomatis ter-invalidasi saat transaksi berubah.',
        'Kompresi Gambar Produk: Batasi ukuran upload gambar produk (maks 2–5 MB) dengan thumbnail otomatis agar tabel katalog tetap ringan.',
        'Arsip Log Berkala: Rotasi file log aplikasi (Laravel daily log 14–30 hari) agar partisi root server tidak pernah penuh.',
      ],
      { accent: C.EMERALD, fontSize: 9.8 }
    );

    addFooter(s, 6);
  }

  // =========================================================================
  // SLIDE 7: JARINGAN, DOMAIN, SSL & PORT FIREWALL
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Spesifikasi Jaringan, Domain, SSL & Firewall', 'Aturan port terbuka/tertutup, kebutuhan SSL HTTPS, SMTP email, dan whitelist domain opsional', '06 • JARINGAN & SSL', C.BLUE);

    const portRows = [
      [
        { text: 'Port / Layanan', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY } } },
        { text: 'Akses Publik?', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY }, align: 'center' } },
        { text: 'Fungsi & Aturan Firewall', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY } } },
      ],
      [
        { text: '443 / TCP (HTTPS)', options: { bold: true } },
        { text: 'TERBUKA (WAJIB)', options: { bold: true, color: C.EMERALD, align: 'center' } },
        'Akses utama aplikasi Web & Mobile API melalui Nginx + TLS 1.2/1.3 (SSL valid).',
      ],
      [
        { text: '80 / TCP (HTTP)', options: { bold: true } },
        { text: 'REDIRECT → 443', options: { bold: true, color: C.BLUE, align: 'center' } },
        'Hanya untuk redirect permanen (301) ke HTTPS & verifikasi sertifikat Let’s Encrypt.',
      ],
      [
        { text: '22 / TCP (SSH)', options: { bold: true } },
        { text: 'TERBATAS (VPN/IP)', options: { bold: true, color: C.AMBER, align: 'center' } },
        'Hanya dibuka untuk IP admin/VPN DevOps menggunakan SSH Key (matikan login password).',
      ],
      [
        { text: '5432 (PostgreSQL) & 6379 (Redis)', options: { bold: true } },
        { text: 'TERTUTUP TOTAL', options: { bold: true, color: C.RED, align: 'center' } },
        'Wajib hanya berjalan di jaringan internal Docker/VPC — DILARANG diekspos ke internet publik.',
      ],
      [
        { text: '9000 (PHP-FPM)', options: { bold: true } },
        { text: 'TERTUTUP TOTAL', options: { bold: true, color: C.RED, align: 'center' } },
        'Komunikasi internal antara container Nginx dan PHP-FPM saja.',
      ],
    ];

    s.addTable(portRows, {
      x: 0.48,
      y: 1.22,
      w: 12.37,
      colW: [3.1, 2.3, 6.97],
      fontFace: FONT,
      fontSize: 9.6,
      color: C.NAVY,
      border: { type: 'solid', pt: 0.75, color: C.SLATE_200 },
      valign: 'middle',
      rowH: [0.46, 0.48, 0.46, 0.48, 0.52, 0.44],
      fill: { color: C.WHITE },
    });

    addCard(
      s,
      pptx,
      0.48,
      4.32,
      6.05,
      2.62,
      'KEBUTUHAN DOMAIN, SSL & EMAIL (SMTP)',
      [
        'Domain Utama: Contoh https://erp.perusahaan.co.id (atau wildcard *.domain.co.id jika tiap tenant memakai subdomain khusus).',
        'Sertifikat SSL/TLS: Wajib aktif (Let’s Encrypt auto-renew, Cloudflare Origin SSL, atau SSL komersial).',
        'Layanan Email SMTP: Diperlukan untuk fitur Lupa & Reset Kata Sandi mandiri (contoh: Mailgun, AWS SES, Postmark, atau SMTP perusahaan).',
      ],
      { accent: C.BLUE, fontSize: 9.8 }
    );

    addCard(
      s,
      pptx,
      6.78,
      4.32,
      6.07,
      2.62,
      'AKSES KELUAR (OUTBOUND) OPSIONAL',
      [
        'Aplikasi Inti: 100% dapat berjalan di jaringan intranet/terisolasi tanpa dependensi CDN eksternal.',
        'Fitur Embed Tutorial (Opsional): Jika jaringan kantor memakai proxy/firewall ketat, izinkan akses HTTPS browser ke youtube.com, docs.google.com, canva.com, atau view.officeapps.live.com.',
        'NTP Sync: Pastikan waktu server tersinkronisasi (chrony/systemd-timesyncd) agar timestamp audit log & token akurat.',
      ],
      { accent: C.TEAL, fontSize: 9.8 }
    );

    addFooter(s, 7);
  }

  // =========================================================================
  // SLIDE 8: KEAMANAN, MULTI-TENANCY & HARDENING PRODUKSI
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Spesifikasi Keamanan, Multi-Tenant & Hardening', 'Kontrol keamanan bawaan aplikasi dan standar pengamanan server untuk lingkungan produksi', '07 • KEAMANAN', C.RED);

    addCard(
      s,
      pptx,
      0.48,
      1.22,
      6.05,
      5.7,
      'KEAMANAN BAWAAN APLIKASI (BUILT-IN)',
      [
        'Isolasi Multi-Tenant Ketat: Setiap query, cache Redis, sequence kode, dan file dibatasi tenant_id aktif; upaya override header X-Tenant-ID dari pengguna non-SuperAdmin otomatis ditolak.',
        'RBAC Granular: Setiap endpoint dilindungi middleware permission:<modul>.<aksi> dan guard khusus superadmin untuk panel platform & manajemen tutorial.',
        'Enkripsi & Proteksi Brute-Force: Password menggunakan Bcrypt 12 rounds; login, reset password, registrasi, dan API dilindungi Rate Limiting (throttle).',
        'Immutable Audit Trail & Stock Ledger: Jejak audit (audit_logs) dan mutasi stok (stock_ledger_entries) bersifat permanen (append-only, tidak dapat diubah/dihapus).',
        'Proteksi Validasi & Sanitasi: CSRF token aktif pada seluruh form web, normalisasi ketat URL embed (anti XSS/javascript:), serta pesan error ramah bahasa Indonesia (tanpa bocor SQL/stack trace).',
      ],
      { accent: C.RED, fontSize: 9.8 }
    );

    addCard(
      s,
      pptx,
      6.78,
      1.22,
      6.07,
      3.42,
      'HARDENING WAJIB SAAT GO-LIVE PRODUKSI',
      [
        'Set APP_ENV=production dan APP_DEBUG=false di .env (wajib agar tidak menampilkan trace debug & mematikan Quick Login demo).',
        'Ganti seluruh kredensial default: DB_PASSWORD, REDIS_PASSWORD (aktifkan requirepass), APP_KEY baru, dan kata sandi akun awal.',
        'Aktifkan Firewall OS (UFW / Cloud Security Group) + Fail2Ban untuk memblokir percobaan akses SSH ilegal.',
        'Gunakan user non-root (www) di dalam container dan izin file ketat (storage & bootstrap/cache writable oleh www saja).',
      ],
      { accent: C.AMBER, fontSize: 9.8 }
    );

    addCard(
      s,
      pptx,
      6.78,
      4.82,
      6.07,
      2.1,
      'MONITORING & HEALTH CHECK TERINTEGRASI',
      [
        'Endpoint Monitoring Bawaan: GET /health — memverifikasi koneksi PostgreSQL, Redis Cache, dan keterbacaan Storage secara real-time (HTTP 200 OK / 503).',
        'Hubungkan /health ke UptimeRobot, Grafana/Prometheus, atau Zabbix dengan alert otomatis (Email/Telegram/Slack) jika downtime > 1 menit.',
      ],
      { accent: C.EMERALD, fill: C.EMERALD_LIGHT, border: C.EMERALD, fontSize: 9.8 }
    );

    addFooter(s, 8);
  }

  // =========================================================================
  // SLIDE 9: BACKUP, DISASTER RECOVERY (RPO/RTO) & PEMELIHARAAN
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Strategi Backup, Disaster Recovery & Pemeliharaan', 'Perlindungan data transaksi keuangan & stok dengan target pemulihan (RPO & RTO) terukur', '08 • BACKUP & DR', C.TEAL);

    const drRows = [
      [
        { text: 'Komponen / Kebijakan', options: { bold: true, color: C.WHITE, fill: { color: C.NAVY } } },
        { text: 'Tier Minimum', options: { bold: true, color: C.WHITE, fill: { color: C.SLATE_600 }, align: 'center' } },
        { text: 'Tier Rekomendasi', options: { bold: true, color: C.WHITE, fill: { color: C.BLUE }, align: 'center' } },
        { text: 'Tier Enterprise (HA)', options: { bold: true, color: C.WHITE, fill: { color: C.PURPLE }, align: 'center' } },
      ],
      [
        { text: 'Backup Database PostgreSQL', options: { bold: true } },
        'pg_dump harian otomatis\n(01:00 WIB)',
        'pg_dump harian + snapshot\nvolume per 12 jam',
        'Continuous WAL Archiving (PITR)\n+ Replikasi Multi-AZ',
      ],
      [
        { text: 'Backup File & Media (storage)', options: { bold: true } },
        'Sinkronisasi harian ke disk\nsekunder / cloud',
        'Rclone / S3 sync harian\nterenkripsi (Off-site)',
        'Object Storage S3/GCS dengan\nVersioning & Cross-Region',
      ],
      [
        { text: 'Retensi Arsip Backup', options: { bold: true } },
        '14 Hari terakhir',
        '30 Hari harian + 6 Bulanan',
        '90 Hari harian + 1–5 Tahun arsip',
      ],
      [
        { text: 'Target RPO (Maks Data Hilang)', options: { bold: true } },
        '≤ 24 Jam',
        '≤ 6 – 12 Jam',
        '≤ 5 – 15 Menit (PITR)',
      ],
      [
        { text: 'Target RTO (Waktu Pulih)', options: { bold: true } },
        '≤ 4 Jam',
        '≤ 1 – 2 Jam',
        '≤ 15 – 30 Menit (Failover)',
      ],
    ];

    s.addTable(drRows, {
      x: 0.48,
      y: 1.22,
      w: 12.37,
      colW: [3.15, 2.95, 3.1, 3.17],
      fontFace: FONT,
      fontSize: 9.6,
      color: C.NAVY,
      border: { type: 'solid', pt: 0.75, color: C.SLATE_200 },
      valign: 'middle',
      rowH: [0.48, 0.56, 0.56, 0.46, 0.46, 0.46],
      fill: { color: C.WHITE },
    });

    addCard(
      s,
      pptx,
      0.48,
      4.42,
      12.37,
      2.52,
      'SOP PEMELIHARAAN BERKALA (MAINTENANCE SCHEDULE)',
      [
        'Harian (Otomatis): Verifikasi backup sukses + monitoring ruang disk (alert jika > 80%), RAM, CPU, dan antrean failed_jobs Laravel.',
        'Mingguan: Tinjau log error aplikasi, jejak audit keamanan (login gagal berulang), serta status layanan queue_worker & scheduler.',
        'Bulanan: Update security patch OS server & Docker image pada jendela maintenance terjadwal (di luar jam operasional).',
        'Triwulanan (Wajib): Uji coba restore backup database ke server staging untuk memastikan file backup 100% valid dan siap pakai saat darurat.',
      ],
      { accent: C.TEAL, fontSize: 9.8 }
    );

    addFooter(s, 9);
  }

  // =========================================================================
  // SLIDE 10: ESTIMASI BIAYA & CHECKLIST KESIAPAN GO-LIVE
  // =========================================================================
  {
    const s = pptx.addSlide();
    addHeader(s, pptx, 'Indikasi Biaya Infrastruktur & Checklist Go-Live', 'Estimasi anggaran cloud bulanan sebagai referensi manajemen serta daftar verifikasi akhir sebelum rilis', '09 • GO-LIVE', C.BLUE);

    // 3 Cost Cards on top
    const costCards = [
      {
        x: 0.48,
        title: 'TIER MINIMUM (PILOT)',
        price: 'Rp 350 rb – 700 rb / bln',
        sub: '(~$20 – $45 / bulan)',
        accent: C.SLATE_600,
        bg: C.WHITE,
        items: ['1 VPS Cloud 2 vCPU / 4 GB RAM / 60 GB NVMe', 'Backup otomatis VPS + SSL Let’s Encrypt gratis', 'Cocok untuk uji coba / 1 cabang operasional'],
      },
      {
        x: 4.68,
        title: 'TIER REKOMENDASI (PRODUKSI)',
        price: 'Rp 1,5 jt – 3,5 jt / bln',
        sub: '(~$95 – $220 / bulan)',
        accent: C.BLUE,
        bg: C.BLUE_LIGHT,
        items: ['VPS 4–8 vCPU / 8–16 GB RAM + Managed DB/Backup', 'SMTP Email Transaksional + Storage S3 Backup', 'Cocok untuk operasional aktif 3–15 cabang'],
      },
      {
        x: 8.88,
        title: 'TIER ENTERPRISE (MULTI-TENANT)',
        price: 'Rp 6 jt – 18 jt+ / bln',
        sub: '(~$380 – $1.150+ / bulan)',
        accent: C.PURPLE,
        bg: C.PURPLE_LIGHT,
        items: ['Multi-Node App + Load Balancer + WAF', 'Managed PostgreSQL HA + Redis Cluster', 'Cocok untuk 150–1.000+ user & SLA 99.9%'],
      },
    ];

    costCards.forEach((c) => {
      s.addShape(pptx.ShapeType.roundRect, {
        x: c.x,
        y: 1.2,
        w: 3.97,
        h: 2.75,
        fill: { color: c.bg },
        line: { color: c.accent, pt: 1.2 },
        rectRadius: 0.08,
      });
      s.addShape(pptx.ShapeType.rect, { x: c.x, y: 1.2, w: 3.97, h: 0.38, fill: { color: c.accent }, line: { type: 'none' } });
      s.addText(c.title, { x: c.x + 0.12, y: 1.24, w: 3.73, h: 0.3, fontFace: FONT, fontSize: 9.5, bold: true, color: C.WHITE, align: 'center', valign: 'middle', margin: 0 });
      s.addText(c.price, { x: c.x + 0.14, y: 1.66, w: 3.69, h: 0.36, fontFace: FONT, fontSize: 14, bold: true, color: C.NAVY, align: 'center', margin: 0 });
      s.addText(c.sub, { x: c.x + 0.14, y: 2.02, w: 3.69, h: 0.22, fontFace: FONT, fontSize: 9, color: C.SLATE_600, align: 'center', margin: 0 });
      s.addText(
        c.items.map((it) => ({ text: `✓  ${it}`, options: { breakLine: true, paraSpaceAfter: 5 } })),
        { x: c.x + 0.16, y: 2.34, w: 3.65, h: 1.5, fontFace: FONT, fontSize: 9.2, color: C.SLATE_800, margin: 0 }
      );
    });

    // Bottom Go-Live Checklist
    s.addShape(pptx.ShapeType.roundRect, {
      x: 0.48,
      y: 4.18,
      w: 12.37,
      h: 2.78,
      fill: { color: C.WHITE },
      line: { color: C.SLATE_200, pt: 1 },
      rectRadius: 0.08,
    });
    s.addShape(pptx.ShapeType.rect, { x: 0.48, y: 4.18, w: 12.37, h: 0.42, fill: { color: C.NAVY }, line: { type: 'none' } });
    s.addText('CHECKLIST 8 POIN KESIAPAN GO-LIVE PRODUKSI', {
      x: 0.68,
      y: 4.24,
      w: 11.9,
      h: 0.3,
      fontFace: FONT,
      fontSize: 10.5,
      bold: true,
      color: C.WHITE,
      valign: 'middle',
      margin: 0,
    });

    const leftChecks = [
      '1. Server OS, Docker Engine & Compose terpasang dengan firewall hanya membuka port 80/443.',
      '2. Domain & sertifikat SSL HTTPS aktif tanpa peringatan browser.',
      '3. Konfigurasi .env produksi terverifikasi (APP_ENV=production, APP_DEBUG=false, password kuat, SMTP aktif).',
      '4. Migrasi database, build aset lokal (npm run build), dan cache config/route berhasil dijalankan.',
    ];
    const rightChecks = [
      '5. Container sales_queue_worker dan sales_scheduler berjalan stabil (status Up / healthy).',
      '6. Endpoint GET /health mengembalikan HTTP 200 OK dan terhubung ke monitoring uptime.',
      '7. Jadwal backup otomatis PostgreSQL + storage aktif dan sudah diuji restore.',
      '8. Akun Super Admin & Master Data awal (Cabang, Gudang, Produk, Harga, Pelanggan) selesai UAT.',
    ];

    s.addText(
      leftChecks.map((t) => ({ text: `☐  ${t}`, options: { breakLine: true, paraSpaceAfter: 7 } })),
      { x: 0.68, y: 4.72, w: 5.9, h: 2.12, fontFace: FONT, fontSize: 9.5, color: C.NAVY, margin: 0 }
    );
    s.addText(
      rightChecks.map((t) => ({ text: `☐  ${t}`, options: { breakLine: true, paraSpaceAfter: 7 } })),
      { x: 6.78, y: 4.72, w: 5.9, h: 2.12, fontFace: FONT, fontSize: 9.5, color: C.NAVY, margin: 0 }
    );

    addFooter(s, 10);
  }

  fs.mkdirSync(path.dirname(OUT_FILE), { recursive: true });
  await pptx.writeFile({ fileName: OUT_FILE });
  const sizeKb = Math.round(fs.statSync(OUT_FILE).size / 1024);
  console.log(`[OK] Generated ${path.relative(ROOT_DIR, OUT_FILE)} (${TOTAL_SLIDES} slides, ${sizeKb} KB)`);
}

buildDeck().catch((err) => {
  console.error('Gagal membuat PPTX spesifikasi deployment:', err);
  process.exit(1);
});
