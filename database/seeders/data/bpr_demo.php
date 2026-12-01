<?php

/*
 * Data demo fiktif bertema Bank Perekonomian Rakyat (BPR konvensional) untuk seluruh menu aplikasi.
 * Nama orang, bank, angka, dan kejadian adalah rekaan. Nominal dalam juta rupiah kecuali disebut lain.
 *
 * Format risiko (posisional):
 *  [kode, nama, pemilik, kategori T2, sasaran, proses, penyebab, peristiwa, dampak, 'sumber:jenis',
 *   inheren [L,I], residual [L,I], target [L,I], perlakuan, status, tren, tenggat, kontrol[], eksposur [inh,res,tgt] (juta),
 *   tanggal identifikasi, action plan [[judul, anggaran, bulan dari sekarang (negatif = lewat), progres, prioritas]], kajian PAB (opsional)]
 */
return [
    'settings' => [
        'bank_type' => 'bpr', 'modal_inti' => 58000000000, 'total_aset' => 642000000000, 'risk_function' => 'skmr', 'committees' => ['audit', 'risk_monitoring', 'risk_management'],
        'appetite_statement' => "Bank memiliki selera risiko moderat: pertumbuhan kredit dijaga dengan NPL gross paling tinggi 5%, cash ratio paling rendah 10%, LDR paling tinggi 92%, dan KPMM paling rendah 14%. Bank tidak menoleransi pelanggaran ketentuan APU-PPT, fraud internal, dan keterlambatan pelaporan kepada OJK.",
        'appetite_basis' => 'Keputusan Direksi No. 014/KEP-DIR/I/2026 tentang Pernyataan Selera Risiko', 'appetite_date' => '2026-01-15',
        'risk_strategy' => "Strategi risiko 2026 selaras dengan Rencana Bisnis Bank: pertumbuhan kredit UMKM 12% dengan diversifikasi sektor (porsi perdagangan maks. 40%), peningkatan dana murah melalui tabungan digital, penguatan SKMR dan kepatuhan APU-PPT, serta modernisasi core banking dengan DRC.",
        'risk_capacity' => 25000000000, 'risk_limit_total' => 18000000000, 'review_cycle' => 'quarterly', 'fiscal_year_start' => 1, 'currency' => 'IDR',
    ],
    // Batas eksposur residual per jenis risiko (Rp)
    'limits' => ['KRD' => 9000000000, 'OPR' => 4500000000, 'KPT' => 1000000000, 'LIK' => 2500000000, 'REP' => 500000000, 'STR' => 1500000000],

    // [nama, kode, tipe, anak[]] — multi kantor: Kantor Pusat (induk unit kantor pusat) dan Kantor Cabang (tipe branch)
    // beserta kantor kas di bawahnya; laporan dapat per kantor atau konsolidasi grup.
    'units' => [
        ['Kantor Pusat', 'KP', 'organization', [
        ['Direksi', 'DIR', 'directorate', [
            ['Direktorat Bisnis', 'DBS', 'directorate', [
                ['Divisi Kredit', 'KRD', 'division', [['Seksi Analis Kredit', 'AKR', 'unit', []], ['Seksi Penagihan & Penyelamatan Kredit', 'PPK', 'unit', []]]],
                ['Divisi Dana & Layanan Nasabah', 'DNL', 'division', []],
            ]],
            ['Direktorat Operasional & Kepatuhan', 'DOK', 'directorate', [
                ['Divisi Operasional & Teknologi Informasi', 'OTI', 'division', []],
                ['Divisi Keuangan & Akuntansi', 'KEU', 'division', []],
                ['Divisi SDM & Umum', 'SDM', 'division', []],
                ['Satuan Kerja Kepatuhan & APU-PPT', 'KPT', 'function', []],
            ]],
        ]],
        ['Satuan Kerja Manajemen Risiko', 'SKMR', 'function', []],
        ['Satuan Kerja Audit Intern', 'SKAI', 'function', []],
        ]],
        ['Kantor Cabang Sleman', 'KCS', 'branch', [['Kantor Kas Pasar Godean', 'KKG', 'cash_office', []]]],
        ['Kantor Cabang Bantul', 'KCB', 'branch', [['Kantor Kas Imogiri', 'KKI', 'cash_office', []]]],
        ['Kantor Cabang Kulon Progo', 'KCK', 'branch', [['Kantor Kas Wates', 'KKW', 'cash_office', []]]],
    ],

    // pemilik risiko: kunci => [nama, jabatan, unit]
    'people' => [
        'kredit' => ['Hendra Kusuma', 'Kepala Divisi Kredit', 'Divisi Kredit'],
        'dana' => ['Ratna Sari Dewi', 'Kepala Divisi Dana & Layanan Nasabah', 'Divisi Dana & Layanan Nasabah'],
        'oti' => ['Yudha Pratama', 'Kepala Divisi Operasional & TI', 'Divisi Operasional & Teknologi Informasi'],
        'keu' => ['Siti Rahmawati', 'Kepala Divisi Keuangan & Akuntansi', 'Divisi Keuangan & Akuntansi'],
        'sdm' => ['Bayu Aji Nugroho', 'Kepala Divisi SDM & Umum', 'Divisi SDM & Umum'],
        'kpt' => ['Dian Puspitasari', 'Kepala Satuan Kerja Kepatuhan & APU-PPT', 'Satuan Kerja Kepatuhan & APU-PPT'],
        'kcs' => ['Agus Santoso', 'Pemimpin Kantor Cabang Sleman', 'Kantor Cabang Sleman'],
        'kcb' => ['Wulan Andriani', 'Pemimpin Kantor Cabang Bantul', 'Kantor Cabang Bantul'],
        'kck' => ['Andi Firmansyah', 'Pemimpin Kantor Cabang Kulon Progo', 'Kantor Cabang Kulon Progo'],
        'kkg' => ['Wahyu Setiawan', 'Kepala Kantor Kas Pasar Godean', 'Kantor Kas Pasar Godean'],
        'kki' => ['Ani Rahayu', 'Kepala Kantor Kas Imogiri', 'Kantor Kas Imogiri'],
        'kkw' => ['Bambang Suryadi', 'Kepala Kantor Kas Wates', 'Kantor Kas Wates'],
        'dirbis' => ['Teguh Wibisono', 'Direktur Bisnis', 'Direktorat Bisnis'],
    ],
    // akun tambahan: [nama, email-lokal, peran, unit, jabatan]
    'users' => [
        ['Fajar Ramadhan', 'fajar.ramadhan', 'risk_officer', 'Kantor Cabang Sleman', 'Risk Officer KC Sleman'],
        ['Nita Kurniasih', 'nita.kurniasih', 'risk_officer', 'Kantor Cabang Bantul', 'Risk Officer KC Bantul'],
        ['Galih Saputra', 'galih.saputra', 'risk_officer', 'Kantor Cabang Kulon Progo', 'Risk Officer KC Kulon Progo'],
        ['Rizky Hidayat', 'rizky.hidayat', 'risk_officer', 'Divisi Operasional & Teknologi Informasi', 'Staf Keamanan Informasi'],
        ['Lestari Handayani', 'lestari.handayani', 'risk_officer', 'Divisi Dana & Layanan Nasabah', 'Supervisor Layanan Nasabah'],
        ['Eko Prasetyo', 'eko.prasetyo', 'risk_admin', 'Satuan Kerja Manajemen Risiko', 'Staf SKMR'],
        ['Intan Permatasari', 'intan.permatasari', 'auditor', 'Satuan Kerja Audit Intern', 'Auditor Intern'],
        ['Slamet Riyadi', 'slamet.riyadi', 'management', 'Direksi', 'Direktur Kepatuhan'],
        ['Kartika Wijayanti', 'kartika.wijayanti', 'board', null, 'Komisaris Independen / Ketua Komite Pemantau Risiko'],
    ],
    // posisi akun peran bawaan
    'roles' => [
        'risk_officer' => ['Divisi Kredit', 'Risk Officer Divisi Kredit'], 'risk_owner' => ['Divisi Kredit', 'Kepala Seksi Analis Kredit'],
        'risk_manager' => ['Satuan Kerja Manajemen Risiko', 'Kepala SKMR'], 'risk_admin' => ['Satuan Kerja Manajemen Risiko', 'Staf Senior SKMR'],
        'auditor' => ['Satuan Kerja Audit Intern', 'Kepala SKAI'], 'management' => ['Direksi', 'Direktur Utama'], 'board' => [null, 'Komisaris Utama'],
    ],

    'objectives' => [
        ['SS-1', 'Pertumbuhan kredit UMKM yang sehat', 'Kredit tumbuh 12% dengan NPL gross ≤ 5%'],
        ['SS-2', 'Penghimpunan dana dan likuiditas yang memadai', 'DPK tumbuh 10%; cash ratio ≥ 10%; LDR ≤ 92%'],
        ['SS-3', 'Efisiensi dan profitabilitas', 'BOPO ≤ 85%; ROA ≥ 2%'],
        ['SS-4', 'Kepatuhan dan tata kelola yang baik', 'Nihil sanksi OJK; laporan tepat waktu 100%'],
        ['SS-5', 'Layanan digital dan keandalan operasional', 'Ketersediaan core banking ≥ 99,5%; 15.000 pengguna mobile banking'],
    ],
    // [program, sasaran, unit, anggaran juta]
    'programs' => [
        ['Program Ekspansi Kredit UMKM & Klaster', 'SS-1', 'Divisi Kredit', 1800], ['Program Penyelamatan Kredit Bermasalah', 'SS-1', 'Divisi Kredit', 650],
        ['Program Tabungan Digital & Dana Murah', 'SS-2', 'Divisi Dana & Layanan Nasabah', 1200], ['Program Modernisasi Core Banking & DRC', 'SS-5', 'Divisi Operasional & Teknologi Informasi', 4200],
        ['Program Penguatan Kepatuhan & APU-PPT', 'SS-4', 'Satuan Kerja Kepatuhan & APU-PPT', 380], ['Program Efisiensi Biaya Operasional', 'SS-3', 'Divisi Keuangan & Akuntansi', 250],
    ],

    // kontrol: kode => [nama, tujuan, pemilik, frekuensi, tipe, mode, desain, operasi, terakhir diuji]
    'controls' => [
        'C-01' => ['Analisis 5C dan verifikasi lapangan sebelum komite kredit', 'Memastikan kelayakan debitur sebelum keputusan kredit', 'kredit', 'event', 'preventive', 'manual', 4, 3, '2026-10-20'],
        'C-02' => ['Komite kredit berjenjang sesuai batas wewenang memutus', 'Mencegah pemberian kredit di luar kewenangan', 'kredit', 'event', 'preventive', 'manual', 4, 4, '2026-10-20'],
        'C-03' => ['Pemantauan harian tunggakan (collectibility watchlist)', 'Mendeteksi dini kredit menunggak', 'kredit', 'daily', 'detective', 'automated', 4, 3, '2026-11-05'],
        'C-04' => ['Penilaian agunan oleh penilai independen untuk plafon > Rp500 juta', 'Memastikan nilai agunan wajar dan dapat dieksekusi', 'kredit', 'event', 'preventive', 'manual', 3, 2, '2026-09-15'],
        'C-05' => ['Pengikatan agunan notariil dan penyimpanan dokumen di khasanah', 'Menjamin hak bank atas agunan', 'kredit', 'event', 'preventive', 'manual', 4, 3, '2026-08-28'],
        'C-06' => ['Pemantauan limit konsentrasi sektor dan BMPK', 'Menjaga konsentrasi kredit dalam limit', 'kredit', 'monthly', 'detective', 'manual', 3, 3, '2026-10-31'],
        'C-07' => ['Rekonsiliasi kas teller dan dual control khasanah', 'Mencegah selisih dan penyalahgunaan kas', 'oti', 'daily', 'preventive', 'manual', 4, 3, '2026-11-12'],
        'C-08' => ['Pemisahan fungsi input dan otorisasi transaksi di core banking', 'Mencegah transaksi tidak sah', 'oti', 'daily', 'preventive', 'automated', 4, 4, '2026-10-10'],
        'C-09' => ['Backup harian database core banking ke DRC', 'Menjamin pemulihan data', 'oti', 'daily', 'corrective', 'automated', 4, 3, '2026-11-01'],
        'C-10' => ['Uji Disaster Recovery Plan tahunan', 'Memastikan layanan dapat dipulihkan', 'oti', 'annual', 'corrective', 'manual', 3, 2, '2026-06-20'],
        'C-11' => ['Multi-factor authentication & pemantauan anomali mobile banking', 'Mencegah pengambilalihan akun nasabah', 'oti', 'daily', 'preventive', 'automated', 4, 3, '2026-10-18'],
        'C-12' => ['Review hak akses pengguna core banking per triwulan', 'Mencegah akses tidak sah', 'oti', 'quarterly', 'detective', 'manual', 3, 2, '2026-09-30'],
        'C-13' => ['Customer Due Diligence & screening DTTOT/DPPSPM saat pembukaan rekening', 'Memenuhi ketentuan APU-PPT', 'kpt', 'event', 'preventive', 'automated', 4, 3, '2026-10-25'],
        'C-14' => ['Pemantauan transaksi keuangan mencurigakan (parameter red flag)', 'Mendeteksi dan melaporkan TKM ke PPATK', 'kpt', 'daily', 'detective', 'automated', 3, 3, '2026-11-08'],
        'C-15' => ['Kalender kewajiban pelaporan OJK/SLIK dengan pengingat berjenjang', 'Mencegah keterlambatan laporan', 'kpt', 'monthly', 'preventive', 'manual', 4, 3, '2026-11-10'],
        'C-16' => ['Proyeksi arus kas (maturity profile) mingguan', 'Mengantisipasi kebutuhan likuiditas', 'keu', 'weekly', 'detective', 'manual', 4, 3, '2026-11-14'],
        'C-17' => ['Contingency Funding Plan dan fasilitas pinjaman antarbank siaga', 'Menyediakan sumber dana darurat', 'keu', 'annual', 'corrective', 'manual', 3, 3, '2026-07-15'],
        'C-18' => ['Penanganan pengaduan nasabah maksimal 10 hari kerja', 'Menjaga kepuasan dan reputasi', 'dana', 'event', 'corrective', 'manual', 4, 3, '2026-10-30'],
        'C-19' => ['Pemantauan media sosial dan pemberitaan', 'Mendeteksi dini isu reputasi', 'dana', 'daily', 'detective', 'manual', 3, 3, '2026-11-02'],
        'C-20' => ['Rotasi dan cuti wajib pegawai frontliner', 'Mencegah fraud berulang', 'sdm', 'semester', 'preventive', 'manual', 4, 3, '2026-07-31'],
        'C-21' => ['Whistleblowing system dan investigasi fraud oleh SKAI', 'Mendeteksi dan menindak fraud', 'sdm', 'event', 'detective', 'manual', 3, 3, '2026-09-10'],
        'C-22' => ['Monitoring realisasi RBB bulanan oleh Direksi', 'Memastikan pencapaian target bisnis', 'dirbis', 'monthly', 'detective', 'manual', 4, 3, '2026-11-15'],
    ],

    'risks' => [
        // ---- Risiko Kredit ----
        ['R-001', 'Kenaikan NPL sektor perdagangan eceran', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'daya beli pasar tradisional melemah dan analisis arus kas debitur belum memperhitungkan musim', 'debitur pedagang eceran menunggak lebih dari 90 hari', 'NPL gross naik di atas 5%, PPAP bertambah dan laba tergerus', 'external:financial', [4, 5], [4, 4], [3, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-01', 'C-03'], [2800, 1900, 900], '2026-01-12',
            [['Restrukturisasi debitur terdampak sesuai POJK dengan analisis ulang arus kas', 25, -2, 100, 'high'], ['Penagihan intensif tim penyelamatan untuk tunggakan 60–90 hari', 40, -1, 65, 'critical'], ['Revisi pedoman analisis arus kas musiman sektor perdagangan', 10, 3, 30, 'medium']]],
        ['R-002', 'Konsentrasi kredit pada sektor perdagangan', 'kredit', 'Konsentrasi kredit/pembiayaan', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'target ekspansi dikejar melalui sektor yang paling dikenal AO', 'porsi kredit sektor perdagangan melampaui limit internal 40%', 'kerugian berlipat bila sektor perdagangan menurun serentak', 'internal:process', [4, 4], [3, 4], [2, 3], 'reduce', 'treating', 'flat', '2027-06-30', ['C-06'], [2200, 1400, 600], '2026-01-12',
            [['Menetapkan limit konsentrasi per sektor dan per wilayah dalam kebijakan kredit', 5, -4, 100, 'high'], ['Mengembangkan klaster kredit pertanian dan jasa', 120, 5, 35, 'medium']]],
        ['R-003', 'Agunan tidak dapat dieksekusi atau nilainya tidak wajar', 'kredit', 'Agunan dan pengikatan', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'penilaian agunan dilakukan internal tanpa pembanding dan sebagian sertifikat masih dalam proses balik nama', 'agunan debitur macet sulit dilelang atau laku di bawah nilai taksasi', 'recovery rate rendah dan kerugian kredit meningkat', 'internal:process', [3, 4], [3, 3], [2, 3], 'reduce', 'monitoring', 'flat', '2026-12-31', ['C-04', 'C-05'], [1200, 700, 450], '2026-01-20',
            [['Kerja sama dengan KJPP untuk penilaian agunan plafon > Rp500 juta', 45, -3, 100, 'medium'], ['Inventarisasi dan penyelesaian sertifikat yang belum terikat sempurna', 15, 0, 80, 'high']]],
        ['R-004', 'Kredit fiktif atau topengan oleh account officer', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'verifikasi lapangan hanya dilakukan AO yang sama dan target AO berbasis volume', 'pencairan kredit atas nama debitur fiktif atau pinjam nama', 'kerugian pokok kredit dan sanksi atas fraud', 'internal:people', [3, 5], [2, 4], [1, 4], 'reduce', 'treating', 'down', '2027-01-31', ['C-01', 'C-02', 'C-21'], [900, 400, 200], '2026-02-03',
            [['Verifikasi ulang 10% debitur baru oleh petugas independen (call-back & kunjungan)', 20, 1, 70, 'critical'], ['Menyeimbangkan KPI AO dengan kualitas portofolio', 0, -1, 100, 'high']]],
        ['R-005', 'Pelampauan BMPK kepada pihak terkait', 'kredit', 'Pihak terkait & BMPK', 'SS-4', 'Pemberian & pemantauan kredit UMKM', 'data kelompok peminjam terkait belum terintegrasi di core banking', 'penyediaan dana kepada pihak terkait melampaui batas maksimum', 'pelanggaran ketentuan BMPK dan sanksi OJK', 'internal:regulation', [2, 4], [2, 3], [1, 3], 'reduce', 'monitoring', 'flat', '2026-12-31', ['C-06'], [400, 150, 50], '2026-02-10',
            [['Menyusun daftar pihak terkait dan kelompok peminjam di core banking', 10, -2, 100, 'medium']]],
        ['R-006', 'Gagal bayar debitur KUR klaster pertanian akibat gagal panen', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'curah hujan ekstrem dan serangan hama di wilayah Bantul selatan', 'gagal panen massal pada debitur klaster padi', 'tunggakan serentak pada klaster dan kenaikan NPL cabang Bantul', 'external:infrastructure', [3, 4], [3, 3], [2, 3], 'share', 'treating', 'up', '2027-02-28', ['C-03'], [850, 520, 300], '2026-03-05',
            [['Mewajibkan asuransi usaha tani (AUTP) untuk kredit klaster', 30, 2, 40, 'high']], 'klaster_tani'],
        ['R-007', 'Penurunan kualitas kredit restrukturisasi', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Penagihan & penyelamatan kredit', 'restrukturisasi berulang tanpa perbaikan usaha debitur', 'debitur restrukturisasi kembali menunggak (re-default)', 'PPAP bertambah dan laba turun', 'internal:process', [4, 4], [4, 4], [2, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-03'], [1500, 1000, 500], '2026-03-18',
            [['Kriteria kelayakan restrukturisasi berbasis prospek usaha', 5, -1, 100, 'high'], ['Pendampingan usaha debitur restrukturisasi bersama dinas koperasi', 35, 4, 20, 'medium']]],
        ['R-008', 'Kredit macet akibat pelemahan usaha mitra channeling fintech', 'kredit', 'Konsentrasi kredit/pembiayaan', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'penilaian risiko mitra dan skema penjaminan kerja sama belum matang', 'mitra gagal menyalurkan angsuran dari end-user', 'kerugian kredit dan risiko reputasi bank', 'external:third_party', [3, 4], [3, 4], [2, 3], 'avoid', 'pending', 'flat', '2027-04-30', [], [1000, 1000, 400], '2026-11-04',
            [['Due diligence mitra fintech dan skema cash collateral 10%', 15, 2, 10, 'high']], 'channeling'],
        ['R-009', 'Kesalahan perhitungan PPAP dan kualitas aset', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-4', 'Akuntansi & pelaporan keuangan', 'parameter kolektibilitas diubah manual tanpa otorisasi berjenjang', 'PPAP yang dibentuk lebih rendah dari ketentuan', 'koreksi laba, temuan pemeriksaan OJK', 'internal:process', [2, 4], [2, 3], [1, 3], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-08'], [300, 120, 60], '2026-02-25',
            [['Otomasi kolektibilitas dan PPAP di core banking', 60, -3, 100, 'medium']]],
        ['R-010', 'Debitur besar di Kantor Cabang Sleman wanprestasi', 'kcs', 'Konsentrasi kredit/pembiayaan', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'satu debitur kontraktor menguasai 6% portofolio cabang dan bergantung pada proyek pemerintah daerah', 'pembayaran termin proyek tertunda sehingga angsuran macet', 'NPL cabang melonjak dan BMPK terlampaui bila restrukturisasi', 'external:financial', [3, 5], [3, 4], [2, 3], 'reduce', 'treating', 'up', '2027-01-31', ['C-03', 'C-06'], [1100, 800, 350], '2026-05-14',
            [['Pengikatan tambahan agunan dan cessie tagihan proyek', 8, -1, 100, 'critical'], ['Rencana pengurangan eksposur bertahap', 0, 3, 25, 'high']]],
        ['R-011', 'Penurunan kualitas kredit kantor kas Pasar Godean', 'kkg', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Penagihan & penyelamatan kredit', 'renovasi pasar membuat pedagang berpindah lokasi sementara', 'tunggakan kredit harian pedagang pasar meningkat', 'NPL kantor kas naik dan biaya penagihan bertambah', 'external:financial', [3, 3], [2, 3], [2, 2], 'retain', 'closed', 'down', '2026-09-30', ['C-03'], [300, 120, 80], '2026-02-18', [['Jadwal penagihan jemput bola di lokasi pasar sementara', 6, -4, 100, 'medium']]],
        ['R-012', 'Data SLIK debitur tidak akurat', 'kredit', 'Kualitas aset & kredit bermasalah', 'SS-4', 'Pelaporan kepada OJK', 'input data debitur tidak divalidasi dan pemutakhiran kolektibilitas terlambat', 'informasi debitur di SLIK keliru', 'keputusan kredit lembaga lain keliru, pengaduan nasabah, dan sanksi', 'internal:technology', [3, 3], [2, 3], [1, 3], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-15'], [150, 60, 30], '2026-03-02', [['Validasi otomatis data debitur sebelum unggah SLIK', 25, -2, 100, 'medium']]],

        // ---- Risiko Operasional ----
        ['R-013', 'Gangguan core banking system dan jaringan kantor', 'oti', 'Teknologi informasi & keamanan siber', 'SS-5', 'Operasional TI & core banking', 'server core banking menua dan jaringan kantor kas hanya satu penyedia', 'core banking tidak dapat diakses lebih dari 2 jam pada jam layanan', 'layanan teller dan mobile banking terhenti, antrean dan pengaduan nasabah', 'internal:technology', [4, 4], [3, 4], [2, 3], 'reduce', 'treating', 'down', '2027-03-31', ['C-09', 'C-10'], [800, 450, 200], '2026-01-08',
            [['Penggantian server core banking dan virtualisasi', 850, 2, 60, 'critical'], ['Jalur jaringan cadangan (provider kedua) untuk kantor kas', 48, -1, 100, 'high'], ['Uji DRP penuh dengan skenario switch-over', 20, 4, 0, 'high']]],
        ['R-014', 'Pengambilalihan akun mobile banking nasabah (social engineering)', 'oti', 'Teknologi informasi & keamanan siber', 'SS-5', 'Layanan mobile banking', 'nasabah membagikan OTP akibat penipuan berkedok petugas bank', 'dana nasabah dipindahkan pihak tidak berwenang', 'kerugian nasabah, tuntutan ganti rugi, dan risiko reputasi', 'external:technology', [4, 4], [4, 4], [2, 3], 'reduce', 'treating', 'up', '2027-01-31', ['C-11'], [600, 400, 150], '2026-04-10',
            [['Device binding dan notifikasi transaksi real-time', 95, 1, 75, 'critical'], ['Kampanye edukasi anti-penipuan kepada nasabah', 20, 2, 50, 'high']], 'tabungan_digital'],
        ['R-015', 'Kebocoran data pribadi nasabah', 'oti', 'Teknologi informasi & keamanan siber', 'SS-4', 'Operasional TI & core banking', 'hak akses berlebih dan ekspor data tanpa pengawasan', 'data nasabah tersebar ke pihak luar', 'sanksi UU Pelindungan Data Pribadi dan hilangnya kepercayaan', 'internal:technology', [3, 5], [3, 4], [2, 3], 'reduce', 'treating', 'flat', '2027-02-28', ['C-12'], [700, 500, 200], '2026-02-01',
            [['Data loss prevention dan masking data pada laporan', 70, -2, 30, 'high'], ['Penunjukan pejabat pelindungan data pribadi', 0, -2, 100, 'medium']]],
        ['R-016', 'Selisih kas teller dan penyalahgunaan kas khasanah', 'kcb', 'Fraud', 'SS-3', 'Operasional kas & teller', 'kunci khasanah dipegang satu orang saat jam sibuk', 'kas fisik kurang dibanding saldo sistem', 'kerugian kas dan indikasi fraud internal', 'internal:people', [3, 4], [2, 3], [1, 3], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-07', 'C-20'], [200, 60, 30], '2026-02-14',
            [['Penerapan dual control dan CCTV di ruang khasanah semua kantor', 35, -3, 100, 'high']]],
        ['R-017', 'Fraud internal pada pencairan deposito', 'dana', 'Fraud', 'SS-4', 'Penghimpunan dana', 'spesimen tanda tangan dan konfirmasi deposan tidak diverifikasi untuk pencairan sebelum jatuh tempo', 'deposito dicairkan tanpa sepengetahuan deposan', 'kerugian penggantian dana deposan dan reputasi', 'internal:people', [2, 5], [2, 4], [1, 4], 'reduce', 'treating', 'flat', '2027-01-31', ['C-08', 'C-21'], [500, 250, 100], '2026-03-21',
            [['Konfirmasi telepon wajib untuk pencairan sebelum jatuh tempo', 0, -1, 100, 'critical'], ['Verifikasi biometrik spesimen di core banking', 40, 3, 20, 'high']]],
        ['R-018', 'Turnover account officer berpengalaman', 'sdm', 'Sumber daya manusia', 'SS-1', 'Pengelolaan SDM', 'remunerasi kalah bersaing dengan bank umum dan fintech', 'AO senior keluar membawa nasabah', 'penurunan pertumbuhan kredit dan kualitas analisis', 'internal:people', [4, 3], [3, 3], [2, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-22'], [450, 300, 150], '2026-04-02',
            [['Skema insentif berbasis kualitas portofolio dan retensi', 120, -1, 40, 'high'], ['Program kaderisasi AO muda', 45, 5, 25, 'medium']]],
        ['R-019', 'Pejabat belum memiliki sertifikasi manajemen risiko', 'sdm', 'Sumber daya manusia', 'SS-4', 'Pengelolaan SDM', 'jadwal sertifikasi terbatas dan anggaran pelatihan kecil', 'pejabat eksekutif belum bersertifikat sesuai ketentuan', 'temuan OJK dan penerapan MR kurang efektif', 'internal:regulation', [3, 3], [2, 3], [1, 2], 'reduce', 'treating', 'down', '2026-12-31', [], [100, 40, 10], '2026-01-25',
            [['Sertifikasi manajemen risiko jenjang 1–2 untuk 12 pejabat', 60, 0, 85, 'high']]],
        ['R-020', 'Kegagalan layanan penyedia jasa TI (alih daya)', 'oti', 'Kejadian eksternal & alih daya', 'SS-5', 'Operasional TI & core banking', 'ketergantungan pada satu vendor core banking tanpa SLA yang tegas', 'vendor terlambat menangani gangguan kritis', 'downtime berkepanjangan dan biaya tambahan', 'external:third_party', [3, 4], [3, 3], [2, 3], 'share', 'monitoring', 'flat', '2027-02-28', ['C-10'], [400, 250, 120], '2026-02-20',
            [['Amandemen kontrak dengan SLA, penalti, dan hak audit', 0, -2, 100, 'high']]],
        ['R-021', 'Banjir di Kantor Kas Imogiri', 'kki', 'Kejadian eksternal & alih daya', 'SS-5', 'Operasional kas & teller', 'lokasi kantor kas berada di dataran rendah dekat sungai', 'banjir merendam kantor kas dan arsip', 'layanan terhenti, kerusakan aset dan dokumen', 'external:infrastructure', [2, 4], [2, 3], [1, 3], 'share', 'monitoring', 'flat', '2026-12-31', [], [150, 60, 30], '2026-03-10',
            [['Asuransi aset dan pemindahan arsip ke lantai dua', 18, -5, 100, 'medium']]],
        ['R-022', 'Kesalahan proses transfer dan kliring', 'oti', 'Proses & prosedur', 'SS-5', 'Operasional kas & teller', 'input manual nomor rekening tujuan tanpa validasi nama', 'dana ditransfer ke rekening yang salah', 'kerugian pengembalian dana dan pengaduan', 'internal:process', [3, 3], [2, 3], [2, 2], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-08'], [120, 50, 20], '2026-04-15',
            [['Validasi nama rekening tujuan (account inquiry) sebelum transfer', 15, -2, 100, 'medium']]],
        ['R-023', 'Serangan ransomware pada jaringan kantor', 'oti', 'Teknologi informasi & keamanan siber', 'SS-5', 'Operasional TI & core banking', 'patch sistem operasi tertunda dan pegawai belum terlatih mengenali phishing', 'data dan sistem terenkripsi oleh ransomware', 'layanan lumpuh, kehilangan data, dan tuntutan', 'external:technology', [3, 5], [2, 5], [2, 4], 'reduce', 'treating', 'flat', '2027-01-31', ['C-09', 'C-12'], [900, 450, 250], '2026-05-06',
            [['Endpoint detection & response di seluruh PC', 110, 1, 55, 'critical'], ['Simulasi phishing triwulanan', 12, 3, 50, 'medium']]],
        ['R-024', 'Pemalsuan dokumen kredit (KTP, slip gaji, sertifikat)', 'kcs', 'Fraud', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'verifikasi dokumen hanya visual tanpa cek Dukcapil/BPN', 'kredit dicairkan berdasarkan dokumen palsu', 'kerugian pokok kredit dan biaya hukum', 'external:people', [3, 4], [2, 4], [2, 3], 'reduce', 'treating', 'flat', '2027-01-31', ['C-01'], [500, 300, 150], '2026-06-02',
            [['Integrasi verifikasi NIK Dukcapil di modul kredit', 35, 2, 30, 'high'], ['Pengecekan sertifikat ke BPN untuk setiap agunan tanah', 5, -1, 100, 'high']]],
        ['R-025', 'Kesalahan perhitungan bunga dan denda pinjaman', 'oti', 'Proses & prosedur', 'SS-3', 'Operasional TI & core banking', 'perubahan parameter produk tanpa uji regresi', 'bunga dan denda debitur salah hitung', 'pengembalian dana, pengaduan, dan teguran', 'internal:technology', [2, 3], [2, 2], [1, 2], 'retain', 'closed', 'down', '2026-08-31', ['C-08'], [80, 20, 10], '2026-02-27', [['Prosedur uji regresi parameter produk', 0, -5, 100, 'medium']]],
        ['R-026', 'Hilangnya dokumen asli agunan', 'kredit', 'Proses & prosedur', 'SS-1', 'Penagihan & penyelamatan kredit', 'peminjaman dokumen khasanah tidak tercatat sistem', 'sertifikat agunan hilang saat pelunasan', 'tuntutan debitur dan biaya penggantian', 'internal:process', [2, 4], [2, 3], [1, 3], 'reduce', 'draft', 'flat', '2027-03-31', ['C-05'], [250, 150, 60], '2026-11-20', [['Register digital peminjaman dokumen agunan', 20, 3, 0, 'medium']]],

        // ---- Risiko Kepatuhan ----
        ['R-027', 'Keterlambatan atau kesalahan laporan kepada OJK', 'kpt', 'Pelaporan kepada OJK', 'SS-4', 'Pelaporan kepada OJK', 'penyusunan laporan bergantung pada satu staf dan data masih diolah manual', 'laporan bulanan/APOLO terlambat atau perlu koreksi', 'denda administratif dan penilaian tata kelola menurun', 'internal:regulation', [3, 4], [2, 4], [1, 3], 'reduce', 'treating', 'down', '2026-12-31', ['C-15'], [200, 120, 30], '2026-01-18',
            [['Backup personel dan checklist pelaporan', 0, -3, 100, 'high'], ['Otomasi pengambilan data laporan dari core banking', 55, 2, 45, 'medium']]],
        ['R-028', 'Kelemahan penerapan APU-PPT', 'kpt', 'APU-PPT', 'SS-4', 'Kepatuhan APU-PPT', 'pemutakhiran data nasabah berisiko tinggi belum lengkap dan parameter red flag terbatas', 'transaksi keuangan mencurigakan tidak terdeteksi atau terlambat dilaporkan ke PPATK', 'sanksi OJK/PPATK dan bank dimanfaatkan untuk pencucian uang', 'internal:regulation', [4, 5], [3, 5], [2, 3], 'reduce', 'treating', 'up', '2027-02-28', ['C-13', 'C-14'], [500, 350, 120], '2026-01-22',
            [['Pemutakhiran data (CDD/EDD) nasabah berisiko tinggi', 15, -1, 60, 'critical'], ['Penambahan skenario red flag di aplikasi APU-PPT', 30, 3, 20, 'high']]],
        ['R-029', 'Ketidaksesuaian dengan ketentuan perlindungan konsumen', 'kpt', 'Perlindungan konsumen', 'SS-4', 'Penghimpunan dana', 'ringkasan informasi produk belum diperbarui dan biaya tidak diungkap jelas', 'nasabah mengajukan pengaduan atas biaya tersembunyi', 'teguran OJK dan kewajiban penggantian', 'internal:regulation', [3, 3], [2, 3], [1, 2], 'reduce', 'monitoring', 'flat', '2026-12-31', ['C-18'], [100, 50, 20], '2026-03-15', [['Pembaruan RIPLAY seluruh produk', 8, -2, 100, 'medium']]],
        ['R-030', 'Pelampauan batas wewenang memutus kredit', 'kpt', 'Ketentuan prudensial OJK', 'SS-4', 'Pemberian & pemantauan kredit UMKM', 'pemecahan plafon kredit untuk menghindari komite yang lebih tinggi', 'kredit diputus di luar kewenangan', 'pelanggaran SOP dan potensi kerugian', 'internal:process', [2, 4], [2, 3], [1, 3], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-02'], [300, 100, 50], '2026-02-12', [['Deteksi otomatis pemecahan plafon (split loan) di core banking', 18, -1, 100, 'high']]],
        ['R-031', 'Perubahan ketentuan OJK tidak segera diterapkan', 'kpt', 'Ketentuan prudensial OJK', 'SS-4', 'Kepatuhan APU-PPT', 'pemantauan regulasi belum terstruktur', 'kebijakan internal tertinggal dari ketentuan terbaru', 'pelanggaran ketentuan saat pemeriksaan', 'external:regulation', [3, 3], [2, 3], [2, 2], 'reduce', 'treating', 'flat', '2026-12-31', ['C-15'], [80, 40, 20], '2026-04-20', [['Register regulasi dan analisis kesenjangan bulanan', 0, 0, 70, 'medium']]],
        ['R-032', 'Pelanggaran ketentuan suku bunga penjaminan LPS', 'dana', 'Ketentuan prudensial OJK', 'SS-2', 'Penghimpunan dana', 'tekanan mempertahankan deposan besar dengan bunga khusus', 'bunga deposito melebihi tingkat bunga penjaminan LPS', 'simpanan tidak dijamin LPS dan risiko reputasi', 'internal:regulation', [2, 4], [2, 3], [1, 3], 'avoid', 'pending', 'flat', '2027-01-31', ['C-16'], [150, 100, 0], '2026-11-12', [['Kebijakan pricing deposito dengan batas bunga LPS', 0, 1, 0, 'high']]],
        ['R-033', 'Tidak terpenuhinya kewajiban sertifikasi dan fit & proper', 'kpt', 'Ketentuan prudensial OJK', 'SS-4', 'Pengelolaan SDM', 'pengangkatan pejabat eksekutif tanpa pengecekan persyaratan', 'pejabat menjabat tanpa memenuhi persyaratan OJK', 'teguran dan perintah penggantian pejabat', 'internal:regulation', [2, 3], [1, 3], [1, 2], 'retain', 'closed', 'down', '2026-07-31', [], [50, 10, 0], '2026-02-05', [['Checklist persyaratan pejabat eksekutif', 0, -6, 100, 'medium']]],

        // ---- Risiko Likuiditas ----
        ['R-034', 'Penarikan dana besar oleh deposan inti', 'keu', 'Konsentrasi deposan', 'SS-2', 'Pengelolaan likuiditas', '25 deposan inti menguasai 31% dana pihak ketiga', 'beberapa deposan inti menarik dana bersamaan', 'cash ratio turun di bawah batas dan bank harus meminjam antarbank', 'external:financial', [4, 4], [4, 4], [2, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-16', 'C-17'], [1600, 1000, 500], '2026-01-10',
            [['Program tabungan ritel untuk diversifikasi pendanaan', 90, 4, 35, 'high'], ['Perjanjian standby facility dengan bank umum mitra', 0, -2, 100, 'critical']]],
        ['R-035', 'Cash ratio di bawah batas internal', 'keu', 'Kecukupan aset likuid', 'SS-2', 'Pengelolaan likuiditas', 'penempatan dana di bank lain berjangka panjang demi imbal hasil', 'aset likuid tidak cukup memenuhi kewajiban jangka pendek', 'gagal bayar penarikan dan penilaian kesehatan turun', 'internal:financial', [3, 4], [2, 4], [2, 3], 'reduce', 'monitoring', 'flat', '2026-12-31', ['C-16'], [900, 450, 250], '2026-01-10', [['Kebijakan komposisi aset likuid minimum 12% DPK', 0, -3, 100, 'high']]],
        ['R-036', 'Kesenjangan jatuh tempo deposito dan kredit', 'keu', 'Kesenjangan jatuh tempo', 'SS-2', 'Pengelolaan likuiditas', 'deposito didominasi tenor 1 bulan sementara kredit bertenor 3–5 tahun', 'gap likuiditas negatif pada bucket < 1 bulan', 'biaya dana meningkat untuk menutup gap', 'internal:financial', [3, 3], [3, 3], [2, 3], 'reduce', 'treating', 'flat', '2027-06-30', ['C-16'], [600, 450, 250], '2026-02-08', [['Produk deposito berjangka 6–12 bulan dengan insentif', 25, 3, 40, 'medium']]],
        ['R-037', 'LDR melampaui batas akibat ekspansi kredit', 'keu', 'Kecukupan aset likuid', 'SS-2', 'Pengelolaan likuiditas', 'pertumbuhan kredit lebih cepat dari pertumbuhan DPK', 'LDR melampaui 92%', 'likuiditas ketat dan ekspansi harus ditahan', 'internal:financial', [3, 3], [3, 3], [2, 2], 'reduce', 'treating', 'up', '2027-03-31', ['C-16', 'C-22'], [500, 380, 200], '2026-06-10', [['Penyelarasan target kredit dan DPK per cabang', 0, 1, 50, 'high']]],
        ['R-038', 'Rush akibat isu negatif di media sosial', 'dana', 'Konsentrasi deposan', 'SS-2', 'Pengelolaan likuiditas', 'kabar bohong tentang kesehatan bank menyebar di grup percakapan', 'penarikan dana massal di kantor kas', 'krisis likuiditas', 'external:people', [2, 5], [2, 4], [1, 4], 'reduce', 'monitoring', 'flat', '2027-01-31', ['C-17', 'C-19'], [1200, 600, 300], '2026-04-28', [['Protokol komunikasi krisis bersama LPS dan OJK', 10, -1, 100, 'high']]],

        // ---- Risiko Reputasi ----
        ['R-039', 'Pengaduan nasabah viral di media sosial', 'dana', 'Pengaduan nasabah', 'SS-5', 'Layanan nasabah', 'penanganan pengaduan lambat dan tidak ada kanal resmi daring', 'keluhan nasabah menjadi viral', 'citra bank turun dan nasabah berpindah', 'external:people', [3, 4], [3, 3], [2, 3], 'reduce', 'treating', 'up', '2027-01-31', ['C-18', 'C-19'], [300, 180, 80], '2026-03-25',
            [['Kanal pengaduan WhatsApp resmi dengan SLA 1×24 jam', 15, -1, 100, 'high'], ['Pelatihan service excellence frontliner', 25, 2, 40, 'medium']]],
        ['R-040', 'Penagihan oleh pihak ketiga yang tidak beretika', 'kredit', 'Pemberitaan negatif', 'SS-4', 'Penagihan & penyelamatan kredit', 'pengawasan atas jasa penagihan pihak ketiga lemah', 'penagih melakukan intimidasi kepada debitur', 'pengaduan ke OJK dan pemberitaan negatif', 'external:third_party', [2, 4], [2, 3], [1, 3], 'avoid', 'monitoring', 'flat', '2026-12-31', ['C-18'], [150, 60, 20], '2026-05-20', [['Kode etik penagihan dan evaluasi vendor penagihan', 0, -2, 100, 'medium']]],
        ['R-041', 'Gangguan layanan pada hari raya', 'oti', 'Pemberitaan negatif', 'SS-5', 'Layanan nasabah', 'lonjakan transaksi menjelang Idulfitri melebihi kapasitas', 'antrean panjang dan aplikasi lambat', 'keluhan publik dan pemberitaan lokal', 'internal:technology', [3, 3], [2, 3], [2, 2], 'reduce', 'draft', 'flat', '2027-03-31', ['C-09'], [120, 80, 40], '2026-11-25', [['Rencana kapasitas dan jadwal layanan khusus hari raya', 10, 3, 0, 'medium']]],

        // ---- Risiko Stratejik ----
        ['R-042', 'Target penyaluran kredit RBB tidak tercapai', 'dirbis', 'Pencapaian RBB', 'SS-1', 'Perencanaan & pemantauan RBB', 'persaingan KUR bank umum dan pengetatan analisis kredit', 'realisasi kredit di bawah 90% target RBB', 'pendapatan bunga dan laba di bawah rencana', 'external:financial', [4, 3], [3, 3], [2, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-22'], [700, 450, 200], '2026-01-05',
            [['Program kredit klaster dan kerja sama koperasi', 80, 2, 45, 'high'], ['Evaluasi bulanan pencapaian per cabang dan AO', 0, -1, 100, 'medium']]],
        ['R-043', 'Persaingan dengan fintech lending dan bank digital', 'dirbis', 'Persaingan & posisi bisnis', 'SS-5', 'Perencanaan & pemantauan RBB', 'proses kredit BPR lebih lama dan belum ada pengajuan daring', 'nasabah UMKM muda beralih ke pinjaman daring', 'pangsa pasar menurun', 'external:technology', [4, 3], [3, 3], [2, 3], 'reduce', 'treating', 'flat', '2027-06-30', ['C-22'], [500, 350, 150], '2026-02-16',
            [['Pengajuan kredit daring melalui mobile banking', 150, 6, 15, 'high']], 'tabungan_digital'],
        ['R-044', 'Penurunan profitabilitas (BOPO meningkat)', 'keu', 'Pencapaian RBB', 'SS-3', 'Perencanaan & pemantauan RBB', 'biaya dana naik dan pembentukan PPAP bertambah', 'BOPO melampaui 85% dan ROA di bawah 2%', 'kemampuan memupuk modal melemah', 'internal:financial', [3, 4], [3, 3], [2, 3], 'reduce', 'pending', 'up', '2027-03-31', ['C-22'], [600, 400, 200], '2026-10-28', [['Program efisiensi biaya non-bunga 8%', 0, 2, 20, 'high']]],
        // ---- risiko kantor cabang & kantor kas (multi kantor) ----
        ['R-045', 'Kualitas kredit ekspansi wilayah sekitar bandara YIA', 'kck', 'Kualitas aset & kredit bermasalah', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'cabang baru mengejar target penyaluran di pasar yang belum dikenal; data historis debitur terbatas', 'kredit usaha penunjang bandara (kos, kuliner, transportasi) menunggak setelah lalu lintas penumpang menurun', 'NPL cabang naik dan PPAP bertambah', 'external:financial', [4, 4], [4, 4], [2, 3], 'reduce', 'treating', 'up', '2027-03-31', ['C-01', 'C-03'], [1400, 1100, 450], '2026-04-20', [['Plafon awal dibatasi Rp50 juta per debitur baru selama 12 bulan', 0, -2, 100, 'high'], ['Survei pasar dan pemetaan sektor usaha sekitar YIA', 12, 1, 60, 'high']]],
        ['R-046', 'Kesiapan SDM dan SOP cabang baru Kulon Progo', 'kck', 'Sumber daya manusia', 'SS-5', 'Operasional kas & teller', 'sebagian besar pegawai cabang baru direkrut dalam 6 bulan terakhir dan belum bersertifikat', 'kesalahan proses pembukaan rekening dan pencairan kredit', 'temuan audit, keluhan nasabah, dan potensi kerugian operasional', 'internal:people', [3, 3], [3, 3], [2, 2], 'reduce', 'treating', 'flat', '2026-12-31', ['C-08', 'C-20'], [250, 180, 80], '2026-05-06', [['Pendampingan (buddy) pegawai senior dari Kantor Pusat selama 3 bulan', 15, -1, 100, 'medium'], ['Sertifikasi manajemen risiko jenjang 1 untuk seluruh pejabat cabang', 40, 2, 35, 'medium']]],
        ['R-047', 'Persaingan KUR bank umum di Wates', 'kck', 'Persaingan & posisi bisnis', 'SS-1', 'Perencanaan & pemantauan RBB', 'bank umum menawarkan KUR berbunga rendah dan proses digital', 'target penyaluran kredit cabang tidak tercapai', 'pencapaian RBB cabang di bawah 80%', 'external:financial', [3, 3], [3, 3], [2, 3], 'reduce', 'monitoring', 'up', '2027-06-30', ['C-22'], [400, 350, 200], '2026-07-15', [['Program kemitraan dengan koperasi tani dan BUMDes', 20, 3, 15, 'medium']]],
        ['R-048', 'CDD nasabah baru cabang tidak lengkap', 'kck', 'APU-PPT', 'SS-4', 'Pembukaan rekening & CDD', 'volume pembukaan rekening tinggi saat promosi pembukaan cabang', 'data profil dan sumber dana nasabah tidak dimutakhirkan', 'sanksi OJK dan risiko pencucian uang', 'internal:regulation', [3, 4], [2, 4], [1, 3], 'reduce', 'treating', 'down', '2026-12-31', ['C-13', 'C-14'], [150, 90, 40], '2026-06-12', [['Pemutakhiran CDD 1.200 rekening promosi', 6, -1, 85, 'high']]],
        ['R-049', 'Antrean dan keluhan layanan Kantor Kas Wates', 'kkw', 'Pengaduan nasabah', 'SS-5', 'Penanganan pengaduan', 'hanya satu teller dan satu customer service saat hari pasar', 'antrean lebih dari 45 menit dan keluhan di media sosial', 'reputasi kantor kas menurun dan nasabah berpindah', 'external:people', [3, 2], [2, 2], [2, 1], 'reduce', 'monitoring', 'down', '2026-12-31', ['C-18'], [60, 30, 15], '2026-08-04', [['Teller tambahan pada hari pasar (Pon & Kliwon)', 4, -2, 100, 'low']]],
        ['R-050', 'Kas keliling dan setoran pedagang Pasar Godean', 'kkg', 'Fraud', 'SS-3', 'Operasional kas & teller', 'petugas kas keliling menerima setoran tunai di pasar tanpa bukti cetak real-time', 'setoran pedagang tidak dibukukan pada hari yang sama', 'selisih kas, klaim nasabah, dan indikasi fraud', 'internal:people', [3, 4], [2, 3], [1, 3], 'reduce', 'treating', 'flat', '2027-01-31', ['C-07', 'C-20'], [180, 70, 30], '2026-05-22', [['Perangkat EDC/mobile collection dengan bukti setor otomatis', 45, 2, 50, 'high']]],
        ['R-051', 'Konsentrasi deposan besar KC Sleman', 'kcs', 'Konsentrasi deposan', 'SS-2', 'Pengelolaan likuiditas', 'tiga deposan institusi menguasai 31% DPK cabang', 'penarikan serentak saat jatuh tempo deposito', 'cash ratio cabang turun dan bergantung pada dana Kantor Pusat', 'external:financial', [3, 3], [3, 3], [2, 2], 'reduce', 'treating', 'up', '2027-03-31', ['C-16', 'C-17'], [700, 550, 300], '2026-09-09', [['Diversifikasi dana: tabungan pedagang & payroll UMKM', 10, 4, 20, 'medium']]],
        ['R-052', 'Kredit klaster pertanian gagal panen di Bantul', 'kcb', 'Konsentrasi kredit/pembiayaan', 'SS-1', 'Pemberian & pemantauan kredit UMKM', 'anomali cuaca dan serangan hama wereng pada musim tanam II', 'angsuran kelompok tani tertunda serentak', 'NPL cabang naik dan restrukturisasi massal', 'external:financial', [3, 4], [3, 3], [2, 2], 'share', 'treating', 'up', '2027-02-28', ['C-03', 'C-06'], [900, 520, 260], '2026-08-26', [['Klaim asuransi usaha tani untuk lahan puso', 0, 1, 60, 'high'], ['Penjadwalan ulang angsuran sesuai siklus panen', 0, -1, 100, 'high']], 'klaster_tani'],
        ['R-053', 'Keamanan fisik khasanah Kantor Kas Imogiri', 'kki', 'Kejadian eksternal & alih daya', 'SS-5', 'Operasional kas & teller', 'CCTV dan alarm belum terhubung ke pusat pemantauan', 'pencurian atau perampokan di luar jam operasional', 'kehilangan kas dan aset, cedera pegawai', 'external:infrastructure', [2, 4], [2, 3], [1, 3], 'share', 'monitoring', 'flat', '2026-12-31', ['C-07'], [120, 60, 30], '2026-03-30', [['Integrasi alarm & CCTV ke ruang kendali Kantor Pusat', 22, -1, 100, 'medium']]],
        ['R-054', 'Biaya operasional cabang Kulon Progo di atas anggaran', 'kck', 'Pencapaian RBB', 'SS-3', 'Perencanaan & pemantauan RBB', 'biaya sewa, promosi, dan rekrutmen cabang baru melebihi rencana', 'BOPO cabang di atas 110% hingga akhir tahun', 'menekan profitabilitas konsolidasi', 'internal:financial', [3, 3], [3, 3], [2, 2], 'reduce', 'pending', 'up', '2027-06-30', ['C-22'], [300, 260, 120], '2026-10-30', [['Rencana break-even cabang 24 bulan dan pemantauan BOPO bulanan', 0, 2, 10, 'medium']]],
    ],

    // KRI: [nama, satuan, risiko, ambang waspada, ambang kritis, desimal, 12 nilai bulanan (lama→baru)]
    'kris' => [
        ['NPL gross', '%', 'R-001', 4.5, 5.0, 2, [3.9, 4.0, 4.1, 4.0, 4.2, 4.3, 4.4, 4.5, 4.7, 4.8, 5.1, 5.3]],
        ['Loan to Deposit Ratio (LDR)', '%', 'R-037', 92, 94, 1, [86.2, 87.0, 87.5, 88.1, 88.6, 89.4, 90.2, 90.8, 91.5, 92.3, 92.8, 93.1]],
        ['Cash ratio', '%', 'R-035', 10, 4.05, 2, [14.2, 13.8, 13.5, 13.1, 12.7, 12.9, 12.2, 11.8, 11.4, 10.9, 10.6, 9.8]],
        ['KPMM (rasio kecukupan modal)', '%', 'R-044', 14, 12, 2, [23.4, 23.1, 22.9, 22.7, 22.4, 22.1, 21.8, 21.5, 21.3, 21.0, 20.8, 20.6]],
        ['BOPO', '%', 'R-044', 85, 90, 1, [81.5, 82.0, 82.4, 82.8, 83.1, 83.6, 84.0, 84.4, 84.9, 85.3, 85.8, 86.2]],
        ['Return on Assets (ROA)', '%', 'R-044', 2, 1.5, 2, [2.45, 2.40, 2.36, 2.31, 2.27, 2.20, 2.15, 2.10, 2.04, 1.98, 1.93, 1.88]],
        ['Konsentrasi 25 deposan inti terhadap DPK', '%', 'R-034', 30, 35, 1, [27.5, 27.8, 28.1, 28.3, 28.9, 29.4, 29.8, 30.2, 30.6, 31.0, 31.2, 31.4]],
        ['Kredit restrukturisasi terhadap total kredit', '%', 'R-007', 8, 10, 1, [6.1, 6.2, 6.4, 6.5, 6.7, 6.8, 7.0, 7.3, 7.5, 7.8, 8.1, 8.4]],
        ['Porsi kredit sektor perdagangan', '%', 'R-002', 40, 45, 1, [43.5, 43.2, 42.8, 42.6, 42.1, 41.8, 41.5, 41.2, 40.9, 40.7, 40.5, 40.3]],
        ['Downtime core banking', 'jam/bulan', 'R-013', 2, 4, 1, [0.8, 1.2, 0.6, 1.5, 0.9, 2.4, 1.1, 0.7, 4.6, 1.3, 0.8, 0.9]],
        ['Kejadian fraud internal', 'kejadian/bulan', 'R-016', 0, 1, 0, [0, 0, 1, 0, 0, 0, 0, 2, 0, 0, 0, 0]],
        ['Pengaduan nasabah', 'kasus/bulan', 'R-039', 15, 25, 0, [9, 11, 8, 12, 14, 26, 13, 12, 16, 18, 17, 19]],
        ['Laporan OJK terlambat', 'laporan/bulan', 'R-027', 0, 1, 0, [1, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0]],
        ['Transaksi mencurigakan belum dilaporkan > 3 hari', 'kasus', 'R-028', 0, 2, 0, [0, 1, 0, 0, 2, 1, 0, 1, 1, 2, 1, 3]],
        ['Pencapaian penyaluran kredit vs RBB', '%', 'R-042', 90, 80, 1, [101.2, 99.5, 98.1, 97.0, 95.8, 94.2, 93.5, 92.4, 91.0, 90.3, 89.2, 88.6]],
        ['Turnover account officer (tahunan)', '%', 'R-018', 15, 20, 1, [10.5, 11.0, 11.2, 12.0, 12.4, 13.1, 13.8, 14.6, 15.2, 15.9, 16.4, 17.0]],
        ['Penyediaan dana kepada pihak terkait terhadap modal', '%', 'R-005', 8, 10, 1, [5.2, 5.3, 5.1, 5.6, 5.8, 5.7, 6.0, 6.1, 6.0, 6.2, 6.3, 6.1]],
        // KRI kantor cabang & kantor kas
        ['NPL KC Sleman', '%', 'R-010', 5, 7, 1, [4.1, 4.2, 4.4, 4.6, 4.8, 5.0, 5.2, 5.5, 5.6, 5.8, 5.9, 6.1]],
        ['NPL KC Bantul', '%', 'R-052', 5, 7, 1, [3.2, 3.1, 3.3, 3.4, 3.3, 3.6, 3.9, 4.2, 4.6, 4.9, 5.1, 5.3]],
        ['NPL KC Kulon Progo', '%', 'R-045', 4, 6, 1, [0.0, 0.4, 0.9, 1.3, 1.8, 2.4, 3.1, 3.8, 4.6, 5.4, 6.0, 6.4]],
        ['Cash ratio KC Sleman', '%', 'R-051', 12, 10, 1, [14.8, 14.6, 14.1, 13.9, 13.5, 13.2, 12.9, 12.6, 12.4, 12.1, 11.8, 11.6]],
        ['Selisih kas kantor kas (kejadian per bulan)', 'kejadian', 'R-050', 1, 3, 0, [0, 1, 0, 2, 1, 0, 1, 0, 0, 1, 0, 0]],
        ['Rekening CDD belum lengkap KC Kulon Progo', 'rekening', 'R-048', 150, 300, 0, [0, 0, 0, 0, 0, 210, 640, 1180, 820, 540, 260, 180]],
    ],

    // [kode, tanggal, lokasi, risiko, judul, kronologi, penyebab, dampak, kerugian (juta), respons, tindakan korektif, status]
    'incidents' => [
        ['INC-2026-001', '2026-03-14', 'Kantor Cabang Bantul', 'R-016', 'Selisih kurang kas teller Rp18,5 juta', 'Saat tutup kas pukul 15.30 ditemukan selisih kurang pada kas teller 2. Pemeriksaan CCTV menunjukkan pengambilan uang di luar prosedur.', 'Teller memegang kunci khasanah sendiri saat rekan cuti.', 'Kerugian kas Rp18,5 juta; teller diberhentikan.', 18.5, 'Investigasi SKAI, pelaporan ke Direksi dan OJK.', 'Dual control khasanah dan rotasi teller diterapkan di semua kantor.', 'closed'],
        ['INC-2026-002', '2026-06-08', 'Kantor Pusat', 'R-013', 'Core banking tidak dapat diakses 4 jam 35 menit', 'Pukul 08.20 server database core banking hang. Layanan teller dan mobile banking terhenti hingga 12.55 setelah restore.', 'Kerusakan storage pada server yang telah berumur 7 tahun.', '1.150 transaksi tertunda; 26 pengaduan nasabah.', 12, 'Restore dari backup, layanan manual terbatas di cabang.', 'Percepatan penggantian server dan uji DRP.', 'closed'],
        ['INC-2026-003', '2026-08-19', 'Kantor Cabang Sleman', 'R-004', 'Indikasi kredit topengan 3 debitur', 'Verifikasi ulang SKAI menemukan 3 debitur meminjam nama untuk satu pihak yang sama dengan total plafon Rp240 juta.', 'AO mengejar target dan verifikasi lapangan tidak independen.', 'Kredit Rp240 juta berpotensi macet; AO dinonaktifkan.', 95, 'Penagihan kepada pihak penerima manfaat, proses hukum berjalan.', 'Verifikasi independen 10% debitur baru dan revisi KPI AO.', 'corrective'],
        ['INC-2026-004', '2026-09-02', 'Mobile banking', 'R-014', 'Pengambilalihan akun 4 nasabah melalui penipuan OTP', 'Empat nasabah menerima telepon dari pihak yang mengaku petugas bank dan memberikan OTP; dana dipindahkan ke rekening penampung.', 'Belum ada device binding dan edukasi nasabah terbatas.', 'Kerugian nasabah Rp62 juta; bank menanggung sebagian sebagai itikad baik.', 31, 'Pemblokiran rekening penampung, laporan ke kepolisian.', 'Device binding dan notifikasi transaksi real-time.', 'investigating'],
        ['INC-2026-005', '2026-05-28', 'Satuan Kerja Kepatuhan', 'R-027', 'Laporan bulanan BPR terlambat 2 hari', 'Staf pelaporan sakit dan tidak ada personel pengganti yang memahami aplikasi pelaporan.', 'Ketergantungan pada satu orang.', 'Denda administratif dari OJK.', 1.5, 'Laporan disampaikan dengan surat penjelasan.', 'Backup personel dan checklist pelaporan.', 'closed'],
        ['INC-2026-006', '2026-07-11', 'Kantor Kas Imogiri', 'R-021', 'Banjir merendam kantor kas setinggi 40 cm', 'Hujan deras sejak dini hari menyebabkan sungai meluap; air masuk kantor kas pukul 05.00.', 'Lokasi dataran rendah.', 'Layanan tutup 2 hari, perabot dan 2 PC rusak.', 22, 'Layanan dialihkan ke KC Bantul dan layanan kas keliling.', 'Pemindahan arsip ke lantai dua dan klaim asuransi.', 'closed'],
        ['INC-2026-007', '2026-10-06', 'Media sosial', 'R-039', 'Keluhan nasabah tentang biaya administrasi viral', 'Unggahan nasabah tentang potongan biaya administrasi tabungan dibagikan lebih dari 3.000 kali.', 'Biaya tidak dijelaskan saat pembukaan rekening.', 'Pemberitaan media lokal dan 40 pertanyaan nasabah.', 0, 'Klarifikasi resmi dan pengembalian biaya kepada nasabah terkait.', 'Pembaruan RIPLAY dan skrip pembukaan rekening.', 'corrective'],
        ['INC-2026-008', '2026-10-22', 'Satuan Kerja Kepatuhan', 'R-028', 'Transaksi tunai berulang di bawah ambang tidak terdeteksi', 'Pemeriksaan SKAI menemukan pola setoran tunai Rp95–99 juta berulang oleh satu nasabah selama 3 minggu.', 'Parameter red flag structuring belum ada.', 'Keterlambatan laporan TKM ke PPATK.', 0, 'Laporan TKM disampaikan, EDD nasabah.', 'Penambahan skenario structuring di aplikasi APU-PPT.', 'investigating'],
        ['INC-2026-009', '2026-11-18', 'Kantor Pusat', 'R-034', 'Penarikan deposito Rp4,2 miliar oleh dua deposan inti', 'Dua deposan inti mencairkan deposito sebelum jatuh tempo untuk dipindahkan ke bank dengan bunga lebih tinggi.', 'Konsentrasi deposan dan selisih bunga pasar.', 'Cash ratio turun ke 9,8%; bank menarik penempatan antarbank.', 0, 'Penarikan dana penempatan dan aktivasi contingency funding plan.', 'Program diversifikasi pendanaan ritel.', 'reported'],
        ['INC-2026-010', '2026-04-03', 'Kantor Cabang Sleman', 'R-022', 'Transfer ke rekening yang salah Rp7,5 juta', 'Petugas salah mengetik satu digit nomor rekening tujuan.', 'Belum ada validasi nama rekening tujuan.', 'Dana berhasil ditarik kembali setelah 5 hari.', 0.5, 'Koordinasi dengan bank penerima.', 'Account inquiry wajib sebelum transfer.', 'closed'],
        // insiden kantor cabang & kantor kas
        ['INC-2026-011', '2026-09-23', 'Kantor Kas Pasar Godean', 'R-050', 'Setoran pedagang Rp6,2 juta belum dibukukan', 'Pedagang mengklaim setoran dua hari tidak tercatat di buku tabungan. Petugas kas keliling menyimpan setoran di tas hingga keesokan hari.', 'Setoran tunai di pasar tanpa bukti setor elektronik dan penyetoran ke kantor kas tertunda.', 'Klaim nasabah Rp6,2 juta diganti bank; petugas mendapat SP2.', 6.2, 'Penggantian dana nasabah dan pemeriksaan seluruh setoran keliling satu bulan terakhir.', 'Setoran keliling wajib dibukukan di hari yang sama; uji coba perangkat mobile collection.', 'closed'],
        ['INC-2026-012', '2026-10-14', 'Kantor Cabang Kulon Progo', 'R-048', 'Temuan SKAI: 214 rekening tanpa profil sumber dana', 'Audit intern cabang menemukan rekening yang dibuka saat promosi pembukaan cabang tanpa profil pekerjaan dan sumber dana.', 'Target pembukaan rekening promosi tinggi dan checklist CDD tidak diverifikasi supervisor.', 'Potensi sanksi administratif OJK; belum ada kerugian finansial.', 0, 'Pembekuan sementara transaksi di atas Rp10 juta untuk rekening terkait sampai CDD dilengkapi.', 'Verifikasi supervisor atas setiap pembukaan rekening dan pemutakhiran CDD massal.', 'corrective'],
        ['INC-2026-013', '2026-11-05', 'Kantor Kas Wates', 'R-049', 'Antrean 70 menit dan unggahan viral di media sosial', 'Pada hari pasar Kliwon antrean nasabah mencapai 70 menit karena satu teller sakit; video antrean diunggah dan dibagikan luas.', 'Tidak ada teller cadangan untuk kantor kas pada hari pasar.', 'Sentimen negatif di media sosial; 9 pengaduan tertulis.', 0, 'Klarifikasi di media sosial dan penambahan teller dari KC Kulon Progo.', 'Jadwal teller tambahan pada hari pasar dan antrean nomor via WhatsApp.', 'closed'],
        ['INC-2026-014', '2026-11-20', 'Kantor Cabang Sleman', 'R-051', 'Penarikan deposito institusi Rp4,5 miliar sebelum jatuh tempo', 'Satu deposan institusi menarik deposito sebelum jatuh tempo untuk kebutuhan proyek; cash ratio cabang turun ke 10,8% pada hari itu.', 'Konsentrasi DPK cabang pada tiga deposan besar.', 'Cabang memakai fasilitas dana Kantor Pusat Rp2 miliar selama 3 hari; biaya dana tambahan Rp1,1 juta.', 1.1, 'Penyediaan likuiditas dari Kantor Pusat sesuai Contingency Funding Plan.', 'Batas konsentrasi deposan cabang 25% dan pemberitahuan penarikan besar H-3.', 'investigating'],
    ],
    // [tahun, risiko, peristiwa, kerugian (juta), jenis risiko]
    'losses' => [
        [2023, 'Fraud kas teller', 'Penggelapan kas oleh teller', 42, 'OPR'], [2023, 'Kredit fiktif', 'Kredit pinjam nama 5 debitur', 180, 'KRD'], [2023, 'Banjir kantor kas', 'Kerusakan aset kantor kas', 15, 'OPR'],
        [2024, 'Gangguan core banking', 'Downtime 6 jam', 18, 'OPR'], [2024, 'Agunan tidak dapat dieksekusi', 'Lelang di bawah nilai', 130, 'KRD'], [2024, 'Denda OJK', 'Keterlambatan laporan', 5, 'KPT'],
        [2024, 'Penipuan nasabah', 'Pencairan deposito dengan dokumen palsu', 75, 'OPR'], [2025, 'Kredit macet debitur besar', 'Write-off debitur kontraktor', 320, 'KRD'], [2025, 'Kesalahan perhitungan bunga', 'Pengembalian bunga debitur', 12, 'OPR'],
        [2025, 'Denda OJK', 'Koreksi laporan SLIK', 3, 'KPT'], [2025, 'Biaya likuiditas', 'Pinjaman antarbank darurat', 28, 'LIK'],
    ],

    // [nama, tipe, referensi (R-/C-/INC-), versi, pemilik, tanggal, kedaluwarsa, status]
    'docs' => [
        ['Kebijakan Manajemen Risiko Bank 2026', 'policy', null, 'v3.0', 'SKMR', '2026-01-15', '2027-01-15', 'approved'],
        ['Pedoman Limit Risiko dan Pernyataan Selera Risiko', 'policy', null, 'v2.1', 'SKMR', '2026-01-15', '2027-01-15', 'approved'],
        ['SOP Perkreditan UMKM', 'sop', 'R-001', 'v4.2', 'Divisi Kredit', '2026-02-10', '2027-02-10', 'approved'],
        ['SOP Penilaian dan Pengikatan Agunan', 'sop', 'R-003', 'v2.0', 'Divisi Kredit', '2026-03-01', '2027-03-01', 'approved'],
        ['Pedoman Penerapan Program APU-PPT', 'policy', 'R-028', 'v3.1', 'Kepatuhan', '2026-01-28', '2026-12-31', 'approved'],
        ['Laporan Profil Risiko Semester I 2026', 'report', null, 'v1.0', 'SKMR', '2026-07-20', null, 'approved'],
        ['Notulen Rapat Komite Manajemen Risiko Oktober 2026', 'minutes', null, 'v1.0', 'SKMR', '2026-10-28', null, 'approved'],
        ['Laporan Hasil Audit SKAI atas Proses Kredit Cabang Sleman', 'audit', 'R-004', 'v1.0', 'SKAI', '2026-09-05', null, 'approved'],
        ['Kontrak Layanan Core Banking dan Addendum SLA', 'contract', 'R-020', 'v2.0', 'Divisi Operasional & TI', '2026-04-30', '2026-12-20', 'approved'],
        ['Hasil Uji Disaster Recovery Plan 2026', 'test', 'C-10', 'v1.0', 'Divisi Operasional & TI', '2026-06-22', null, 'review'],
        ['Rencana Kelangsungan Usaha (BCP)', 'policy', 'R-013', 'v1.3', 'Divisi Operasional & TI', '2026-02-20', '2027-02-20', 'approved'],
        ['Contingency Funding Plan', 'policy', 'R-034', 'v2.0', 'Divisi Keuangan', '2026-07-15', '2027-07-15', 'approved'],
        ['Hasil Stress Test Likuiditas Triwulan III', 'report', 'R-035', 'v1.0', 'SKMR', '2026-10-12', null, 'approved'],
        ['Sertifikat Manajemen Risiko Pejabat Eksekutif', 'certificate', 'R-019', 'v1.0', 'Divisi SDM', '2026-08-14', '2029-08-14', 'approved'],
        ['Kajian Risiko Tabungan Digital', 'report', 'R-014', 'v1.1', 'SKMR', '2026-03-30', null, 'approved'],
        ['Berita Acara Investigasi Selisih Kas KC Bantul', 'minutes', 'INC-2026-001', 'v1.0', 'SKAI', '2026-03-20', null, 'approved'],
        ['Polis Asuransi Kas dan Aset Kantor', 'contract', 'R-021', 'v1.0', 'Divisi SDM & Umum', '2026-01-02', '2026-12-31', 'approved'],
        ['Draf Kebijakan Pengaduan Nasabah', 'policy', 'R-039', 'v0.9', 'Divisi Dana & Layanan', '2026-11-15', null, 'draft'],
        ['Bukti Pelaksanaan Rekonsiliasi Kas Harian', 'evidence', 'C-07', 'v1.0', 'KC Bantul', '2026-11-12', null, 'approved'],
    ],

    // [risiko, skor sebelumnya, skor kini, catatan]
    'reviews' => [
        ['R-001', 12, 16, 'NPL sektor perdagangan naik tiga bulan berturut-turut; restrukturisasi belum menahan tunggakan baru.'],
        ['R-002', 12, 12, 'Porsi sektor perdagangan turun ke 40,3%, masih di atas limit internal.'],
        ['R-007', 9, 12, 'Re-default kredit restrukturisasi meningkat; kriteria kelayakan baru mulai diterapkan.'],
        ['R-010', 12, 12, 'Termin proyek debitur besar masih tertunda; cessie tagihan telah ditandatangani.'],
        ['R-013', 16, 12, 'Jalur jaringan cadangan aktif; downtime turun setelah insiden Juni.'],
        ['R-014', 9, 12, 'Kasus penipuan OTP September; device binding dalam pengujian.'],
        ['R-015', 12, 12, 'DLP dalam pengadaan; belum ada insiden kebocoran.'],
        ['R-018', 6, 9, 'Turnover AO naik menjadi 17%; skema insentif baru diajukan ke Direksi.'],
        ['R-028', 9, 12, 'Temuan structuring Oktober; skenario red flag sedang ditambah.'],
        ['R-034', 9, 12, 'Penarikan deposito Rp4,2 miliar November; konsentrasi deposan 31,4%.'],
        ['R-035', 8, 8, 'Cash ratio 9,8% menyentuh batas waspada; penempatan antarbank ditarik.'],
        ['R-037', 6, 9, 'LDR 93,1% di atas limit 92%; ekspansi kredit cabang Sleman ditahan sementara.'],
        ['R-039', 6, 9, 'Keluhan biaya administrasi viral; kanal pengaduan resmi telah berjalan.'],
        ['R-042', 6, 9, 'Realisasi kredit 88,6% dari target RBB; program klaster belum optimal.'],
        ['R-016', 9, 6, 'Dual control dan rotasi teller efektif; tidak ada selisih kas sejak Agustus.'],
        ['R-027', 8, 8, 'Tidak ada keterlambatan laporan sejak Juni.'],
    ],

    // [sumber, referensi, judul, unit, jatuh tempo, status]
    'improvements' => [
        ['incident', 'INC-2026-003', 'Verifikasi independen debitur baru oleh petugas di luar AO', 'Divisi Kredit', '2026-12-31', 'in_progress'],
        ['audit', 'Audit SKAI 2026-09', 'Pemisahan fungsi pemrakarsa dan verifikator kredit di cabang', 'Kantor Cabang Sleman', '2027-01-31', 'open'],
        ['kri_breach', 'KRI NPL gross', 'Rencana aksi penurunan NPL di bawah 5% per cabang', 'Divisi Kredit', '2027-03-31', 'in_progress'],
        ['kri_breach', 'KRI Cash ratio', 'Penyesuaian komposisi aset likuid minimum', 'Divisi Keuangan & Akuntansi', '2026-12-31', 'in_progress'],
        ['control_failure', 'C-10', 'Uji DRP penuh dengan skenario switch-over ke DRC', 'Divisi Operasional & Teknologi Informasi', '2027-02-28', 'open'],
        ['lesson', 'INC-2026-001', 'Rotasi dan cuti wajib frontliner di seluruh kantor', 'Divisi SDM & Umum', '2026-09-30', 'done'],
        ['review', 'Review Q3 2026', 'Penyesuaian limit konsentrasi sektor perdagangan', 'Satuan Kerja Manajemen Risiko', '2026-12-15', 'in_progress'],
        ['audit', 'Pemeriksaan OJK 2026', 'Pemutakhiran data nasabah berisiko tinggi (EDD)', 'Satuan Kerja Kepatuhan & APU-PPT', '2027-01-31', 'in_progress'],
    ],
    'lessons' => [
        'Kunci khasanah tidak boleh dipegang satu orang meski dalam kondisi kekurangan personel.',
        'Verifikasi lapangan oleh petugas yang sama dengan pemrakarsa kredit membuka celah kredit topengan.',
        'Edukasi anti-penipuan harus disertai kontrol teknis (device binding); edukasi saja tidak cukup.',
        'Pemantauan konsentrasi deposan mingguan memberi waktu lebih untuk menyiapkan likuiditas.',
    ],

    // kajian Produk dan Aktivitas Baru: kunci => [nama, jenis, perkiraan nilai (juta), unit pengusul, organ, tanggal, periode, latar belakang, asumsi, dampak, kesimpulan]
    'pab' => [
        'tabungan_digital' => ['Tabungan digital melalui mobile banking (pembukaan rekening daring)', 'digital', 25000, 'Divisi Dana & Layanan Nasabah', 'direksi', '2026-04-08', 'Triwulan II 2026',
            'Menghimpun dana murah dari nasabah muda dan pelaku UMKM; target 15.000 rekening dan DPK Rp25 miliar pada akhir 2026. Produk tercantum dalam RBB 2026.',
            'Verifikasi identitas melalui e-KYC Dukcapil dan video call; SOP dan sistem diuji pada lingkungan uji; petugas layanan digital 4 orang.',
            "Operasional: risiko penipuan akun dan gangguan sistem meningkat. Kepatuhan: CDD jarak jauh wajib sesuai APU-PPT. Likuiditas: menurunkan konsentrasi deposan inti. Reputasi: keluhan layanan digital.",
            'Layak diluncurkan dengan syarat device binding, notifikasi transaksi real-time, limit transaksi harian Rp10 juta untuk rekening baru, dan pelaporan produk baru kepada OJK sesuai ketentuan.'],
        'channeling' => ['Kerja sama channeling kredit dengan platform fintech lending', 'partnership', 10000, 'Divisi Kredit', null, null, 'Triwulan I 2027',
            'Menyalurkan kredit produktif kepada UMKM melalui platform fintech berizin OJK untuk mengejar target kredit RBB.',
            'Mitra menyediakan cash collateral 10%; data end-user dikirim melalui API; bank tetap melakukan analisis atas portofolio.',
            "Kredit: ketergantungan pada analisis mitra dan potensi gagal bayar end-user. Operasional: integrasi API. Reputasi: praktik penagihan mitra. Kepatuhan: perlindungan konsumen dan kerahasiaan data.",
            null],
        'klaster_tani' => ['Kredit klaster pertanian dengan asuransi usaha tani', 'lending', 8000, 'Kantor Cabang Bantul', 'direksi', '2026-02-25', 'Triwulan I 2026',
            'Diversifikasi portofolio dari sektor perdagangan ke pertanian padi dan hortikultura di Bantul melalui kelompok tani.',
            'Plafon Rp10–50 juta per petani dengan tanggung renteng kelompok; asuransi usaha tani wajib; pendampingan penyuluh dinas pertanian.',
            'Kredit: risiko gagal panen dan konsentrasi wilayah. Operasional: penagihan musiman. Strategik: mendukung target diversifikasi sektor RBB.',
            'Layak dengan limit total Rp8 miliar, asuransi usaha tani wajib, dan pemantauan musim tanam bulanan.'],
    ],
    // [konteks, faktor, kondisi, sifat]
    'factors' => [
        ['internal', 'Permodalan', 'KPMM 20,6% jauh di atas ketentuan minimum; ruang ekspansi memadai.', 'strength'],
        ['internal', 'Jaringan & kedekatan nasabah', 'Dua kantor cabang dan dua kantor kas di pasar tradisional; hubungan baik dengan komunitas UMKM.', 'strength'],
        ['internal', 'Kualitas kredit', 'NPL gross 5,3% di atas selera risiko, terkonsentrasi di sektor perdagangan.', 'weakness'],
        ['internal', 'Teknologi informasi', 'Server core banking berumur 7 tahun; DRC belum diuji penuh.', 'weakness'],
        ['internal', 'SDM', 'Turnover AO 17% dan sebagian pejabat belum bersertifikat manajemen risiko.', 'weakness'],
        ['external', 'Ekonomi daerah', 'Pertumbuhan pariwisata dan UMKM kuliner DIY membuka peluang kredit produktif.', 'opportunity'],
        ['external', 'Digitalisasi', 'Adopsi mobile banking dan QRIS di kalangan pedagang pasar meningkat.', 'opportunity'],
        ['external', 'Persaingan', 'KUR bank umum berbunga rendah dan fintech lending agresif di segmen mikro.', 'threat'],
        ['external', 'Regulasi', 'Ketentuan OJK tentang tata kelola, APU-PPT, dan pelindungan data pribadi makin ketat.', 'threat'],
        ['external', 'Kejahatan siber', 'Modus penipuan OTP dan social engineering terhadap nasabah BPR meningkat.', 'threat'],
    ],
    // [judul, tanggal, peserta, keputusan, status]
    'consultations' => [
        ['Rapat Direksi Penetapan Selera Risiko dan Limit 2026', '2026-01-14', 'Direksi, SKMR, Kepatuhan', 'Pernyataan selera risiko dan limit per jenis risiko ditetapkan.', 'done'],
        ['Workshop Identifikasi Risiko Seluruh Unit dan Cabang', '2026-01-28', 'Kepala divisi, pemimpin cabang, risk officer, SKMR', '44 risiko teridentifikasi; 14 risiko prioritas.', 'done'],
        ['Rapat Komite Manajemen Risiko Triwulan II', '2026-07-16', 'Direksi, SKMR, Kepatuhan, Kepala Divisi Kredit', 'Profil risiko Semester I disetujui; peringkat komposit 3 (Moderate).', 'done'],
        ['Rapat Komite Pemantau Risiko', '2026-07-24', 'Dewan Komisaris, Komite Pemantau Risiko, SKMR', 'Dewan Komisaris meminta rencana aksi penurunan NPL.', 'done'],
        ['Rapat Komite Manajemen Risiko Oktober', '2026-10-28', 'Direksi, SKMR, Kepatuhan, Divisi Keuangan', 'LDR dan konsentrasi deposan dipantau mingguan; ekspansi kredit Sleman ditahan.', 'done'],
        ['Penyusunan Profil Risiko Semester II 2026', '2026-12-18', 'SKMR, seluruh pemilik risiko', null, 'planned'],
    ],

    // profil risiko: [tahun, semester, status, komposit ditetapkan, alasan, kesimpulan, item[jenis => [inheren, KPMR, analisis inheren, analisis KPMR]]]
    'profiles' => [
        [2025, 1, 'final', null, null, 'Profil risiko Low to Moderate; fokus pada pengendalian kualitas kredit dan kesiapan TI.', [
            'credit' => [2, 2, 'NPL gross 3,6%; konsentrasi sektor perdagangan 44%.', 'Kebijakan kredit memadai; pemantauan tunggakan harian berjalan.'],
            'operational' => [3, 2, 'Satu kejadian fraud kas; core banking stabil.', 'Dual control belum konsisten di kantor kas.'],
            'compliance' => [2, 2, 'Satu keterlambatan laporan.', 'Kalender pelaporan tersedia.'],
            'liquidity' => [2, 2, 'Cash ratio 14,5%; LDR 85%.', 'Proyeksi arus kas bulanan.'],
            'reputation' => [2, 2, 'Pengaduan rendah.', 'Penanganan pengaduan sesuai SLA.'],
            'strategic' => [2, 2, 'Realisasi RBB 102%.', 'Pemantauan RBB bulanan.']]],
        [2025, 2, 'final', null, null, 'Profil risiko tetap Low to Moderate; risiko kredit meningkat akibat write-off debitur kontraktor.', [
            'credit' => [3, 2, 'NPL gross 3,9% setelah write-off debitur besar Rp320 juta.', 'Komite kredit berjenjang efektif; penilaian agunan perlu diperkuat.'],
            'operational' => [3, 2, 'Kesalahan perhitungan bunga; ancaman siber meningkat.', 'Pemisahan fungsi di core banking berjalan.'],
            'compliance' => [2, 2, 'Koreksi laporan SLIK.', 'Validasi data SLIK mulai diterapkan.'],
            'liquidity' => [2, 2, 'Cash ratio 14,2%.', 'Contingency funding plan tersedia.'],
            'reputation' => [2, 2, 'Pengaduan stabil.', 'Memadai.'],
            'strategic' => [2, 2, 'Realisasi RBB 99%.', 'Memadai.']]],
        [2026, 1, 'final', 3, 'Risiko kredit dan operasional signifikan bagi BPR; kenaikan NPL dan insiden core banking menjadi pertimbangan utama sehingga komposit ditetapkan Moderate.', 'Peringkat komposit naik menjadi Moderate. Rencana tindak: penurunan NPL per cabang, penggantian server core banking, dan penguatan APU-PPT.', [
            'credit' => [4, 3, "Komposisi portofolio: konsentrasi sektor perdagangan 41,8%.\nKualitas aset: NPL gross 4,3% dan naik; kredit restrukturisasi 6,8%.\nFaktor eksternal: daya beli pasar tradisional melemah.", "Pengawasan Direksi aktif melalui komite kredit.\nLimit konsentrasi baru ditetapkan Januari 2026.\nPemantauan tunggakan harian memadai; penilaian agunan independen belum konsisten."],
            'operational' => [3, 3, "Insiden core banking 4 jam 35 menit (Juni) dan selisih kas KC Bantul (Maret).\nTurnover AO meningkat.", "Dual control dan rotasi telah diterapkan.\nDRP belum diuji penuh; review hak akses belum tepat waktu."],
            'compliance' => [2, 2, 'Satu keterlambatan laporan (Mei); belum ada sanksi material.', 'Backup personel pelaporan dan register regulasi dibentuk.'],
            'liquidity' => [2, 2, 'Cash ratio 12,9%, LDR 89,4%, konsentrasi deposan inti 29,4%.', 'Proyeksi arus kas mingguan dan standby facility tersedia.'],
            'reputation' => [2, 2, 'Lonjakan pengaduan Juni terkait gangguan sistem.', 'Kanal pengaduan resmi dalam penyiapan.'],
            'strategic' => [2, 2, 'Realisasi kredit 94% dari target RBB.', 'Evaluasi RBB bulanan oleh Direksi.']]],
        [2026, 2, 'draft', null, null, null, [
            'credit' => [4, 3, "NPL gross 5,3% melampaui selera risiko 5%.\nKredit restrukturisasi 8,4% dengan re-default meningkat.", 'Program penyelamatan kredit berjalan; verifikasi independen debitur baru 70%.'],
            'operational' => [3, 3, 'Penipuan OTP 4 nasabah (September); indikasi kredit topengan (Agustus).', 'Device binding dan EDR dalam implementasi.'],
            'compliance' => [3, null, 'Temuan structuring APU-PPT (Oktober).', null],
            'liquidity' => [3, null, 'Cash ratio 9,8%, LDR 93,1%, konsentrasi deposan inti 31,4%.', null],
            'reputation' => [null, null, null, null],
            'strategic' => [null, null, null, null]]],
    ],

    // penilaian mandiri: klausul => [status, skor]
    'framework' => [
        'P1' => ['met', 85], 'P2' => ['partial', 72], 'P3' => ['partial', 68], 'P4' => ['partial', 70],
        '4.a' => ['met', 82], '4.b' => ['met', 85], '4.c' => ['met', 80], '4.d' => ['partial', 65], '4.e' => ['partial', 70], '4.f' => ['partial', 68], '4.g' => ['partial', 55], '4.h' => ['partial', 60],
        '5.2' => ['met', 86], '5.3' => ['partial', 70], '5.4' => ['met', 82], '5.5' => ['met', 78], '5.6' => ['partial', 65], '5.7' => ['partial', 60],
        '6.2' => ['met', 80], '6.3' => ['met', 85], '6.4.2' => ['met', 88], '6.4.3' => ['met', 84], '6.4.4' => ['met', 80], '6.5' => ['partial', 70], '6.6' => ['met', 78], '6.7' => ['met', 82],
    ],
    // dashboard AI tersimpan: [judul, permintaan, dibagikan]
    'dashboards' => [
        ['Pemantauan risiko kredit', 'jumlah risiko per jenis risiko dan level, 10 risiko dengan skor residual tertinggi, tren insiden per bulan 12 bulan terakhir', true],
        ['Progres mitigasi per unit', 'action plan terlambat per unit dan progres rata-rata action plan per unit', false],
    ],
    // jadwal laporan: [peran pemilik, jenis, format, frekuensi, hari, penerima]
    // [peran, jenis, format, frekuensi, hari, penerima, kantor (group = konsolidasi, hq = Kantor Pusat, atau nama Kantor Cabang)]
    'schedules' => [
        ['risk_manager', 'executive', 'pdf', 'monthly', 5, ['direksi@bpr-demo.id', 'komisaris@bpr-demo.id'], 'group'],
        ['risk_manager', 'kri', 'xlsx', 'weekly', 1, ['skmr@bpr-demo.id'], 'group'],
        ['risk_manager', 'quarterly', 'pdf', 'monthly', 10, ['komite.pemantau@bpr-demo.id'], 'group'],
        ['risk_manager', 'register', 'xlsx', 'monthly', 3, ['pinca.sleman@bpr-demo.id'], 'Kantor Cabang Sleman'],
        ['risk_manager', 'register', 'xlsx', 'monthly', 3, ['pinca.bantul@bpr-demo.id'], 'Kantor Cabang Bantul'],
        ['risk_manager', 'executive', 'pdf', 'monthly', 3, ['pinca.kulonprogo@bpr-demo.id'], 'Kantor Cabang Kulon Progo'],
        ['risk_manager', 'action_plans', 'xlsx', 'weekly', 5, ['kadiv@bpr-demo.id'], 'hq'],
    ],
];
