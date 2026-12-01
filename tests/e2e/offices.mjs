// E2E multi kantor: pemilih kantor di header, tampilan per kantor, perbandingan kantor di Executive Dashboard,
// laporan per kantor & konsolidasi, dan pengguna cabang yang terbatas pada kantornya.
import { chromium } from '/opt/node22/lib/node_modules/playwright/index.mjs';
const BASE = process.env.BASE || 'http://127.0.0.1:8010';
const PASS = process.env.PASS || 'ManRisk#2026';
const browser = await chromium.launch();
const errors = []; let ok = 0;
const step = async (name, fn) => { try { await fn(); ok++; console.log('✔', name); } catch (e) { errors.push(`[step] ${name}: ${e.message.split('\n')[0]}`); console.log('✘', name, e.message.split('\n')[0]); } };
const open = async (email) => {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, acceptDownloads: true });
  const page = await ctx.newPage();
  page.on('pageerror', (e) => errors.push(`[pageerror] ${page.url()} ${e.message}`));
  page.on('response', (r) => { if (r.status() >= 500) errors.push(`[http ${r.status()}] ${r.url()}`); });
  await page.goto(BASE + '/login'); await page.fill('#email', email); await page.fill('#pass', PASS); await page.click('button[type=submit]'); await page.waitForURL(/dashboard|password/);
  return page;
};
const go = async (p, path) => p.goto(BASE + path, { waitUntil: 'networkidle' });
const total = async (p) => Number((await p.locator('.page-h p, .ph-sub, header p').first().textContent().catch(() => '')).match(/(\d+) risiko terdaftar/)?.[1] ?? NaN);
const pickOffice = async (p, label) => { await p.locator('.office-sel select').selectOption({ label }); await p.waitForLoadState('networkidle'); await p.waitForTimeout(400); };

