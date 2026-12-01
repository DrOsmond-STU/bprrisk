// Periksa seluruh tautan unduhan (PDF, Excel, CSV, templat, berkas) yang ditemukan saat menelusuri aplikasi:
// setiap unduhan harus berstatus 200 dan bukan halaman HTML error.
// node tests/e2e/downloads.mjs <email> [sandi] [maks halaman]
import { chromium } from '/opt/node22/lib/node_modules/playwright/index.mjs';
const BASE = process.env.BASE || 'http://127.0.0.1:8010';
const [email = 'admin@manrisk.id', pass = 'ManRisk#2026', maxArg = '250'] = process.argv.slice(2);
const MAX = Number(maxArg);
const browser = await chromium.launch();
const page = await (await browser.newContext({ viewport: { width: 1400, height: 900 } })).newPage();
await page.goto(`${BASE}/login`); await page.fill('#email', email); await page.fill('#pass', pass); await page.click('button[type=submit]');
await page.waitForURL(/dashboard|password|verify/, { timeout: 15000 });
const DL = /\/download|\/export|format=(pdf|xlsx|csv|excel)|\/template|\.csv|\/minutes|\/pdf|pab-pdf/;
const SKIP = /\/logout|\/login|\/password$|reset-password/;
const norm = (u) => { const x = new URL(u, BASE); if (x.origin !== BASE) return null; x.hash = ''; return x.pathname + (x.search || ''); };
// satu contoh per pola (angka → {id}) agar tidak mengunduh ribuan berkas yang sama jenisnya
const pattern = (p) => p.replace(/\/\d+/g, '/{id}').replace(/=\d+/g, '={n}');
const seen = new Set(['/dashboard']); const queue = ['/dashboard']; const downloads = new Map();
while (queue.length && seen.size <= MAX) {
  const url = queue.shift();
  try { await page.goto(BASE + url, { waitUntil: 'networkidle', timeout: 30000 }); } catch { continue; }
  const hrefs = await page.$$eval('a[href]', (as) => as.map((a) => a.getAttribute('href')));
  for (const h of hrefs) {
    const n = h && norm(h); if (!n || SKIP.test(n)) continue;
    if (DL.test(n)) { if (!downloads.has(pattern(n))) downloads.set(pattern(n), n); continue; }
    const key = n.replace(/([?&])page=\d+/, '$1').replace(/[?&]$/, '');
    if (!seen.has(key)) { seen.add(key); queue.push(key); }
  }
}
let bad = 0;
for (const [pat, url] of [...downloads].sort()) {
  const r = await page.request.get(BASE + url, { maxRedirects: 0 });
  const ct = r.headers()['content-type'] || ''; const cd = r.headers()['content-disposition'] || '';
  const okType = !/text\/html/.test(ct) || /attachment/.test(cd);
  const ok = r.status() === 200 && okType;
  if (!ok) bad++;
  console.log(`${ok ? 'OK  ' : 'FAIL'} ${r.status()} ${ct.split(';')[0].padEnd(70)} ${pat}`);
}
console.log(`\nROLE ${email}: halaman ${seen.size}, pola unduhan ${downloads.size}, gagal ${bad}`);
await browser.close(); process.exit(bad ? 1 : 0);
