#!/usr/bin/env node
/**
 * Generator Video Tutorial HD (1280x720 MP4) per Modul dengan Narasi Suara Bahasa Indonesia.
 *
 * Fitur:
 * - Memecah output menjadi 1 file .mp4 terpisah per modul (Modul 01 s/d Modul 08)
 * - Gaya Walkthrough Terstruktur: Cover + Fungsi Modul + Langkah 1..N dengan screenshot asli & sorotan merah
 * - Narasi suara AI Bahasa Indonesia natural (Microsoft Edge Neural TTS: id-ID-GadisNeural)
 * - Menyertakan kredit narasi "Video ini dibuat oleh phoebe.com." pada pembuka & penutup tiap modul
 * - Menghasilkan indeks & timestamp chapter YouTube siap copy-paste (docs/tutorial-ppt/videos/README.md)
 *
 * Penggunaan:
 *   node scripts/generate-tutorial-videos.mjs                (semua 8 modul)
 *   node scripts/generate-tutorial-videos.mjs --only=01,02   (modul tertentu saja)
 */

import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';
import ffmpegPath from 'ffmpeg-static';
import { MsEdgeTTS, OUTPUT_FORMAT } from 'msedge-tts';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');

const MODULES_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'modules');
const SCREENSHOTS_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'screenshots');
const VIDEOS_DIR = path.join(ROOT_DIR, 'docs', 'tutorial-ppt', 'videos');
const CACHE_AUDIO_DIR = path.join(VIDEOS_DIR, '.cache', 'audio');
const CACHE_FRAMES_DIR = path.join(VIDEOS_DIR, '.cache', 'frames');
const CACHE_SEGMENTS_DIR = path.join(VIDEOS_DIR, '.cache', 'segments');

const TTS_VOICE = process.env.TTS_VOICE || 'id-ID-GadisNeural';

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

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function extractScreenshotFilename(tag) {
  const m = String(tag || '').match(/\[SCREENSHOT:\s*([^\]]+)\]/i);
  return m ? m[1].trim() : null;
}

function sanitizeForSpeech(text) {
  return String(text || '')
    .replace(/→|->/g, ', lalu ')
    .replace(/\bs\/d\b/gi, 'sampai dengan')
    .replace(/&/g, ' dan ')
    .replace(/</g, ' kurang dari ')
    .replace(/>/g, ' lebih dari ')
    .replace(/Rp\s*/g, 'Rupiah ')
    .replace(/\|/g, ', ')
    .replace(/\((?:\/[a-z0-9\-_{}\/?=&]+)\)/gi, '')
    .replace(/\s+/g, ' ')
    .trim();
}

function buildModuleScenes(mod) {
  const scenes = [];
  const totalSteps = mod.steps.length;

  // Scene 1: Cover Intro
  scenes.push({
    kind: 'cover',
    chapterTitle: `Pembukaan — ${mod.module_name}`,
    narration: sanitizeForSpeech(
      `Halo, selamat datang di panduan penggunaan aplikasi Enterprise Sales and Distribution. ` +
        `Video ini dibuat oleh phoebe.com. ` +
        `Pada ${mod.module_name}, kita akan membahas ${mod.guide_title}. ` +
        `Panduan ini ditujukan untuk ${mod.target_roles}. Mari kita mulai!`
    ),
    subtitle: `Video ini dibuat oleh phoebe.com • ${mod.module_name}`,
  });

  // Scene 2: Fungsi & Isi Modul
  scenes.push({
    kind: 'overview',
    chapterTitle: 'Fungsi, Isi Modul & Prasyarat',
    narration: sanitizeForSpeech(
      `Pertama, mari kita pahami fungsi dan cakupan modul ini. ${mod.overview.purpose} ` +
        `Modul ini terdiri dari ${totalSteps} langkah operasional yang berurutan. ` +
        `Pastikan kondisi dan data awal yang tertera di layar sudah siap sebelum mempraktikkan langkah berikut.`
    ),
    subtitle: mod.overview.purpose,
  });

  // Scene 3..N: Each Atomic Step
  mod.steps.forEach((step, idx) => {
    const isLast = idx === mod.steps.length - 1;
    let narr =
      `Langkah ${step.step_no} dari ${totalSteps}: ${step.title}. ` +
      `Buka layar ${step.screen_name}. ` +
      `Perhatikan elemen yang disorot merah, yaitu ${step.arrow_guide.target_element}. ` +
      `${step.instruction.action} ` +
      `Perhatikan validasi berikut: ${step.instruction.validation} ` +
      `Setelah disimpan, ${step.instruction.system_response}`;

    if (isLast) {
      narr += ` Demikian seluruh panduan langkah demi langkah untuk ${mod.module_name}. Video ini dibuat oleh phoebe.com. Terima kasih telah menonton dan semoga membantu kelancaran operasional Anda!`;
    }

    scenes.push({
      kind: 'step',
      step,
      chapterTitle: `Langkah ${step.step_no}: ${step.title}`,
      narration: sanitizeForSpeech(narr),
      subtitle: isLast
        ? `${step.instruction.action} • Video ini dibuat oleh phoebe.com`
        : step.instruction.action,
    });
  });

  return scenes;
}