const admin = await open('admin@manrisk.id');
let all = 0;
await step('header: pemilih kantor tampil dengan Konsolidasi, Kantor Pusat, dan 3 cabang', async () => {
  await go(admin, '/risks?status=active');
  const opts = await admin.locator('.office-sel select option').allTextContents();
  if (opts.join('|') !== 'Konsolidasi|Kantor Pusat|Kantor Cabang Sleman|Kantor Cabang Bantul|Kantor Cabang Kulon Progo') throw new Error(opts.join('|'));
  all = await total(admin); if (!(all > 40)) throw new Error('total konsolidasi ' + all);
});
const perOffice = {};
for (const office of ['Kantor Pusat', 'Kantor Cabang Sleman', 'Kantor Cabang Bantul', 'Kantor Cabang Kulon Progo']) {
  await step(`register: tampilan ${office}`, async () => {
    await go(admin, '/risks?status=active'); await pickOffice(admin, office);
    perOffice[office] = await total(admin);
    if (!(perOffice[office] > 0 && perOffice[office] < all)) throw new Error(`${office}: ${perOffice[office]} dari ${all}`);
    if (office !== 'Kantor Pusat') { const units = await admin.locator('tbody tr td:nth-child(3)').allTextContents(); if (units.some((u) => /Divisi|Direksi|Satuan Kerja/.test(u))) throw new Error('unit kantor pusat muncul di cabang: ' + units.join(',')); }
  });
}
await step('register: jumlah per kantor = konsolidasi', async () => { const s = Object.values(perOffice).reduce((a, b) => a + b, 0); if (s !== all) throw new Error(`${s} ≠ ${all}`); });
await step('dashboard, KRI, insiden, action plan, peta, evaluasi terbuka per kantor', async () => {
  await go(admin, '/dashboard'); await pickOffice(admin, 'Kantor Cabang Kulon Progo');
  for (const path of ['/dashboard', '/kris', '/incidents', '/incidents/losses', '/action-plans', '/controls', '/risks/matrix', '/risks/evaluation', '/risks/residual']) {
    const r = await admin.goto(BASE + path, { waitUntil: 'networkidle' }); if (r.status() !== 200) throw new Error(`${path} ${r.status()}`);
  }
  await go(admin, '/kris'); const kri = await admin.locator('.kri h4, .kri .t-main, .kri').allTextContents();
  if (!kri.join(' ').includes('Kulon Progo')) throw new Error('KRI cabang tidak tampil');
});
await step('executive: perbandingan kantor saat konsolidasi & tautan ke kantor', async () => {
  await go(admin, '/dashboard/executive'); await pickOffice(admin, 'Konsolidasi');
  const card = admin.locator('.card', { hasText: 'Perbandingan kantor' }); await card.waitFor();
  const rows = await card.locator('tbody tr').count(); if (rows !== 4) throw new Error('baris kantor ' + rows);
  await card.locator('a', { hasText: 'Kantor Cabang Bantul' }).click(); await admin.waitForURL(/office=/); await admin.waitForLoadState('networkidle'); await admin.waitForTimeout(500);
  if ((await admin.locator('.office-sel select').inputValue()) === 'group') throw new Error('kantor tidak berganti');
  if (await admin.locator('.card', { hasText: 'Perbandingan kantor' }).count()) throw new Error('perbandingan tampil saat satu kantor');
});
await step('laporan: register per cabang (Excel) & konsolidasi triwulanan (PDF)', async () => {
  await go(admin, '/reports');
  const field = admin.locator('.field:has(> label:text-is("Kantor")) select').first();
  await field.selectOption({ label: 'Kantor Cabang Sleman' });
  await admin.locator('.field:has(> label:text-is("Jenis laporan")) select').selectOption('register');
  await admin.locator('.field:has(> label:text-is("Format")) select').first().selectOption('xlsx');
  const [d1] = await Promise.all([admin.waitForEvent('download'), admin.locator('button:has-text("Unduh XLSX")').click()]);
  if (!/kantor-cabang-sleman/.test(d1.suggestedFilename())) throw new Error(d1.suggestedFilename());
  await field.selectOption({ label: 'Konsolidasi' });
  await admin.locator('.field:has(> label:text-is("Jenis laporan")) select').selectOption('quarterly');
  await admin.locator('.field:has(> label:text-is("Format")) select').first().selectOption('pdf');
  const [d2] = await Promise.all([admin.waitForEvent('download'), admin.locator('button:has-text("Unduh PDF")').click()]);
  if (!/quarterly-konsolidasi/.test(d2.suggestedFilename())) throw new Error(d2.suggestedFilename());
  await admin.waitForTimeout(800); await go(admin, '/reports');
  const hist = await admin.locator('.card', { hasText: 'Riwayat laporan' }).locator('tbody tr').first().textContent();
  if (!/Konsolidasi/.test(hist)) throw new Error('riwayat tanpa kantor: ' + hist);
});
await step('profil risiko tetap tingkat bank saat kantor cabang dipilih', async () => {
  await go(admin, '/risk-profiles'); await pickOffice(admin, 'Kantor Cabang Bantul');
  const r = await admin.goto(BASE + '/risk-profiles/3', { waitUntil: 'networkidle' }); if (r.status() !== 200) throw new Error(String(r.status()));
});
await step('kembali ke konsolidasi', async () => { await go(admin, '/dashboard'); await pickOffice(admin, 'Konsolidasi'); });

const ro = await open('fajar.ramadhan@bpr-demo.id');
await step('pengguna cabang: hanya kantornya, tanpa pemilih konsolidasi', async () => {
  if (/password/.test(ro.url())) return; // akun wajib ganti sandi di lingkungan produksi
  await go(ro, '/risks?status=active');
  if (await ro.locator('.office-sel select').count()) throw new Error('pemilih kantor tampil untuk pengguna cabang');
  const label = await ro.locator('.office-sel.solo').textContent(); if (!/Sleman/.test(label)) throw new Error(label);
  const n = await total(ro); if (n !== perOffice['Kantor Cabang Sleman']) throw new Error(`RO melihat ${n}, cabang ${perOffice['Kantor Cabang Sleman']}`);
});

console.log(`\nLANGKAH OK: ${ok}\nERRORS: ${errors.length}`); for (const e of errors) console.log(' ', e);
await browser.close(); process.exit(errors.length ? 1 : 0);
