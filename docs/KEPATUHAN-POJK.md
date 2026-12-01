# Pemetaan Kepatuhan: POJK 13/POJK.03/2015 & POJK 23/POJK.03/2018

Dokumen ini memetakan ketentuan pokok penerapan manajemen risiko bagi Bank Perekonomian Rakyat (BPR) dan BPR Syariah (BPRS) ke fitur **BPR RISK MANAJEMEN SISTEM**.

- **BPR:** POJK Nomor 13/POJK.03/2015 tentang Penerapan Manajemen Risiko bagi Bank Perkreditan Rakyat.
- **BPRS:** POJK Nomor 23/POJK.03/2018 tentang Penerapan Manajemen Risiko bagi Bank Pembiayaan Rakyat Syariah.
- Sejak UU 4/2023 (P2SK), BPR dan BPRS disebut Bank Perekonomian Rakyat (Syariah).

> **Catatan:** pemetaan ini adalah alat bantu desain dan uji aplikasi, bukan pendapat hukum. Sebelum aplikasi dipakai untuk pelaporan resmi, cocokkan nilai bawaan dengan teks POJK, SEOJK pelaksana, dan ketentuan perubahan yang berlaku. Nilai bawaan itu meliputi ambang modal inti, jenis risiko bertahap, parameter risiko inheren, matriks inheren × KPMR, dan batas waktu pelaporan. Nilai-nilai ini ada di `config/manrisk.php` blok `ojk`.

## 1. Ringkasan

| Area ketentuan | Fitur aplikasi | Status |
|---|---|---|
| Penerapan sesuai ukuran & kompleksitas (kelompok modal inti) | Profil BPR: jenis bank, modal inti, ambang penerapan penuh, jenis risiko wajib/bertahap | Terpenuhi |
| Jenis risiko BPR (6) dan BPRS (+ imbal hasil, investasi) | Taksonomi T1 berkode OJK (KRD, OPR, KPT, LIK, REP, STR, IMB, INV) | Terpenuhi |
| Pilar 1: pengawasan aktif Direksi & Dewan Komisaris | Peran Direksi/Dewan Komisaris/DPS, persetujuan berjenjang, pembahasan profil risiko | Terpenuhi (diperkuat rilis ini) |
| Pilar 2: kebijakan, prosedur, dan limit risiko | Pernyataan risk appetite, strategi risiko, kapasitas & limit, appetite/toleransi/limit per jenis risiko | Terpenuhi |
| Pilar 3: proses identifikasi, pengukuran, pemantauan, pengendalian & SIM risiko | Risk register, matriks, KRI rasio BPR, insiden & loss database, action plan, laporan | Terpenuhi |
| Pilar 4: sistem pengendalian intern | Kontrol & uji efektivitas, peran SKAI, audit trail | Terpenuhi |
| Organ: SKMR/Pejabat Eksekutif, Komite Manajemen Risiko, Komite Pemantau Risiko | Profil BPR + peringatan kelengkapan organ | Terpenuhi (diperkuat rilis ini) |
| Profil risiko semesteran (inheren × KPMR, komposit) | Modul Profil Risiko, PDF, tanggal pembahasan & penyampaian ke OJK | Terpenuhi (diperkuat rilis ini) |
| Produk dan aktivitas baru | Kajian PAB, persetujuan organ, opini DPS (BPRS), pelaporan ke OJK | Terpenuhi (diperkuat rilis ini) |

## 2. Rincian pemetaan

### 2.1 Cakupan penerapan dan jenis risiko

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Penerapan manajemen risiko disesuaikan dengan ukuran dan kompleksitas usaha; kewajiban penuh bagi bank dengan modal inti di atas ambang. | Pengaturan modal inti dengan ambang bawaan Rp50 miliar (`MR_OJK_MODAL_INTI_THRESHOLD`). Jenis risiko diberi status *wajib* atau *bertahap*. KPI "Kelompok penerapan: Penuh/Bertahap". | Pengaturan Organisasi → Profil BPR; Profil Risiko → KPI; `App\Support\Ojk::isLarge()` |
| BPR mengelola risiko kredit, operasional, kepatuhan, likuiditas, reputasi, dan stratejik. | Taksonomi T1 dibuat otomatis berkode OJK, dengan subkategori T2. Setiap risiko di register teragregasi ke jenis risikonya. | Kriteria & Taksonomi → Taksonomi; `CoreSeeder::seedOjkTaxonomy()` |
| BPRS menambah risiko imbal hasil dan risiko investasi, serta kepatuhan pada prinsip syariah. | Mengganti jenis bank ke BPRS menambahkan IMB & INV ke taksonomi dan profil risiko. Risiko kepatuhan mencakup prinsip syariah. | Uji `test_bprs_profile_includes_sharia_specific_risks`; E2E `ojk.mjs` |