function renderSceneHtml(mod, scene, sceneIndex, totalScenes) {
  const accent = '#' + String(mod.accent_hex || '1D4ED8').replace(/^#/, '');

  const baseStyles = `
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      width: 1280px; height: 720px; overflow: hidden;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #F8FAFC; color: #0F172A;
    }
  `;

  if (scene.kind === 'cover') {
    return `<!doctype html><html><head><meta charset="utf-8"><style>${baseStyles}
      body { background: linear-gradient(135deg, #0F172A 0%, #1E293B 65%, ${accent} 145%); color: #FFFFFF; display: flex; }
      .bar { width: 22px; background: ${accent}; flex-shrink: 0; }
      .main { flex: 1; padding: 54px 62px; display: flex; flex-direction: column; justify-content: space-between; }
      .top-row { display: flex; justify-content: space-between; align-items: center; }
      .pill { background: ${accent}; color: #fff; font-weight: 800; font-size: 15px; padding: 8px 20px; border-radius: 999px; letter-spacing: 0.8px; }
      .brand { background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.22); color: #E2E8F0; font-weight: 700; font-size: 14px; padding: 7px 16px; border-radius: 999px; }
      h1 { font-size: 46px; font-weight: 900; line-height: 1.15; margin-top: 26px; max-width: 980px; }
      .guide { font-size: 21px; color: #CBD5E1; line-height: 1.45; margin-top: 18px; max-width: 940px; }
      .meta { margin-top: 34px; display: grid; grid-template-columns: 2fr 1fr; gap: 22px; background: rgba(15,23,42,0.72); border: 1px solid rgba(148,163,184,0.3); border-radius: 16px; padding: 22px 26px; }
      .meta-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; font-weight: 800; margin-bottom: 6px; }
      .meta-val { font-size: 16px; font-weight: 700; color: #F8FAFC; line-height: 1.35; }
      .footer { display: flex; justify-content: space-between; align-items: center; font-size: 14px; color: #CBD5E1; border-top: 1px solid rgba(255,255,255,0.15); padding-top: 16px; }
    </style></head><body>
      <div class="bar"></div>
      <div class="main">
        <div>
          <div class="top-row">
            <div class="pill">VIDEO TUTORIAL • MODUL ${escapeHtml(mod.module_no)}</div>
            <div class="brand">Video ini dibuat oleh phoebe.com</div>
          </div>
          <h1>${escapeHtml(mod.module_name)}</h1>
          <div class="guide">${escapeHtml(mod.guide_title)}</div>
          <div class="meta">
            <div>
              <div class="meta-label">Target Role Pengguna</div>
              <div class="meta-val">${escapeHtml(mod.target_roles)}</div>
            </div>
            <div>
              <div class="meta-label">Cakupan Video</div>
              <div class="meta-val">${mod.steps.length} Langkah Praktis<br>${escapeHtml(mod.version)}</div>
            </div>
          </div>
        </div>
        <div class="footer">
          <span>Enterprise Multi-Branch Sales &amp; Distribution SaaS — Panduan Klien &amp; End-User</span>
          <strong>phoebe.com</strong>
        </div>
      </div>
    </body></html>`;
  }

  if (scene.kind === 'overview') {
    const subs = mod.overview.sub_features
      .map((s) => `<li><span class="dot">▸</span><span>${escapeHtml(s)}</span></li>`)
      .join('');
    const prereqs = mod.overview.prerequisites
      .map((p, i) => `<li><span class="num">${i + 1}</span><span>${escapeHtml(p)}</span></li>`)
      .join('');

    return `<!doctype html><html><head><meta charset="utf-8"><style>${baseStyles}
      .hdr { height: 84px; background: #0F172A; border-bottom: 5px solid ${accent}; padding: 0 36px; display: flex; align-items: center; justify-content: space-between; color: #fff; }
      .hdr h2 { font-size: 24px; font-weight: 800; }
      .hdr .sub { font-size: 13px; color: #CBD5E1; margin-top: 2px; }
      .hdr .tag { background: ${accent}; padding: 6px 16px; border-radius: 999px; font-weight: 800; font-size: 13px; }
      .body { padding: 22px 36px 16px; display: flex; flex-direction: column; gap: 18px; height: 590px; }
      .purpose { background: #fff; border: 1px solid #E2E8F0; border-left: 7px solid ${accent}; border-radius: 12px; padding: 16px 20px; }
      .lbl { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: ${accent}; margin-bottom: 6px; }
      .purpose p { font-size: 16px; line-height: 1.45; color: #0F172A; }
      .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; flex: 1; }
      .card { background: #fff; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }
      .card-h { background: #F1F5F9; padding: 11px 18px; font-size: 13px; font-weight: 800; color: #0F172A; border-bottom: 1px solid #E2E8F0; }
      ul { list-style: none; padding: 14px 18px; display: flex; flex-direction: column; gap: 10px; }
      li { display: flex; gap: 10px; font-size: 13.5px; line-height: 1.38; color: #1E293B; }
      .dot { color: ${accent}; font-weight: 900; }
      .num { width: 20px; height: 20px; border-radius: 999px; background: #0F172A; color: #fff; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px; }
      .ftr { height: 46px; background: #0F172A; color: #CBD5E1; padding: 0 36px; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px; }
    </style></head><body>
      <div class="hdr">
        <div><h2>Fungsi &amp; Isi Modul</h2><div class="sub">${escapeHtml(mod.module_name)}</div></div>
        <div class="tag">MODUL ${escapeHtml(mod.module_no)}</div>
      </div>
      <div class="body">
        <div class="purpose">
          <div class="lbl">Ringkasan Kegunaan Modul</div>
          <p>${escapeHtml(mod.overview.purpose)}</p>
        </div>
        <div class="cols">
          <div class="card"><div class="card-h">DAFTAR SUB-FITUR &amp; HALAMAN</div><ul>${subs}</ul></div>
          <div class="card"><div class="card-h">KONDISI &amp; DATA AWAL (PRASYARAT)</div><ul>${prereqs}</ul></div>
        </div>
      </div>
      <div class="ftr">
        <span>Video ini dibuat oleh <strong>phoebe.com</strong> • ${escapeHtml(mod.module_name)}</span>
        <span>Bagian ${sceneIndex + 1} / ${totalScenes}</span>
      </div>
    </body></html>`;
  }

  // Step Scene with Real Embedded Screenshot
  const step = scene.step;
  const shotName = extractScreenshotFilename(step.screenshot);
  const shotPath = shotName ? path.join(SCREENSHOTS_DIR, shotName) : null;
  let imgTag = `<div class="placeholder">${escapeHtml(step.screenshot)}</div>`;
  if (shotPath && fs.existsSync(shotPath)) {
    const b64 = fs.readFileSync(shotPath).toString('base64');
    imgTag = `<img src="data:image/png;base64,${b64}" alt="${escapeHtml(step.screen_name)}" />`;
  }

  const pct = Math.round((step.step_no / mod.steps.length) * 100);

  return `<!doctype html><html><head><meta charset="utf-8"><style>${baseStyles}
    .hdr { height: 76px; background: #FFFFFF; border-bottom: 4px solid ${accent}; padding: 0 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .hdr-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .step-pill { background: ${accent}; color: #fff; font-weight: 800; font-size: 13px; padding: 7px 14px; border-radius: 10px; white-space: nowrap; }
    .hdr-title { font-size: 19px; font-weight: 800; color: #0F172A; line-height: 1.2; }
    .route-pill { background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 10px; padding: 6px 12px; text-align: right; flex-shrink: 0; max-width: 310px; }
    .route-name { font-size: 11.5px; font-weight: 800; color: #0F172A; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .route-url { font-size: 11px; font-weight: 700; color: ${accent}; }
    .content { padding: 14px 28px 10px; display: grid; grid-template-columns: 1.48fr 1fr; gap: 18px; height: 570px; }
    .left { display: flex; flex-direction: column; gap: 10px; }
    .shot-box { background: #0F172A; border: 2px solid #CBD5E1; border-radius: 12px; overflow: hidden; height: 422px; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 20px rgba(15,23,42,0.08); }
    .shot-box img { width: 100%; height: 100%; object-fit: contain; background: #0F172A; }
    .placeholder { color: #94A3B8; font-weight: 700; font-size: 16px; }
    .arrow-card { background: #FEF2F2; border: 1.5px solid #DC2626; border-left: 7px solid #DC2626; border-radius: 10px; padding: 10px 14px; flex: 1; display: flex; flex-direction: column; justify-content: center; gap: 3px; }
    .arrow-h { font-size: 10.5px; font-weight: 900; color: #DC2626; letter-spacing: 0.6px; }
    .arrow-line { font-size: 12px; line-height: 1.32; color: #1E293B; }
    .right { display: flex; flex-direction: column; gap: 9px; }
    .info { border-radius: 10px; padding: 10px 13px; border: 1px solid #E2E8F0; border-left-width: 6px; flex: 1; display: flex; flex-direction: column; justify-content: flex-start; }
    .info-h { font-size: 10.5px; font-weight: 900; letter-spacing: 0.5px; margin-bottom: 4px; }
    .info-b { font-size: 12.2px; line-height: 1.35; color: #0F172A; }
    .c1 { background: #FFFFFF; border-left-color: ${accent}; } .c1 .info-h { color: ${accent}; }
    .c2 { background: #F0F9FF; border-color: #BAE6FD; border-left-color: #0284C7; } .c2 .info-h { color: #0284C7; }
    .c3 { background: #FFFBEB; border-color: #FDE68A; border-left-color: #D97706; } .c3 .info-h { color: #D97706; }
    .c4 { background: #ECFDF5; border-color: #A7F3D0; border-left-color: #059669; } .c4 .info-h { color: #059669; }
    .subbar { height: 74px; background: #0F172A; color: #F8FAFC; padding: 8px 28px; display: flex; flex-direction: column; justify-content: space-between; }
    .sub-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .sub-txt { font-size: 13px; line-height: 1.32; color: #F1F5F9; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; flex: 1; }
    .sub-brand { font-size: 11.5px; font-weight: 800; color: #93C5FD; white-space: nowrap; }
    .prog-bg { height: 4px; background: rgba(255,255,255,0.16); border-radius: 99px; overflow: hidden; margin-top: 4px; }
    .prog-fg { height: 100%; width: ${pct}%; background: ${accent}; }
  </style></head><body>
    <div class="hdr">
      <div class="hdr-left">
        <div class="step-pill">LANGKAH ${step.step_no} / ${mod.steps.length}</div>
        <div class="hdr-title">${escapeHtml(step.title)}</div>
      </div>
      <div class="route-pill">
        <div class="route-name">${escapeHtml(step.screen_name)}</div>
        <div class="route-url">${escapeHtml(step.route)}</div>
      </div>
    </div>
    <div class="content">
      <div class="left">
        <div class="shot-box">${imgTag}</div>
        <div class="arrow-card">
          <div class="arrow-h">SOROTAN UI &amp; PENANDA PANAH</div>
          <div class="arrow-line"><strong>Elemen:</strong> ${escapeHtml(step.arrow_guide.target_element)}</div>
          <div class="arrow-line"><strong>Posisi:</strong> ${escapeHtml(step.arrow_guide.position)} — ${escapeHtml(step.arrow_guide.direction)}</div>
        </div>
      </div>
      <div class="right">
        <div class="info c1"><div class="info-h">1. AKSI / INSTRUKSI DETAIL</div><div class="info-b">${escapeHtml(step.instruction.action)}</div></div>
        <div class="info c2"><div class="info-h">2. CONTOH INPUT</div><div class="info-b">${escapeHtml(step.instruction.example_input)}</div></div>
        <div class="info c3"><div class="info-h">3. VALIDASI &amp; PERINGATAN</div><div class="info-b">${escapeHtml(step.instruction.validation)}</div></div>
        <div class="info c4"><div class="info-h">4. RESPONS SISTEM</div><div class="info-b">${escapeHtml(step.instruction.system_response)}</div></div>
      </div>
    </div>
    <div class="subbar">
      <div class="sub-top">
        <div class="sub-txt">${escapeHtml(scene.subtitle)}</div>
        <div class="sub-brand">phoebe.com • Modul ${escapeHtml(mod.module_no)}</div>
      </div>
      <div class="prog-bg"><div class="prog-fg"></div></div>
    </div>
  </body></html>`;
}

async function generateTtsMp3(text, outPath) {
  if (fs.existsSync(outPath) && fs.statSync(outPath).size > 1024) {
    return outPath;
  }

  // XML-safe text for Edge TTS SSML
  const safeText = String(text)
    .replace(/&/g, ' dan ')
    .replace(/</g, ' kurang dari ')
    .replace(/>/g, ' lebih dari ')
    .replace(/["']/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();

  let lastErr;
  for (let attempt = 1; attempt <= 4; attempt++) {
    const tts = new MsEdgeTTS({ connectionTimeoutMs: 15000, synthesisTimeoutMs: 60000 });
    try {
      await tts.setMetadata(TTS_VOICE, OUTPUT_FORMAT.AUDIO_24KHZ_48KBITRATE_MONO_MP3);
      const { audioStream } = tts.toStream(safeText);
      const chunks = [];
      await new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('Timeout menerima stream audio TTS (60s)')), 60000);
        audioStream.on('data', (chunk) => chunks.push(chunk));
        audioStream.on('end', () => {
          clearTimeout(timer);
          resolve();
        });
        audioStream.on('error', (e) => {
          clearTimeout(timer);
          reject(e);
        });
      });
      const buf = Buffer.concat(chunks);
      if (buf.length < 512) {
        throw new Error('Audio stream kosong dari Edge TTS');
      }
      fs.writeFileSync(outPath, buf);
      return outPath;
    } catch (err) {
      lastErr = err;
      await new Promise((r) => setTimeout(r, 800 * attempt));
    } finally {
      try { tts.close(); } catch {}
    }
  }
  throw new Error(`TTS gagal setelah 3 percobaan: ${lastErr?.message || lastErr}`);
}

