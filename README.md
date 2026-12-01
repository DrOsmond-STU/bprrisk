# BPR RISK MANAJEMEN SISTEM

Aplikasi manajemen risiko terintegrasi untuk **BPR dan BPR Syariah** sesuai **POJK 13/POJK.03/2015** (Penerapan Manajemen Risiko bagi BPR) dan **POJK 23/POJK.03/2018** (Penerapan Manajemen Risiko bagi BPRS), dengan proses **ISO 31000:2018**, untuk PT Semesta Teknologi Utama.
Stack: **Laravel 13 (PHP 8.3) · MySQL/MariaDB · Inertia.js 2 + Vue 3 · Vite · ECharts**.

Spesifikasi lengkap: [`docs/SPESIFIKASI-PENGEMBANGAN.md`](docs/SPESIFIKASI-PENGEMBANGAN.md) · Pemetaan kepatuhan POJK: [`docs/KEPATUHAN-POJK.md`](docs/KEPATUHAN-POJK.md) · Panduan deploy: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) · Purwarupa UI (HTML statis): [`prototype/`](prototype/).

## Modul

| Area | Modul |
| --- | --- |
| Dashboard | Risk Dashboard, Executive Dashboard, KRI & Early Warning, Peringatan/notifikasi |
| Manajemen risiko | Konteks & konsultasi (SWOT), kajian risiko Produk dan Aktivitas Baru (PAB), Kriteria berversi (skema 5 peringkat OJK) & taksonomi jenis risiko POJK (appetite/tolerance/limit), Risk Register (wizard identifikasi → analisis → evaluasi → treatment), Peta risiko 5×5, Evaluasi, Monitoring residual (snapshot bulanan), Risk Review |
| Penanganan & kontrol | Action plan (progres, kanban, pembatalan, proyeksi skor), Kontrol & efektivitas (pengujian desain/operasi), Continual improvement & lesson learned |
| Pemantauan | Insiden (otomatis ke loss database & peringatan), Loss event database |
| Tata kelola | Pemetaan sasaran/program/proses, Struktur organisasi (kantor pusat, cabang, kantor kas), **Profil Risiko semesteran** (risiko inheren × KPMR per jenis risiko, peringkat komposit, laporan PDF), Pilar penerapan MR POJK & kerangka ISO 31000 (self-assessment), Persetujuan berjenjang (Risk Owner → Risk Manager → Management, SLA) |
| Pelaporan | Laporan PDF/Excel (register, eksekutif, action plan, kontrol, KRI, insiden), Dokumen & bukti (upload aman), AI Risk Assistant, AI Analitik (dashboard sesuai permintaan, dapat disimpan & dibagikan) |
| AI di setiap fitur | Panel **Asisten AI** kontekstual di semua halaman: aksi cepat per fitur dan tanya-jawab atas data halaman, dibatasi hak akses pengguna |
| Administrasi | Pengguna & akun (7 peran, cakupan unit), Audit trail append-only, log autentikasi, pengaturan organisasi |

## Aturan OJK yang diterapkan

| Ketentuan | Penerapan di aplikasi |
| --- | --- |
| Jenis bank | Pengaturan Organisasi → jenis bank **BPR** (POJK 13/POJK.03/2015) atau **BPR Syariah** (POJK 23/POJK.03/2018), modal inti, total aset, SKMR/Pejabat Eksekutif MR, komite |
| Jenis risiko | Taksonomi T1 berkode OJK: kredit (KRD), operasional (OPR), kepatuhan (KPT), likuiditas (LIK), reputasi (REP), stratejik (STR); BPRS ditambah imbal hasil (IMB) dan investasi (INV). Reputasi, stratejik, imbal hasil, dan investasi ditandai *bertahap* bila modal inti di bawah ambang (`MR_OJK_MODAL_INTI_THRESHOLD`, bawaan Rp50 miliar) |
| Empat pilar penerapan | Butir penilaian mandiri di menu *Pilar POJK & ISO 31000* |
| Profil risiko | Penilaian per posisi akhir Juni/Desember: peringkat inheren (Low…High) dan KPMR (Strong…Unsatisfactory) per jenis risiko → tingkat risiko dari matriks → peringkat komposit (indikatif + penetapan beralasan) → final → PDF |
| Produk & aktivitas baru | Kajian risiko PAB di menu Konteks: jenis produk/aktivitas, persetujuan Direksi/Dewan Komisaris (DPS untuk BPRS), register risiko terkait, PDF kajian |

Matriks tingkat risiko, label peringkat, parameter inheren, dan ambang modal inti ada di `config/manrisk.php` (blok `ojk`) dan wajib dicocokkan dengan POJK/SEOJK yang berlaku sebelum dipakai untuk pelaporan resmi.

## Keamanan

- Login server-side; kunci 15 menit setelah 5 kali gagal; sesi idle 30 menit / maksimum 8 jam; akun nonaktif langsung diputus.
- Kebijakan sandi (min. 10 karakter, kompleks, 5 riwayat), sandi sementara wajib diganti saat login pertama.
- RBAC per peran + cakupan unit (Policy di setiap modul), peran baca-saja (Management, Auditor).
- Multi-tenant: setiap query dibatasi `organization_id` pengguna (global scope), `organization_id` selalu dipaksa dari sesi.
- CSRF, header CSP/HSTS/nosniff/frame-ancestors, cookie HttpOnly + SameSite, `Cache-Control: no-store` untuk HTML.
- Unggahan: validasi MIME berdasarkan isi (finfo) + ekstensi + ukuran, nama acak, disimpan di luar web root, unduh lewat otorisasi, hash SHA-256.
- Audit trail (nilai lama → baru) untuk create/update/delete/persetujuan/unduh/ekspor; log autentikasi.
- Validasi FormRequest di seluruh endpoint, mass-assignment terkontrol, rate limit login/laporan/AI.

## Menjalankan secara lokal

```bash
cp .env.example .env && php artisan key:generate
touch database/database.sqlite          # atau isi DB_* MySQL di .env
php artisan migrate --seed              # kriteria OJK, taksonomi POJK, pilar POJK & kerangka ISO, 8 akun peran, data demo (MR_SEED_DEMO)
npm install && npm run build            # atau npm run dev
php artisan serve
```

Akun awal (sandi `MR_SEED_PASSWORD`, bawaan `ManRisk#2026`): `admin@manrisk.id` (Super Admin), `riskadmin@manrisk.id`, `manager@manrisk.id`, `officer@manrisk.id`, `owner@manrisk.id`, `management@manrisk.id`, `auditor@manrisk.id`.

Penjadwal (pengingat harian & snapshot bulanan): `* * * * * php artisan schedule:run`.

## Pengujian

```bash
php vendor/phpunit/phpunit/phpunit        # 41 uji fitur/unit: keamanan, RBAC, alur persetujuan, CRUD semua modul
php artisan serve --port=8010 & node tests/e2e/pages.mjs && node tests/e2e/crud.mjs   # Playwright: semua halaman + alur CRUD lintas peran
```