### 2.2 Pilar 1: pengawasan aktif Direksi dan Dewan Komisaris

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Direksi menetapkan kebijakan, strategi, dan selera risiko. Dewan Komisaris mengevaluasi dan mengarahkan. | Pernyataan risk appetite (dasar & tanggal penetapan), strategi risiko selaras RBB, persetujuan berjenjang risiko dan kriteria, Executive Dashboard. | Pengaturan Organisasi; Persetujuan; Executive Dashboard |
| Dewan Komisaris (dan DPS bagi BPRS) mengawasi tanpa ikut menjalankan operasional. | Peran *Dewan Komisaris / DPS* bersifat baca-saja di seluruh modul. | Uji `test_board_role_is_read_only_oversight` |
| Hasil penilaian profil risiko dibahas Direksi dan Dewan Komisaris. | **Baru:** tanggal dan hasil pembahasan dicatat pada profil risiko final dan tampil di daftar serta PDF. | Profil Risiko → Tindak lanjut |
| Rapat komite terdokumentasi. | Konsultasi & komunikasi: jadwal, peserta, keputusan. | Konteks & Konsultasi |

### 2.3 Pilar 2: kebijakan, prosedur, dan penetapan limit

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Kebijakan dan prosedur manajemen risiko tertulis. | Dokumen & bukti berversi, ditautkan ke risiko, kontrol, dan action plan. Penilaian mandiri pilar POJK. | Dokumen & Bukti; Pilar POJK & ISO 31000 |
| Penetapan limit risiko. | Kapasitas risiko, limit total eksposur residual, serta appetite, toleransi, dan limit Rp per jenis risiko. Eksposur dibandingkan dengan limit. | Pengaturan Organisasi; Taksonomi; Evaluasi Risiko |
| Kriteria penilaian risiko yang konsisten. | Kriteria berversi dengan skema 5 peringkat OJK, riwayat versi, dan persetujuan. | Kriteria & Taksonomi |

### 2.4 Pilar 3: identifikasi, pengukuran, pemantauan, pengendalian, dan SIM risiko

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Identifikasi dan pengukuran risiko. | Risk register (inheren, residual, target), eksposur Rp, peta risiko 5×5, serta target dan realisasi per triwulan. | Risk Register; Peta Risiko; Evaluasi Risiko |
| Pemantauan risiko. | KRI rasio BPR (NPL, LDR, cash ratio, KPMM, BOPO, ROA) dengan ambang waspada/kritis, peringatan otomatis, residual monitoring, dan risk review. | KRI & Early Warning; Peringatan; Monitoring Residual |
| Pengendalian risiko. | Action plan dengan progres dan bukti, perbaikan berkelanjutan, dan pembelajaran. | Mitigasi & Action Plan; Perbaikan Berkelanjutan |
| Data kerugian dan kejadian. | Insiden dan loss event database, terhubung ke risiko dan profil risiko (insiden 6 bulan). | Insiden; Loss Event Database |
| Sistem informasi manajemen risiko dan pelaporan. | Laporan triwulanan (PDF/Excel), laporan profil risiko, kajian PAB, laporan terjadwal, dan AI analitik. | Laporan |

### 2.5 Pilar 4: sistem pengendalian intern

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Pengendalian intern yang menyeluruh dan diuji. | Pustaka kontrol, uji efektivitas berkala, dan risiko tanpa kontrol ditandai. | Kontrol & Efektivitas |
| Audit intern yang independen (SKAI). | Peran *Auditor (SKAI)* baca-saja ke seluruh data dan audit trail. | Administrasi → Audit trail |
| Jejak audit. | Seluruh perubahan data dicatat (siapa, kapan, sebelum/sesudah), ditambah log autentikasi dan MFA. | Audit trail & log autentikasi |

### 2.6 Organisasi dan fungsi manajemen risiko

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Bank dengan modal inti di atas ambang membentuk Satuan Kerja Manajemen Risiko (SKMR) dan Komite Manajemen Risiko. Bank lain dapat menunjuk Pejabat Eksekutif. | Pilihan pelaksana fungsi (SKMR/PE) dan komite (Audit, Pemantau Risiko, Manajemen Risiko). **Baru:** peringatan bila modal inti ≥ ambang tetapi SKMR atau Komite Manajemen Risiko belum ditetapkan. | Pengaturan Organisasi → Profil BPR |
| Fungsi manajemen risiko independen dari unit bisnis. | Peran dipisah: Risk Owner/Officer (lini 1), Risk Manager/Administrator (lini 2), dan Auditor (lini 3). Cakupan data dibatasi per unit. | Pengguna & Akun; kebijakan akses (`app/Policies`) |

