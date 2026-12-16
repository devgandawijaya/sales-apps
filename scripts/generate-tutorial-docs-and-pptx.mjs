#!/usr/bin/env node
/**
 * Generator Terpadu Dokumentasi Alur Modul (.md) & Presentasi Tutorial (.pptx) per Modul.
 *
 * Sumber data tunggal: docs/tutorial-ppt/modules/modul-*.json
 * Output:
 *   1. docs/tutorial-ppt/pptx/Modul_XX_*.pptx  (8 deck presentasi 16:9 siap pakai)
 *   2. docs/tutorial-ppt/modul-XX-*.md         (8 dokumen panduan langkah-demi-langkah)
 *   3. docs/tutorial-ppt/README.md             (Indeks Utama + Checklist Screenshot)
 *
 * Jika screenshot asli diletakkan di docs/tutorial-ppt/screenshots/<nama>.png,
 * gambar otomatis disisipkan ke dalam slide PPTX yang sesuai.
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import PptxGenJS from 'pptxgenjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');

const MODULES_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'modules');
const SCREENSHOTS_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'screenshots');
const OUTPUT_DOCS_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt');
const OUTPUT_PPTX_DIR = path.join(OUTPUT_DOCS_DIR, 'pptx');

const FONT = 'Segoe UI';
const C = {
  DARK: '0F172A',
  SLATE_800: '1E293B',
  SLATE_600: '475569',
  SLATE_400: '94A3B8',
  SLATE_200: 'E2E8F0',
  SLATE_100: 'F1F5F9',
  BG: 'F8FAFC',
  WHITE: 'FFFFFF',
  RED: 'DC2626',
  RED_BG: 'FEF2F2',
  SKY: '0284C7',
  SKY_BG: 'F0F9FF',
  AMBER: 'D97706',
  AMBER_BG: 'FFFBEB',
  EMERALD: '059669',
  EMERALD_BG: 'ECFDF5',
};

function extractScreenshotFilename(tag) {
  const m = String(tag || '').match(/\[SCREENSHOT:\s*([^\]]+)\]/i);
  return m ? m[1].trim() : null;
}

function addFooter(slide, mod, slideNo, totalSlides) {
  slide.addText(`${mod.module_name}  •  ${mod.version}`, {
    x: 0.45,
    y: 7.15,
    w: 9.5,
    h: 0.26,
    fontFace: FONT,
    fontSize: 8.5,
    color: C.SLATE_600,
    margin: 0,
  });
  slide.addText(`Slide ${slideNo} / ${totalSlides}`, {
    x: 10.5,
    y: 7.15,
    w: 2.38,
    h: 0.26,
    fontFace: FONT,
    fontSize: 8.5,
    bold: true,
    color: C.SLATE_600,
    align: 'right',
    margin: 0,
  });
}

function buildCoverSlide(pptx, mod, accent, totalSlides) {
  const slide = pptx.addSlide();
  slide.background = { color: C.DARK };

  // Left vertical accent stripe & right side info panel
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 0.24, h: 7.5, fill: { color: accent }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x: 10.6, y: 0, w: 2.733, h: 7.5, fill: { color: C.SLATE_800 }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x: 10.6, y: 0, w: 0.06, h: 7.5, fill: { color: accent }, line: { type: 'none' } });

  // Module pill badge
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.75,
    y: 0.85,
    w: 2.1,
    h: 0.44,
    fill: { color: accent },
    line: { type: 'none' },
    rectRadius: 0.15,
  });
  slide.addText(`MODUL ${mod.module_no}`, {
    x: 0.75,
    y: 0.85,
    w: 2.1,
    h: 0.44,
    fontFace: FONT,
    fontSize: 12,
    bold: true,
    color: C.WHITE,
    align: 'center',
    valign: 'middle',
    margin: 0,
  });

  // Main Title & Guide Subtitle
  slide.addText(mod.module_name, {
    x: 0.75,
    y: 1.52,
    w: 9.4,
    h: 1.75,
    fontFace: FONT,
    fontSize: 30,
    bold: true,
    color: C.WHITE,
    valign: 'top',
    margin: 0,
  });
  slide.addText(mod.guide_title, {
    x: 0.75,
    y: 3.35,
    w: 9.2,
    h: 1.0,
    fontFace: FONT,
    fontSize: 15,
    color: C.SLATE_200,
    valign: 'top',
    margin: 0,
  });

  // Metadata card
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.75,
    y: 4.75,
    w: 9.4,
    h: 1.7,
    fill: { color: C.SLATE_800 },
    line: { color: C.SLATE_600, pt: 1 },
    rectRadius: 0.08,
  });
  slide.addText('TARGET ROLE PENGGUNA', {
    x: 1.0,
    y: 4.92,
    w: 5.8,
    h: 0.28,
    fontFace: FONT,
    fontSize: 9.5,
    bold: true,
    color: C.SLATE_400,
    margin: 0,
  });
  slide.addText(mod.target_roles, {
    x: 1.0,
    y: 5.24,
    w: 5.9,
    h: 1.05,
    fontFace: FONT,
    fontSize: 12,
    bold: true,
    color: C.WHITE,
    valign: 'top',
    margin: 0,
  });

  slide.addText('VERSI & CAKUPAN', {
    x: 7.2,
    y: 4.92,
    w: 2.75,
    h: 0.28,
    fontFace: FONT,
    fontSize: 9.5,
    bold: true,
    color: C.SLATE_400,
    margin: 0,
  });
  slide.addText(`${mod.version}\n${mod.steps.length} Langkah Praktis (${totalSlides} Slide)`, {
    x: 7.2,
    y: 5.24,
    w: 2.75,
    h: 1.05,
    fontFace: FONT,
    fontSize: 11.5,
    color: C.SLATE_200,
    valign: 'top',
    margin: 0,
  });

  // Right column highlights
  slide.addText('PANDUAN KLIEN', {
    x: 10.9,
    y: 1.15,
    w: 2.15,
    h: 0.35,
    fontFace: FONT,
    fontSize: 10,
    bold: true,
    color: C.SLATE_400,
    margin: 0,
  });
  slide.addText(
    '• Alur langkah demi langkah\n\n• 1 slide = 1 aksi spesifik\n\n• Penanda panah & sorotan UI\n\n• Contoh input & validasi bisnis',
    {
      x: 10.9,
      y: 1.62,
      w: 2.15,
      h: 3.4,
      fontFace: FONT,
      fontSize: 10.5,
      color: C.SLATE_200,
      valign: 'top',
      margin: 0,
    }
  );

  slide.addText('Enterprise Multi-Branch Sales & Distribution SaaS  •  Materi Pelatihan & Demo End-User', {
    x: 0.75,
    y: 6.9,
    w: 9.5,
    h: 0.32,
    fontFace: FONT,
    fontSize: 9.5,
    color: C.SLATE_400,
    margin: 0,
  });
}

function buildOverviewSlide(pptx, mod, accent, totalSlides) {
  const slide = pptx.addSlide();
  slide.background = { color: C.BG };

  // Header
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 13.333, h: 0.92, fill: { color: C.DARK }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0.92, w: 13.333, h: 0.06, fill: { color: accent }, line: { type: 'none' } });

  slide.addText('Fungsi & Isi Modul', {
    x: 0.45,
    y: 0.14,
    w: 9.8,
    h: 0.4,
    fontFace: FONT,
    fontSize: 21,
    bold: true,
    color: C.WHITE,
    margin: 0,
  });
  slide.addText(mod.module_name, {
    x: 0.45,
    y: 0.56,
    w: 9.8,
    h: 0.28,
    fontFace: FONT,
    fontSize: 11,
    color: C.SLATE_200,
    margin: 0,
  });

  slide.addShape(pptx.ShapeType.roundRect, {
    x: 11.15,
    y: 0.23,
    w: 1.72,
    h: 0.44,
    fill: { color: accent },
    line: { type: 'none' },
    rectRadius: 0.15,
  });
  slide.addText(`MODUL ${mod.module_no}`, {
    x: 11.15,
    y: 0.23,
    w: 1.72,
    h: 0.44,
    fontFace: FONT,
    fontSize: 11,
    bold: true,
    color: C.WHITE,
    align: 'center',
    valign: 'middle',
    margin: 0,
  });

  // Purpose Card
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.45,
    y: 1.18,
    w: 12.43,
    h: 1.45,
    fill: { color: C.WHITE },
    line: { color: C.SLATE_200, pt: 1 },
    rectRadius: 0.06,
  });
  slide.addShape(pptx.ShapeType.rect, { x: 0.45, y: 1.18, w: 0.12, h: 1.45, fill: { color: accent }, line: { type: 'none' } });
  slide.addText('RINGKASAN KEGUNAAN MODUL', {
    x: 0.72,
    y: 1.28,
    w: 11.9,
    h: 0.28,
    fontFace: FONT,
    fontSize: 10,
    bold: true,
    color: accent,
    margin: 0,
  });
  slide.addText(mod.overview.purpose, {
    x: 0.72,
    y: 1.58,
    w: 11.95,
    h: 0.96,
    fontFace: FONT,
    fontSize: 12,
    color: C.DARK,
    valign: 'top',
    margin: 0,
  });

  // Left Card: Sub-Features
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.45,
    y: 2.85,
    w: 6.08,
    h: 4.12,
    fill: { color: C.WHITE },
    line: { color: C.SLATE_200, pt: 1 },
    rectRadius: 0.06,
  });
  slide.addShape(pptx.ShapeType.rect, { x: 0.45, y: 2.85, w: 6.08, h: 0.45, fill: { color: C.SLATE_100 }, line: { type: 'none' } });
  slide.addText('DAFTAR SUB-FITUR & HALAMAN', {
    x: 0.65,
    y: 2.93,
    w: 5.7,
    h: 0.28,
    fontFace: FONT,
    fontSize: 10.5,
    bold: true,
    color: C.DARK,
    margin: 0,
  });
  const subRuns = mod.overview.sub_features.map((item) => ({
    text: `▸  ${item}`,
    options: { breakLine: true, paraSpaceAfter: 7 },
  }));
  slide.addText(subRuns, {
    x: 0.65,
    y: 3.42,
    w: 5.7,
    h: 3.42,
    fontFace: FONT,
    fontSize: 10.5,
    color: C.SLATE_800,
    valign: 'top',
    margin: 0,
  });

  // Right Card: Prerequisites
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 6.8,
    y: 2.85,
    w: 6.08,
    h: 4.12,
    fill: { color: C.WHITE },
    line: { color: C.SLATE_200, pt: 1 },
    rectRadius: 0.06,
  });
  slide.addShape(pptx.ShapeType.rect, { x: 6.8, y: 2.85, w: 6.08, h: 0.45, fill: { color: C.SLATE_100 }, line: { type: 'none' } });
  slide.addText('KONDISI & DATA AWAL (PRASYARAT)', {
    x: 7.0,
    y: 2.93,
    w: 5.7,
    h: 0.28,
    fontFace: FONT,
    fontSize: 10.5,
    bold: true,
    color: C.DARK,
    margin: 0,
  });
  const preRuns = mod.overview.prerequisites.map((item, idx) => ({
    text: `${idx + 1}.  ${item}`,
    options: { breakLine: true, paraSpaceAfter: 8 },
  }));
  slide.addText(preRuns, {
    x: 7.0,
    y: 3.42,
    w: 5.7,
    h: 2.6,
    fontFace: FONT,
    fontSize: 10.5,
    color: C.SLATE_800,
    valign: 'top',
    margin: 0,
  });

  slide.addShape(pptx.ShapeType.roundRect, {
    x: 7.0,
    y: 6.18,
    w: 5.68,
    h: 0.58,
    fill: { color: C.SKY_BG },
    line: { color: C.SKY, pt: 1 },
    rectRadius: 0.08,
  });
  slide.addText(`Total Alur Operasional: ${mod.steps.length} Langkah Detail Berurutan (Slide 3 – ${totalSlides})`, {
    x: 7.12,
    y: 6.22,
    w: 5.44,
    h: 0.5,
    fontFace: FONT,
    fontSize: 10,
    bold: true,
    color: C.SKY,
    valign: 'middle',
    margin: 0,
  });

  addFooter(slide, mod, 2, totalSlides);
}

function buildStepSlide(pptx, mod, step, accent, slideNo, totalSlides) {
  const slide = pptx.addSlide();
  slide.background = { color: C.BG };
  const totalSteps = mod.steps.length;

  // Header
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 13.333, h: 0.92, fill: { color: C.WHITE }, line: { type: 'none' } });
  slide.addShape(pptx.ShapeType.rect, { x: 0, y: 0.92, w: 13.333, h: 0.05, fill: { color: accent }, line: { type: 'none' } });

  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.45,
    y: 0.19,
    w: 1.75,
    h: 0.52,
    fill: { color: accent },
    line: { type: 'none' },
    rectRadius: 0.14,
  });
  slide.addText(`LANGKAH ${step.step_no} / ${totalSteps}`, {
    x: 0.45,
    y: 0.19,
    w: 1.75,
    h: 0.52,
    fontFace: FONT,
    fontSize: 10.5,
    bold: true,
    color: C.WHITE,
    align: 'center',
    valign: 'middle',
    margin: 0,
  });

  slide.addText(step.title, {
    x: 2.35,
    y: 0.14,
    w: 6.75,
    h: 0.64,
    fontFace: FONT,
    fontSize: 15,
    bold: true,
    color: C.DARK,
    valign: 'middle',
    margin: 0,
  });

  // Screen & Route pill
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 9.25,
    y: 0.14,
    w: 3.63,
    h: 0.64,
    fill: { color: C.SLATE_100 },
    line: { color: C.SLATE_200, pt: 1 },
    rectRadius: 0.08,
  });
  slide.addText(step.screen_name, {
    x: 9.38,
    y: 0.17,
    w: 3.38,
    h: 0.3,
    fontFace: FONT,
    fontSize: 8.8,
    bold: true,
    color: C.DARK,
    margin: 0,
  });
  slide.addText(`URL: ${step.route}`, {
    x: 9.38,
    y: 0.47,
    w: 3.38,
    h: 0.26,
    fontFace: FONT,
    fontSize: 8.2,
    color: accent,
    margin: 0,
  });

  // Left Column: Screenshot Frame (or embedded PNG if present)
  const shotFile = extractScreenshotFilename(step.screenshot);
  const shotPath = shotFile ? path.join(SCREENSHOTS_DIR, shotFile) : null;
  if (shotPath && fs.existsSync(shotPath)) {
    slide.addShape(pptx.ShapeType.roundRect, {
      x: 0.45,
      y: 1.12,
      w: 6.45,
      h: 3.9,
      fill: { color: C.WHITE },
      line: { color: C.SLATE_200, pt: 1 },
      rectRadius: 0.06,
    });
    slide.addImage({
      path: shotPath,
      x: 0.53,
      y: 1.2,
      w: 6.29,
      h: 3.74,
      sizing: { type: 'contain', w: 6.29, h: 3.74 },
    });
  } else {
    slide.addShape(pptx.ShapeType.roundRect, {
      x: 0.45,
      y: 1.12,
      w: 6.45,
      h: 3.9,
      fill: { color: C.SLATE_100 },
      line: { color: C.SLATE_400, pt: 1.5, dashType: 'dash' },
      rectRadius: 0.06,
    });
    slide.addText('PLACEHOLDER TANGKAPAN LAYAR', {
      x: 0.65,
      y: 1.92,
      w: 6.05,
      h: 0.34,
      fontFace: FONT,
      fontSize: 10,
      bold: true,
      color: C.SLATE_600,
      align: 'center',
      margin: 0,
    });
    slide.addText(step.screenshot, {
      x: 0.65,
      y: 2.38,
      w: 6.05,
      h: 0.5,
      fontFace: FONT,
      fontSize: 13.5,
      bold: true,
      color: accent,
      align: 'center',
      margin: 0,
    });
    slide.addText(`Layar: ${step.screen_name}\nRute: ${step.route}`, {
      x: 0.75,
      y: 3.02,
      w: 5.85,
      h: 0.72,
      fontFace: FONT,
      fontSize: 10,
      color: C.SLATE_600,
      align: 'center',
      margin: 0,
    });
    slide.addText(
      'Tip: Simpan file PNG sesuai nama di atas ke docs/tutorial-ppt/screenshots/ lalu jalankan ulang generator.',
      {
        x: 0.75,
        y: 4.35,
        w: 5.85,
        h: 0.45,
        fontFace: FONT,
        fontSize: 8.5,
        color: C.SLATE_400,
        align: 'center',
        margin: 0,
      }
    );
  }

  // Left Column: Arrow & Highlight Guide
  slide.addShape(pptx.ShapeType.roundRect, {
    x: 0.45,
    y: 5.14,
    w: 6.45,
    h: 1.92,
    fill: { color: C.RED_BG },
    line: { color: C.RED, pt: 1 },
    rectRadius: 0.06,
  });
  slide.addShape(pptx.ShapeType.rect, { x: 0.45, y: 5.14, w: 0.12, h: 1.92, fill: { color: C.RED }, line: { type: 'none' } });
  slide.addText('PANDUAN PENANDA PANAH & SOROTAN UI', {
    x: 0.7,
    y: 5.21,
    w: 6.05,
    h: 0.26,
    fontFace: FONT,
    fontSize: 9.2,
    bold: true,
    color: C.RED,
    margin: 0,
  });
  const ag = step.arrow_guide;
  slide.addText(
    [
      { text: 'Elemen Tujuan: ', options: { bold: true, color: C.DARK } },
      { text: `${ag.target_element}`, options: { color: C.SLATE_800, breakLine: true, paraSpaceAfter: 4 } },
      { text: 'Posisi di Layar: ', options: { bold: true, color: C.DARK } },
      { text: `${ag.position}`, options: { color: C.SLATE_800, breakLine: true, paraSpaceAfter: 4 } },
      { text: 'Arah Panah: ', options: { bold: true, color: C.DARK } },
      { text: `${ag.direction}`, options: { color: C.SLATE_800 } },
    ],
    {
      x: 0.7,
      y: 5.5,
      w: 6.05,
      h: 1.5,
      fontFace: FONT,
      fontSize: 9.2,
      valign: 'top',
      margin: 0,
    }
  );

  // Right Column: 4 Stacked Instruction Cards
  const ins = step.instruction;
  const cards = [
    { top: 1.12, h: 1.55, title: '1. AKSI / INSTRUKSI DETAIL', body: ins.action, bg: C.WHITE, bar: accent, border: C.SLATE_200 },
    { top: 2.79, h: 1.3, title: '2. CONTOH INPUT', body: ins.example_input, bg: C.SKY_BG, bar: C.SKY, border: C.SKY },
    { top: 4.21, h: 1.4, title: '3. VALIDASI & PERINGATAN', body: ins.validation, bg: C.AMBER_BG, bar: C.AMBER, border: C.AMBER },
    { top: 5.73, h: 1.33, title: '4. RESPONS SISTEM', body: ins.system_response, bg: C.EMERALD_BG, bar: C.EMERALD, border: C.EMERALD },
  ];

  for (const card of cards) {
    slide.addShape(pptx.ShapeType.roundRect, {
      x: 7.1,
      y: card.top,
      w: 5.78,
      h: card.h,
      fill: { color: card.bg },
      line: { color: card.border, pt: 0.8 },
      rectRadius: 0.06,
    });
    slide.addShape(pptx.ShapeType.rect, { x: 7.1, y: card.top, w: 0.11, h: card.h, fill: { color: card.bar }, line: { type: 'none' } });
    slide.addText(card.title, {
      x: 7.32,
      y: card.top + 0.07,
      w: 5.42,
      h: 0.24,
      fontFace: FONT,
      fontSize: 8.8,
      bold: true,
      color: card.bar,
      margin: 0,
    });
    slide.addText(card.body, {
      x: 7.32,
      y: card.top + 0.33,
      w: 5.42,
      h: card.h - 0.39,
      fontFace: FONT,
      fontSize: 9.8,
      color: C.DARK,
      valign: 'top',
      margin: 0,
    });
  }

  addFooter(slide, mod, slideNo, totalSlides);
}

async function generateModulePptx(mod) {
  const pptx = new PptxGenJS();
  pptx.layout = 'LAYOUT_WIDE';
  pptx.author = 'Enterprise Multi-Branch Sales & Distribution SaaS';
  pptx.title = mod.module_name;
  pptx.subject = mod.guide_title;

  const accent = (mod.accent_hex || '1D4ED8').replace(/^#/, '');
  const totalSlides = 2 + mod.steps.length;

  buildCoverSlide(pptx, mod, accent, totalSlides);
  buildOverviewSlide(pptx, mod, accent, totalSlides);
  mod.steps.forEach((step, idx) => {
    buildStepSlide(pptx, mod, step, accent, idx + 3, totalSlides);
  });

  fs.mkdirSync(OUTPUT_PPTX_DIR, { recursive: true });
  const outPath = path.join(OUTPUT_PPTX_DIR, mod.pptx_filename);
  await pptx.writeFile({ fileName: outPath });
  return outPath;
}

function buildModuleMarkdown(mod) {
  const totalSlides = 2 + mod.steps.length;
  const lines = [];

  lines.push(`# ${mod.module_name}`);
  lines.push('');
  lines.push(`> **Deck PPTX Terkait:** [\`pptx/${mod.pptx_filename}\`](./pptx/${mod.pptx_filename})  `);
  lines.push(`> **Total Slide:** ${totalSlides} Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + ${mod.steps.length} Slide Langkah Detail)`);
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Slide 1 — Cover Modul');
  lines.push('');
  lines.push('| Atribut | Isi |');
  lines.push('| :--- | :--- |');
  lines.push(`| **Nama Modul** | ${mod.module_name} |`);
  lines.push(`| **Judul Panduan / Demo** | ${mod.guide_title} |`);
  lines.push(`| **Target Role User** | ${mod.target_roles} |`);
  lines.push(`| **Versi** | ${mod.version} |`);
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Slide 2 — Fungsi & Isi Modul');
  lines.push('');
  lines.push('### Ringkasan Kegunaan Modul');
  lines.push(mod.overview.purpose);
  lines.push('');
  lines.push('### Daftar Sub-Fitur / Halaman');
  for (const item of mod.overview.sub_features) {
    lines.push(`- ${item}`);
  }
  lines.push('');
  lines.push('### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)');
  mod.overview.prerequisites.forEach((item, idx) => {
    lines.push(`${idx + 1}. ${item}`);
  });
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)');
  lines.push('');

  mod.steps.forEach((step, idx) => {
    const slideNo = idx + 3;
    lines.push(`### Slide ${slideNo} — Langkah ${step.step_no}: ${step.title}`);
    lines.push('');
    lines.push(`- **Nama Layar / Halaman:** ${step.screen_name} (\`${step.route}\`)`);
    lines.push(`- **Referensi Screenshot:** \`${step.screenshot}\``);
    lines.push('');
    lines.push('#### Panduan Penanda Panah & Sorotan UI');
    lines.push(`- **Elemen UI Tujuan:** ${step.arrow_guide.target_element}`);
    lines.push(`- **Posisi / Label di Layar:** ${step.arrow_guide.position}`);
    lines.push(`- **Arah & Tujuan Panah:** ${step.arrow_guide.direction}`);
    lines.push('');
    lines.push('#### Instruksi Langkah Detail');
    lines.push(`1. **Aksi yang Dilakukan:** ${step.instruction.action}`);
    lines.push(`2. **Contoh Input:** ${step.instruction.example_input}`);
    lines.push(`3. **Validasi / Peringatan:** ${step.instruction.validation}`);
    lines.push(`4. **Respons Sistem Setelahnya:** ${step.instruction.system_response}`);
    lines.push('');
    lines.push('---');
    lines.push('');
  });

  return lines.join('\n');
}

function buildMasterIndexMarkdown(modules) {
  const totalSteps = modules.reduce((sum, m) => sum + m.steps.length, 0);
  const totalSlides = modules.reduce((sum, m) => sum + 2 + m.steps.length, 0);

  const lines = [];
  lines.push('# Dokumentasi Alur Modul & Materi Presentasi Tutorial Klien (PPT per Modul)');
  lines.push('');
  lines.push('Dokumentasi ini memetakan seluruh alur operasional aplikasi **Enterprise Multi-Branch Sales & Distribution SaaS** menjadi **8 Modul Terpisah** (**1 Modul = 1 Deck PPTX**). Setiap deck diawali dengan **Slide 1: Cover Modul** dan **Slide 2: Fungsi & Isi Modul**, diikuti langkah-langkah operasional atomik (**1 langkah = 1 aksi spesifik**) lengkap dengan referensi screenshot, panduan panah/sorotan UI, contoh input, validasi bisnis, dan respons sistem.');
  lines.push('');
  lines.push(`- **Total Modul / Deck PPT:** ${modules.length} Deck`);
  lines.push(`- **Total Langkah Operasional:** ${totalSteps} Langkah`);
  lines.push(`- **Total Slide Keseluruhan:** ${totalSlides} Slide (Format Widescreen 16:9)`);
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Pemetaan Daftar Modul & File Hasil');
  lines.push('');
  lines.push('| No | Nama Modul | Target Role Utama | Langkah | Total Slide | Panduan Markdown | File Presentasi (.pptx) |');
  lines.push('| :---: | :--- | :--- | :---: | :---: | :--- | :--- |');
  for (const mod of modules) {
    const slides = 2 + mod.steps.length;
    lines.push(
      `| **${mod.module_no}** | ${mod.module_name} | ${mod.target_roles} | ${mod.steps.length} | ${slides} | [\`${mod.slug}.md\`](./${mod.slug}.md) | [\`${mod.pptx_filename}\`](./pptx/${mod.pptx_filename}) |`
    );
  }
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Cara Regenerasi Otomatis Deck `.pptx` (Dengan atau Tanpa Screenshot Asli)');
  lines.push('');
  lines.push('Seluruh deck `.pptx` dan dokumentasi Markdown dibuat dari sumber data tunggal JSON pada `docs/tutorial-ppt/modules/modul-01.json` s/d `modul-08.json`.');
  lines.push('');
  lines.push('### Opsi A — Menggunakan Node.js (Tersedia Langsung di Proyek Ini)');
  lines.push('```bash');
  lines.push('npm run generate:ppt');
  lines.push('```');
  lines.push('');
  lines.push('### Opsi B — Menggunakan Python (`python-pptx`)');
  lines.push('```bash');
  lines.push('pip install python-pptx');
  lines.push('python scripts/generate_tutorial_pptx.py');
  lines.push('```');
  lines.push('');
  lines.push('### Menyisipkan Screenshot Asli Secara Otomatis');
  lines.push('1. Ambil tangkapan layar aplikasi sesuai daftar nama file di bawah ini dan simpan ke folder `docs/tutorial-ppt/screenshots/`.');
  lines.push('2. Jalankan kembali salah satu perintah generator di atas (`npm run generate:ppt` atau `python scripts/generate_tutorial_pptx.py`).');
  lines.push('3. Generator otomatis mengganti bingkai placeholder `[SCREENSHOT: ...]` dengan gambar PNG asli pada slide yang sesuai.');
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Daftar Lengkap Referensi Screenshot (62 Layar)');
  lines.push('');
  for (const mod of modules) {
    lines.push(`### ${mod.module_name}`);
    lines.push('');
    lines.push('| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |');
    lines.push('| :---: | :--- | :--- | :--- |');
    for (const step of mod.steps) {
      const fname = extractScreenshotFilename(step.screenshot) || step.screenshot;
      lines.push(`| ${step.step_no} | \`${fname}\` | ${step.screen_name} (\`${step.route}\`) | ${step.arrow_guide.target_element} |`);
    }
    lines.push('');
  }

  return lines.join('\n');
}

async function main() {
  const files = fs
    .readdirSync(MODULES_DIR)
    .filter((f) => /^modul-\d+\.json$/i.test(f))
    .sort();

  if (files.length === 0) {
    throw new Error(`Tidak ditemukan file JSON modul di ${MODULES_DIR}`);
  }

  fs.mkdirSync(SCREENSHOTS_DIR, { recursive: true });
  fs.mkdirSync(OUTPUT_PPTX_DIR, { recursive: true });

  const modules = files.map((f) => JSON.parse(fs.readFileSync(path.join(MODULES_DIR, f), 'utf8')));

  console.log(`Memproses ${modules.length} modul tutorial...`);
  for (const mod of modules) {
    const mdPath = path.join(OUTPUT_DOCS_DIR, `${mod.slug}.md`);
    fs.writeFileSync(mdPath, buildModuleMarkdown(mod), 'utf8');

    const pptxPath = await generateModulePptx(mod);
    const stat = fs.statSync(pptxPath);
    console.log(
      `  [OK] Modul ${mod.module_no}: ${mod.steps.length + 2} slide -> ${path.relative(ROOT_DIR, pptxPath)} (${Math.round(stat.size / 1024)} KB) + ${path.relative(ROOT_DIR, mdPath)}`
    );
  }

  const readmePath = path.join(OUTPUT_DOCS_DIR, 'README.md');
  fs.writeFileSync(readmePath, buildMasterIndexMarkdown(modules), 'utf8');
  console.log(`  [OK] Master Index -> ${path.relative(ROOT_DIR, readmePath)}`);
  console.log('Selesai! Semua 8 deck PPTX dan 9 dokumen Markdown berhasil dibuat.');
}

main().catch((err) => {
  console.error('Gagal men-generate tutorial PPTX:', err);
  process.exit(1);
});
