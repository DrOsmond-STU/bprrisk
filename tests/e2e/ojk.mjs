// E2E alur khusus POJK 13/2015 & 23/2018 lewat UI sebagai Super Admin:
// Profil BPR (pengaturan), kajian Produk & Aktivitas Baru (PAB), dan Profil Risiko semesteran.
import { chromium } from '/opt/node22/lib/node_modules/playwright/index.mjs';
const RUN_ID = 'O' + Date.now().toString(36).toUpperCase().slice(-6);
const BASE = process.env.BASE || 'http://127.0.0.1:8010';
const PASS = process.env.PASS || 'ManRisk#2026';
const YEAR = 2040 + Math.floor(Math.random() * 55); // posisi profil unik per putaran (tahun × semester unik)
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, acceptDownloads: true });
const page = await ctx.newPage();
const errors = []; let ok = 0;
page.on('pageerror', (e) => errors.push(`[pageerror] ${page.url()} ${e.message}`));
page.on('console', (m) => { if (m.type() === 'error' && !/ERR_TOO_MANY_RETRIES|ERR_CERT_AUTHORITY_INVALID|status of 403|status of 422|fonts\.g/.test(m.text())) errors.push(`[console] ${page.url()} ${m.text().slice(0, 160)}`); });
page.on('response', (r) => { if (r.status() >= 500) errors.push(`[http ${r.status()}] ${r.url()}`); });
page.on('dialog', (d) => d.accept(d.type() === 'prompt' ? 'Alasan uji E2E' : undefined));
const log = (m) => { ok++; console.log('✔', m); };
const root = async () => ((await page.locator('.modal').count()) ? page.locator('.modal').last() : page);
const fld = async (label, scope) => (scope || await root()).locator(`.field:has(> label:text-is("${label}"))`).first();
const fill = async (label, v, scope) => (await fld(label, scope)).locator('input,textarea').first().fill(String(v));
const pick = async (label, text, scope) => { const s = (await fld(label, scope)).locator('select'); if (typeof text === 'number') { const v = await s.locator('option').nth(text).getAttribute('value'); await s.selectOption(v); } else await s.selectOption({ label: text }); };
const save = async () => (await root()).locator('.modal-f .btn.c-green, .modal-f .btn.c-teal, .modal-f .btn.c-orange').last().click();
const toast = async (re) => { await page.locator('.toast', { hasText: re }).last().waitFor({ timeout: 10000 }); };
const go = async (p) => { await page.goto(BASE + p, { waitUntil: 'networkidle' }); };
const expectText = async (re, where = 'body') => { await page.locator(where, { hasText: re }).first().waitFor({ timeout: 8000 }); };
const pdf = async (href) => { const r = await page.request.get(BASE + href); const ct = r.headers()['content-type'] || ''; if (r.status() !== 200 || !ct.includes('pdf')) throw new Error(`PDF ${href}: ${r.status()} ${ct}`); };
const step = async (name, fn) => { try { await fn(); log(name); } catch (e) { errors.push(`[step] ${name}: ${e.message.split('\n')[0]}`); console.log('✘', name, e.message.split('\n')[0]); await page.keyboard.press('Escape').catch(() => {}); } };

await go('/login'); await page.fill('#email', 'admin@manrisk.id'); await page.fill('#pass', PASS); await page.click('button[type=submit]'); await page.waitForURL(/dashboard|password/);

// ---- Profil BPR (Pengaturan Organisasi)
const bankCard = () => page.locator('form.card', { hasText: 'Profil BPR & tata kelola risiko' });
await step('profil BPR: ubah modal inti & simpan', async () => { await go('/settings/organization'); const c = bankCard();
  await fill('Modal inti (Rp)', 62000000000, c); await c.locator('button:has-text("Simpan")').click(); await toast(/Pengaturan organisasi disimpan/);
  await go('/risk-profiles'); await expectText(/Penuh/, '.kpis'); });
await step('profil BPR: modal inti di bawah ambang → penerapan bertahap', async () => { await go('/settings/organization'); const c = bankCard();
  await fill('Modal inti (Rp)', 35000000000, c); await c.locator('button:has-text("Simpan")').click(); await toast(/disimpan/);
  await go('/risk-profiles'); await expectText(/Bertahap/, '.kpis'); });