function probeDurationSeconds(mediaPath) {
  const res = spawnSync(ffmpegPath, ['-i', mediaPath], { encoding: 'utf8' });
  const stderr = res.stderr || '';
  const m = stderr.match(/Duration:\s*(\d+):(\d+):(\d+\.\d+)/);
  if (!m) {
    throw new Error(`Tidak bisa membaca durasi audio: ${mediaPath}`);
  }
  return parseInt(m[1], 10) * 3600 + parseInt(m[2], 10) * 60 + parseFloat(m[3]);
}

function encodeSegment(framePng, audioMp3, segMp4, audioDurSec) {
  const leadIn = 0.35;
  const tailPad = 0.7;
  const totalDur = Math.max(3.5, audioDurSec + leadIn + tailPad);

  const audioFilter = `adelay=${Math.round(leadIn * 1000)}|${Math.round(leadIn * 1000)},apad=pad_dur=${tailPad}`;

  const args = [
    '-y',
    '-loglevel', 'error',
    '-loop', '1',
    '-framerate', '2',
    '-i', framePng,
    '-i', audioMp3,
    '-af', audioFilter,
    '-t', totalDur.toFixed(2),
    '-c:v', 'libx264',
    '-preset', 'ultrafast',
    '-tune', 'stillimage',
    '-crf', '23',
    '-pix_fmt', 'yuv420p',
    '-r', '10',
    '-g', '30',
    '-c:a', 'aac',
    '-b:a', '128k',
    '-ar', '44100',
    '-ac', '2',
    '-movflags', '+faststart',
    segMp4,
  ];

  const res = spawnSync(ffmpegPath, args, { encoding: 'utf8', maxBuffer: 10 * 1024 * 1024 });
  if (res.status !== 0) {
    throw new Error(`ffmpeg segment gagal (${segMp4}): ${(res.stderr || '').slice(-500)}`);
  }
  return totalDur;
}