### 2.7 Profil risiko

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Profil risiko disusun untuk bank secara keseluruhan. | Bank dengan beberapa kantor cabang: tampilan dan laporan dapat per kantor, tetapi Profil Risiko selalu tingkat bank (konsolidasi seluruh kantor); laporan konsolidasi memuat rekap per kantor. | Profil Risiko; uji `test_risk_profile_stays_bank_wide_regardless_of_office` |
| Penilaian profil risiko per semester (posisi akhir Juni dan akhir Desember). | Satu penilaian per posisi, dengan duplikasi ditolak. KPI mengingatkan posisi semester yang belum disusun. | Profil Risiko; uji `test_risk_profile_semester_flow` |
| Risiko inheren dan kualitas penerapan manajemen risiko (KPMR) dinilai per jenis risiko. Tingkat risiko ditetapkan dengan matriks. | Peringkat 1–5 inheren × KPMR → tingkat risiko (matriks dapat dikonfigurasi). Parameter inheren dan empat pilar KPMR ditampilkan. Ringkasan Risk Register per jenis risiko disertakan. | Profil Risiko → detail |
| Peringkat komposit ditetapkan. | Rata-rata tertimbang indikatif. Penetapan yang berbeda wajib beralasan. Finalisasi mengunci penilaian. | Uji & E2E `ojk.mjs` |
| Laporan profil risiko disampaikan kepada OJK. | Laporan PDF. **Baru:** tanggal dan nomor surat penyampaian dicatat, dan daftar menandai profil final yang *belum disampaikan*. | Profil Risiko; uji `test_risk_profile_board_review_and_ojk_reporting` |

### 2.8 Produk dan aktivitas baru (PAB)

| Ketentuan | Implementasi | Lokasi / bukti |
|---|---|---|
| Risiko produk/aktivitas baru dikaji sebelum diluncurkan dan sejalan dengan Rencana Bisnis Bank. | Kajian PAB berisi jenis, nilai, karakteristik, kesiapan SOP/sistem/SDM, dampak per jenis risiko, kesimpulan fungsi MR, dan risiko terkait di register. | Konteks & Konsultasi → Kajian PAB |
| Persetujuan oleh organ yang berwenang. Opini syariah DPS bagi BPRS. | Organ persetujuan Direksi/Dewan Komisaris. DPS hanya tersedia untuk BPRS. | Uji `test_new_product_activity_risk_assessment` |
| Rencana produk/aktivitas baru dilaporkan kepada OJK. | **Baru:** tanggal dan nomor laporan ke OJK pada kajian PAB (tidak boleh tanggal mendatang). Kartu menandai *belum dilaporkan*. PDF kajian memuatnya. | Uji `test_new_product_ojk_reporting_fields` |

## 3. Perubahan pada rilis ini

1. Migrasi `2026_12_01_000002_add_ojk_reporting_fields`: menambah kolom pembahasan Direksi/Dewan Komisaris dan penyampaian ke OJK pada `risk_profiles`, serta tanggal dan nomor laporan OJK pada `scopes` (PAB).
2. Endpoint `PUT /risk-profiles/{id}/governance`:
   - hanya untuk profil final dan peran penyusun (SKMR);
   - nomor surat wajib diisi bila tanggal penyampaian diisi;
   - tanggal tidak boleh di masa depan;
   - perubahan tercatat di audit trail.
3. Peringatan kelengkapan organ (SKMR dan Komite Manajemen Risiko) bagi bank dengan modal inti ≥ ambang.
4. Data demo diperbarui: profil final sudah dibahas dan disampaikan, dan PAB yang disetujui sudah dilaporkan.
5. Uji fitur dan E2E baru: `OjkComplianceTest` (2 tes tambahan) dan `tests/e2e/ojk.mjs`, yang mencakup:
   - Profil BPR: modal inti, BPR ⇄ BPRS;
   - PAB: CRUD dan PDF;
   - Profil Risiko: draf, validasi finalisasi, komposit beralasan, final, PDF, terkunci, dan posisi ganda.

## 4. Di luar cakupan / perlu verifikasi

- **Pengiriman laporan ke OJK.** Aplikasi tidak mengirim laporan ke sistem pelaporan OJK. Aplikasi hanya menyiapkan laporan dan mencatat bukti penyampaiannya.
- **Batas waktu penyampaian.** Batas waktu laporan profil risiko dan laporan PAB tidak dikodekan. Ikuti ketentuan OJK yang berlaku.
- **Matriks dan parameter penilaian.** Matriks inheren × KPMR, parameter inheren, dan bobot komposit adalah bawaan aplikasi. Sesuaikan dengan lampiran SEOJK yang berlaku.
- **Ketentuan terkait lain.** Ketentuan berikut tidak dimodelkan tersendiri, tetapi dapat dicatat sebagai risiko, kontrol, KRI, atau dokumen:
  - tata kelola BPR/BPRS;
  - APU-PPT;
  - kualitas aset dan PPAP;
  - batas maksimum pemberian kredit;
  - manajemen risiko TI;
  - pelindungan konsumen.
- **Perubahan regulasi.** Periksa apakah ada POJK/SEOJK baru yang mengubah atau menggantikan kedua POJK di atas. Jika ada, perbarui blok `ojk` di konfigurasi.