await step('profil BPR: ganti ke BPR Syariah → jenis risiko IMB & INV tersedia', async () => { await go('/settings/organization'); const c = bankCard();
  await pick('Jenis bank', 'BPR Syariah (Bank Perekonomian Rakyat Syariah)', c); await c.locator('button:has-text("Simpan")').click(); await toast(/disimpan/);
  await go('/risk-profiles'); await expectText(/23\/POJK\.03\/2018/); await expectText(/imbal hasil|Imbal Hasil/i); await expectText(/investasi|Investasi/);
  await go('/criteria'); await page.click('.tabs button:has-text("Taksonomi")');
  for (let i = 0; i < 6 && !(await page.locator('td', { hasText: 'Risiko Imbal Hasil' }).count()); i++) await page.locator('.pager button[aria-label="Halaman berikutnya"]').click();
  await expectText(/Risiko Imbal Hasil/, 'tbody'); });
await step('profil BPR: kembali ke BPR', async () => { await go('/settings/organization'); const c = bankCard();
  await pick('Jenis bank', 'BPR (Bank Perekonomian Rakyat)', c); await fill('Modal inti (Rp)', 42500000000, c); await c.locator('button:has-text("Simpan")').click(); await toast(/disimpan/);
  await go('/risk-profiles'); await expectText(/13\/POJK\.03\/2015/); });

// ---- Kajian Produk & Aktivitas Baru
const PAB = `Produk E2E ${RUN_ID}`;
await step('PAB: tambah/ubah/PDF/hapus', async () => { await go('/context'); await page.click('button:has-text("Kajian Produk/Aktivitas Baru")');
  await pick('Jenis produk / aktivitas', 1); await fill('Nama produk / aktivitas baru', PAB); await fill('Perkiraan nilai / volume (Rp)', 5000000000); await pick('Disetujui oleh', 1); await fill('Tanggal persetujuan', '2026-11-15');
  await fill('Dampak terhadap profil risiko bank (per jenis risiko)', 'Risiko kredit naik; risiko operasional TI'); await fill('Kesimpulan & rekomendasi fungsi manajemen risiko', 'Layak dengan mitigasi'); await save(); await toast(/Ruang lingkup disimpan/);
  const card = page.locator('.card', { has: page.locator('h3', { hasText: PAB }) }).first(); await card.waitFor(); await card.locator('.pill', { hasText: 'belum dilaporkan' }).waitFor();
  await card.locator('button:has-text("Ubah")').click(); await fill('Tanggal dilaporkan ke OJK', '2026-11-29'); await fill('Nomor surat / referensi laporan OJK', `S-${RUN_ID}/DIR`); await save(); await toast(/diperbarui/);
  await card.locator('dd', { hasText: `S-${RUN_ID}/DIR` }).waitFor();
  await card.locator('button:has-text("Ubah")').click(); await fill('Rencana peluncuran', 'Triwulan I 2027'); await save(); await toast(/diperbarui/);
  const href = await card.locator('a:has-text("Kajian PDF")').getAttribute('href'); await pdf(href);
  await card.locator('.btn.danger').first().click(); await toast(/dihapus/); });
await step('PAB: Dewan Pengawas Syariah hanya untuk BPRS', async () => { await go('/context'); await page.click('button:has-text("Kajian Produk/Aktivitas Baru")');
  const opts = await (await fld('Disetujui oleh')).locator('select option').allTextContents(); await page.keyboard.press('Escape');
  if (opts.some((o) => /Syariah/.test(o))) throw new Error('opsi DPS muncul pada BPR konvensional: ' + opts.join('|')); });

// ---- Profil Risiko semesteran
const openNew = async (semester) => { await go('/risk-profiles'); await page.click('button:has-text("Penilaian baru")'); await fill('Tahun', YEAR); await pick('Posisi', semester); await fill('Penyusun', 'SKMR uji E2E'); await save(); await page.waitForURL(/risk-profiles\/\d+$/); await toast(/Penilaian profil risiko dibuat/); };
const rateAll = async (inh, kpmr) => { const cards = page.locator('.card', { has: page.locator('.field:has(> label:text-is("Peringkat inheren"))') }); const n = await cards.count(); if (n < 6) throw new Error(`hanya ${n} jenis risiko dinilai`);
  for (let i = 0; i < n; i++) { const c = cards.nth(i); await pick('Peringkat inheren', inh, c); await pick('Peringkat KPMR', kpmr, c); await fill('Analisis risiko inheren', 'Analisis inheren uji', c); await fill('Analisis KPMR (per pilar)', 'Analisis KPMR uji', c); } return n; };