function concatSegments(segmentPaths, outMp4) {
  const listFile = outMp4 + '.concat.txt';
  const content = segmentPaths
    .map((p) => `file '${p.replace(/\\/g, '/').replace(/'/g, "'\\''")}'`)
    .join('\n');
  fs.writeFileSync(listFile, content, 'utf8');

  const args = ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', listFile, '-c', 'copy', '-movflags', '+faststart', outMp4];
  const res = spawnSync(ffmpegPath, args, { encoding: 'utf8', maxBuffer: 10 * 1024 * 1024 });
  try { fs.unlinkSync(listFile); } catch {}
  if (res.status !== 0) {
    throw new Error(`ffmpeg concat gagal (${outMp4}): ${(res.stderr || '').slice(-500)}`);
  }
}

function formatTimestamp(sec) {
  const total = Math.max(0, Math.floor(sec));
  const m = Math.floor(total / 60);
  const s = total % 60;
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function writeVideosIndex(manifestPath) {
  if (!fs.existsSync(manifestPath)) return;
  const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
  const entries = Object.values(manifest).sort((a, b) => a.module_no.localeCompare(b.module_no));

  const lines = [];
  lines.push('# Daftar Video Tutorial per Modul (MP4 HD + Narasi Bahasa Indonesia)');
  lines.push('');
  lines.push('Seluruh video di bawah ini berformat **MP4 HD (1280×720, H.264 + AAC)** dengan narasi suara Bahasa Indonesia (`id-ID-GadisNeural`) dan kredit resmi **"Video ini dibuat oleh phoebe.com."**, dipecah menjadi **1 file per modul** agar mudah diunggah ke YouTube lalu ditempelkan pada menu **Manajemen Tutorial (`/tutorials`)**.');
  lines.push('');
  lines.push('| No | Nama Modul | File Video (`.mp4`) | Durasi | Ukuran | Adegan |');
  lines.push('| :---: | :--- | :--- | :---: | :---: | :---: |');
  for (const e of entries) {
    lines.push(`| **${e.module_no}** | ${e.module_name} | [\`${e.video_filename}\`](./${e.video_filename}) | ${formatTimestamp(e.duration_sec)} | ${e.size_mb} MB | ${e.scene_count} |`);
  }
  lines.push('');
  lines.push('---');
  lines.push('');
  lines.push('## Daftar Chapter Timestamp Siap Copy-Paste untuk Deskripsi YouTube');
  lines.push('');
  for (const e of entries) {
    lines.push(`### Modul ${e.module_no} — ${e.module_name}`);
    lines.push('```text');
    lines.push(`${e.module_name}`);
    lines.push(`Video ini dibuat oleh phoebe.com`);
    lines.push('');
    for (const ch of e.chapters) {
      lines.push(`${ch.timestamp} ${ch.title}`);
    }
    lines.push('```');
    lines.push('');
  }

  fs.writeFileSync(path.join(VIDEOS_DIR, 'README.md'), lines.join('\n'), 'utf8');
}

async function main() {
  if (!ffmpegPath || !fs.existsSync(ffmpegPath)) {
    throw new Error('Binary ffmpeg-static tidak ditemukan.');
  }

  fs.mkdirSync(VIDEOS_DIR, { recursive: true });
  fs.mkdirSync(CACHE_AUDIO_DIR, { recursive: true });
  fs.mkdirSync(CACHE_FRAMES_DIR, { recursive: true });
  fs.mkdirSync(CACHE_SEGMENTS_DIR, { recursive: true });

  const onlyArg = process.argv.find((a) => a.startsWith('--only='));
  const onlySet = onlyArg
    ? new Set(onlyArg.slice('--only='.length).split(',').map((s) => s.trim().padStart(2, '0')))
    : null;

  const files = fs
    .readdirSync(MODULES_DIR)
    .filter((f) => /^modul-\d+\.json$/i.test(f))
    .sort();

  const modules = files
    .map((f) => JSON.parse(fs.readFileSync(path.join(MODULES_DIR, f), 'utf8')))
    .filter((m) => !onlySet || onlySet.has(String(m.module_no).padStart(2, '0')));

  if (modules.length === 0) {
    throw new Error('Tidak ada modul yang cocok untuk di-generate.');
  }

  const manifestPath = path.join(VIDEOS_DIR, 'videos-manifest.json');
  const manifest = fs.existsSync(manifestPath) ? JSON.parse(fs.readFileSync(manifestPath, 'utf8')) : {};

  const browser = await puppeteer.launch({
    executablePath: findBrowser(),
    headless: 'new',
    defaultViewport: { width: 1280, height: 720, deviceScaleFactor: 1 },
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-gpu'],
  });

  try {
    const page = await browser.newPage();

    for (const mod of modules) {
      const videoFilename = mod.pptx_filename.replace(/\.pptx$/i, '.mp4');
      const outMp4 = path.join(VIDEOS_DIR, videoFilename);
      const scenes = buildModuleScenes(mod);

      console.log(`\n=== Merender Modul ${mod.module_no}: ${mod.module_name} (${scenes.length} adegan) ===`);

      const segmentPaths = [];
      const chapters = [];
      let elapsedSec = 0;

      for (let i = 0; i < scenes.length; i++) {
        const scene = scenes[i];
        const tag = `modul-${mod.module_no}-scene-${String(i + 1).padStart(2, '0')}`;

        // 1. TTS Bahasa Indonesia (cached by text hash)
        const textHash = crypto.createHash('sha1').update(`${TTS_VOICE}::${scene.narration}`).digest('hex').slice(0, 16);
        const audioPath = path.join(CACHE_AUDIO_DIR, `${tag}-${textHash}.mp3`);
        await generateTtsMp3(scene.narration, audioPath);
        const audioDur = probeDurationSeconds(audioPath);

        // 2. Render HD 1280x720 PNG frame
        const framePath = path.join(CACHE_FRAMES_DIR, `${tag}.png`);
        const html = renderSceneHtml(mod, scene, i, scenes.length);
        await page.setContent(html, { waitUntil: 'load' });
        await page.screenshot({ path: framePath, type: 'png' });

        // 3. Encode MP4 segment with smooth fades & exact audio sync
        const segPath = path.join(CACHE_SEGMENTS_DIR, `${tag}.mp4`);
        const segDur = encodeSegment(framePath, audioPath, segPath, audioDur);

        chapters.push({ timestamp: formatTimestamp(elapsedSec), title: scene.chapterTitle });
        elapsedSec += segDur;
        segmentPaths.push(segPath);

        console.log(`  [${String(i + 1).padStart(2, '0')}/${scenes.length}] ${scene.chapterTitle} (${segDur.toFixed(1)} dtk)`);
      }

      concatSegments(segmentPaths, outMp4);
      const sizeMb = (fs.statSync(outMp4).size / (1024 * 1024)).toFixed(2);
      console.log(`  [SELESAI] ${path.relative(ROOT_DIR, outMp4)} -> Durasi ${formatTimestamp(elapsedSec)} (${sizeMb} MB)`);

      manifest[mod.module_no] = {
        module_no: mod.module_no,
        module_name: mod.module_name,
        video_filename: videoFilename,
        duration_sec: Math.round(elapsedSec),
        size_mb: sizeMb,
        scene_count: scenes.length,
        chapters,
      };
      fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2), 'utf8');
      writeVideosIndex(manifestPath);
    }
  } finally {
    await browser.close();
  }

  console.log('\nSeluruh video modul yang diminta berhasil dibuat!');
}

main().catch((err) => {
  console.error('Fatal error generator video:', err);
  process.exit(1);
});
