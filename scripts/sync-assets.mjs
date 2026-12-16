import { copyFileSync, existsSync, mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

const root = process.cwd();
const assetsDir = resolve(root, 'public/assets');
const fontsDir = resolve(assetsDir, 'fonts');

mkdirSync(fontsDir, { recursive: true });

// 1. Sync self-hosted Plus Jakarta Sans font weights (400..800)
const weights = [400, 500, 600, 700, 800];
for (const w of weights) {
    const fileName = `plus-jakarta-sans-latin-${w}-normal.woff2`;
    const src = resolve(root, 'node_modules/@fontsource/plus-jakarta-sans/files', fileName);
    const dst = resolve(fontsDir, fileName);
    if (existsSync(src)) {
        copyFileSync(src, dst);
    }
}

// 2. Sync Chart.js UMD bundle
const chartSrc = resolve(root, 'node_modules/chart.js/dist/chart.umd.min.js');
const chartDst = resolve(assetsDir, 'chart.umd.min.js');
if (existsSync(chartSrc)) {
    copyFileSync(chartSrc, chartDst);
}

console.log('Synced local fonts & Chart.js assets to public/assets/.');