await step('profil risiko: buat draf, nilai, simpan, hapus draf', async () => { await openNew(2);
  await rateAll(2, 2); await page.locator('.page-h button:has-text("Simpan")').click(); await toast(/Penilaian profil risiko disimpan/);
  await expectText(/\d\/\d/, '.kpis');
  await go('/risk-profiles'); const r = page.locator('tbody tr', { hasText: `Desember ${YEAR}` }); await r.locator('.btn.danger').click(); await toast(/Draf profil risiko dihapus/); });
await step('profil risiko: finalisasi ditolak bila belum lengkap', async () => { await openNew(1);
  await page.locator('.page-h button:has-text("Finalkan")').click(); await toast(/Lengkapi peringkat inheren dan KPMR/); });
await step('profil risiko: komposit berbeda wajib beralasan', async () => { const n = await rateAll(3, 2);
  await pick('Peringkat komposit ditetapkan', '5 · High'); await fill('Alasan penetapan (wajib bila berbeda dari perhitungan)', '');
  await page.locator('.page-h button:has-text("Finalkan")').click(); await toast(/isi alasan penetapan/); if (n < 6) throw new Error('jenis risiko kurang'); });
await step('profil risiko: finalkan dengan alasan + PDF + terkunci', async () => {
  await fill('Alasan penetapan (wajib bila berbeda dari perhitungan)', 'Pertimbangan konsentrasi kredit sektor perdagangan'); await fill('Kesimpulan profil risiko dan langkah perbaikan', 'Kesimpulan uji E2E');
  await page.locator('.page-h button:has-text("Finalkan")').click(); await toast(/difinalkan: peringkat komposit 5/);
  await expectText(/Final/, '.kpis'); if (await page.locator('.page-h button:has-text("Finalkan")').count()) throw new Error('tombol Finalkan masih tampil setelah final');
  const id = page.url().match(/risk-profiles\/(\d+)/)[1]; await pdf(`/risk-profiles/${id}/pdf`);
  const r = await page.request.put(`${BASE}/risk-profiles/${id}/items`, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, data: {} }); if (r.status() < 400) throw new Error('profil final masih dapat diubah: ' + r.status());
  await go('/risk-profiles'); const row = page.locator('tbody tr', { hasText: `Juni ${YEAR}` }); await row.waitFor(); if (await row.locator('.btn.danger').count()) throw new Error('profil final masih dapat dihapus'); });
await step('profil risiko: tindak lanjut pembahasan & penyampaian ke OJK', async () => { await go('/risk-profiles'); await page.locator('tbody tr', { hasText: `Juni ${YEAR}` }).locator('a.btn').click(); await page.waitForURL(/risk-profiles\/\d+$/);
  const c = page.locator('.card', { hasText: 'Tindak lanjut: pembahasan dan penyampaian ke OJK' });
  await fill('Tanggal disampaikan ke OJK', '2026-07-28', c); await fill('Nomor surat / referensi penyampaian', '', c); await c.locator('button:has-text("Simpan tindak lanjut")').click();
  await c.locator('.field', { hasText: /nomor surat/i }).locator('.err-msg').first().waitFor({ timeout: 8000 });
  await fill('Tanggal dibahas Direksi & Dewan Komisaris', '2026-07-24', c); await fill('Hasil pembahasan / arahan Direksi & Dewan Komisaris', 'Disetujui; NPL dipantau bulanan', c); await fill('Nomor surat / referensi penyampaian', `S-${RUN_ID}/SKMR`, c);
  await c.locator('button:has-text("Simpan tindak lanjut")').click(); await toast(/Tindak lanjut profil risiko disimpan/);
  await go('/risk-profiles'); await page.locator('tbody tr', { hasText: `Juni ${YEAR}` }).filter({ hasText: `S-${RUN_ID}/SKMR` }).waitFor({ timeout: 8000 }); });
await step('profil risiko: posisi ganda ditolak', async () => { await go('/risk-profiles'); await page.click('button:has-text("Penilaian baru")'); await fill('Tahun', YEAR); await pick('Posisi', 1); await save();
  await page.locator('.modal', { hasText: /sudah ada/ }).waitFor({ timeout: 8000 }); await page.keyboard.press('Escape'); });
await step('profil risiko: dasbor & laporan triwulanan memuat profil', async () => { await go('/risk-profiles'); await expectText(/Tren peringkat komposit/); await expectText(/Matriks tingkat risiko/); });

console.log(`\nLANGKAH OK: ${ok}\nERRORS: ${errors.length}`); for (const e of errors) console.log(' ', e);
await browser.close(); process.exit(errors.length ? 1 : 0);
