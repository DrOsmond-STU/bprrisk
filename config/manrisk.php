<?php

/*
 * Konfigurasi aplikasi BPR RISK MANAJEMEN SISTEM. Nilai yang bersifat kebijakan dapat ditimpa lewat .env.
 */
return [
    'app_name' => 'BPR RISK MANAJEMEN SISTEM',

    // Keamanan sesi & kata sandi (spesifikasi §16.1)
    'password_min' => (int) env('MR_PASSWORD_MIN', 10),
    'password_history' => (int) env('MR_PASSWORD_HISTORY', 5),
    'login_max_attempts' => (int) env('MR_LOGIN_MAX_ATTEMPTS', 5),
    'login_lock_minutes' => (int) env('MR_LOGIN_LOCK_MINUTES', 15),
    'session_idle_minutes' => (int) env('MR_SESSION_IDLE_MINUTES', 30),
    'session_absolute_hours' => (int) env('MR_SESSION_ABSOLUTE_HOURS', 8),

    // MFA via email (OTP)
    'mfa' => [
        'code_ttl_minutes' => (int) env('MR_MFA_CODE_TTL', 10),
    ],

    // Penyelesaian action plan wajib bukti & verifikasi Risk Owner (F-TRT-07)
    'plan_completion_verification' => (bool) env('MR_PLAN_VERIFICATION', true),

    // Alur persetujuan
    'approval_sla_days' => (int) env('MR_APPROVAL_SLA_DAYS', 3),

    // Pengingat
    'action_reminder_days' => [7, 1],
    'action_escalation_days' => 14,
    'document_expiry_days' => [60, 30, 7],

    // Unggahan (spesifikasi §4.13, §16.3)
    'upload_max_kb' => (int) env('MR_UPLOAD_MAX_KB', 25600),
    'upload_mimes' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'image/jpeg', 'image/png'],
    'upload_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'],
    // Pemindaian antivirus opsional (spesifikasi F-DOC-05): path ke clamscan/clamdscan; kosong = nonaktif
    'clamav_path' => env('MR_CLAMAV_PATH'),

    // AI (spesifikasi §14)
    'ai' => [
        'enabled' => (bool) env('MR_AI_ENABLED', true),
        'provider' => env('MR_AI_PROVIDER', 'anthropic'),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('MR_AI_MODEL', 'claude-sonnet-5-5'),
        'daily_limit' => (int) env('MR_AI_DAILY_LIMIT', 50),
        'timeout' => 60,
    ],

    'document_types' => ['sop' => 'SOP', 'policy' => 'Kebijakan', 'minutes' => 'Berita Acara', 'photo' => 'Foto', 'report' => 'Laporan',
        'audit' => 'Hasil Audit', 'evidence' => 'Bukti Pelaksanaan', 'contract' => 'Kontrak', 'screenshot' => 'Screenshot', 'certificate' => 'Sertifikat', 'test' => 'Hasil Pengujian'],
    'source_kinds' => ['people' => 'People', 'process' => 'Process', 'technology' => 'Technology', 'infrastructure' => 'Infrastructure', 'regulation' => 'Regulation', 'financial' => 'Financial', 'third_party' => 'Third Party'],
    'treatments' => ['avoid' => 'Hindari', 'reduce' => 'Kurangi', 'share' => 'Bagikan', 'retain' => 'Terima'],
    'risk_statuses' => ['draft' => 'Draft', 'pending' => 'Menunggu Persetujuan', 'treating' => 'Dalam Penanganan', 'monitoring' => 'Dipantau', 'closed' => 'Ditutup'],
    'incident_statuses' => ['reported' => 'Dilaporkan', 'investigating' => 'Investigasi', 'corrective' => 'Tindakan Korektif', 'closed' => 'Ditutup'],
    'effectiveness' => [1 => 'Tidak Efektif', 2 => 'Sebagian Efektif', 3 => 'Efektif', 4 => 'Sangat Efektif'],
    'priorities' => ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'critical' => 'Kritis'],
    // Skema level kriteria untuk organisasi baru: ojk (5 peringkat profil risiko) atau standard (4 level)
    'default_scheme' => env('MR_DEFAULT_SCHEME', 'ojk'),

    // ---- Regulasi OJK untuk BPR / BPR Syariah ----
    // POJK 13/POJK.03/2015 (Penerapan Manajemen Risiko bagi BPR) dan POJK 23/POJK.03/2018 (Penerapan Manajemen
    // Risiko bagi BPRS) beserta SEOJK pelaksananya. Sejak UU 4/2023 (P2SK) BPR/BPRS disebut Bank Perekonomian Rakyat
    // (Syariah). Nilai di bawah adalah bawaan aplikasi; cocokkan dengan ketentuan yang berlaku sebelum pelaporan resmi.
    'ojk' => [
        'bank_types' => ['bpr' => 'BPR (Bank Perekonomian Rakyat)', 'bprs' => 'BPR Syariah (Bank Perekonomian Rakyat Syariah)'],
        'regulations' => [
            'bpr' => ['code' => 'POJK 13/POJK.03/2015', 'title' => 'Penerapan Manajemen Risiko bagi Bank Perkreditan Rakyat'],
            'bprs' => ['code' => 'POJK 23/POJK.03/2018', 'title' => 'Penerapan Manajemen Risiko bagi Bank Pembiayaan Rakyat Syariah'],
        ],
        // Ambang modal inti untuk kewajiban penerapan penuh (SKMR, Komite Manajemen Risiko, seluruh jenis risiko)
        'modal_inti_threshold' => (float) env('MR_OJK_MODAL_INTI_THRESHOLD', 50000000000),
        // Empat pilar penerapan manajemen risiko (POJK 13/POJK.03/2015 Pasal 2; POJK 23/POJK.03/2018)
        'pillars' => [
            'oversight' => 'Pengawasan aktif Direksi dan Dewan Komisaris',
            'policy' => 'Kecukupan kebijakan, prosedur, dan penetapan limit risiko',
            'process' => 'Kecukupan proses identifikasi, pengukuran, pemantauan, dan pengendalian risiko serta sistem informasi manajemen risiko',
            'control' => 'Sistem pengendalian intern yang menyeluruh',
        ],
        // Jenis risiko. applies: jenis bank yang wajib; phase: all = seluruh BPR/BPRS, large = modal inti >= ambang.
        'risk_types' => [
            'credit' => ['code' => 'KRD', 'label' => 'Risiko Kredit', 'en' => 'Credit Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'all', 'appetite' => 8, 'tolerance' => 12,
                'desc' => 'Risiko akibat kegagalan debitur/nasabah dan/atau pihak lain dalam memenuhi kewajiban kepada bank, termasuk risiko konsentrasi kredit/pembiayaan.',
                'inherent' => ['Komposisi portofolio aset dan tingkat konsentrasi kredit/pembiayaan', 'Kualitas aset (NPL/NPF) dan kecukupan pencadangan (PPAP)', 'Strategi penyaluran dana dan sumber timbulnya penyediaan dana', 'Faktor eksternal (kondisi ekonomi daerah, sektor usaha debitur)'],
                'sub' => ['Konsentrasi kredit/pembiayaan', 'Kualitas aset & kredit bermasalah', 'Agunan dan pengikatan', 'Pihak terkait & BMPK']],
            'operational' => ['code' => 'OPR', 'label' => 'Risiko Operasional', 'en' => 'Operational Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'all', 'appetite' => 6, 'tolerance' => 9,
                'desc' => 'Risiko akibat ketidakcukupan dan/atau tidak berfungsinya proses intern, kesalahan manusia, kegagalan sistem, dan/atau kejadian eksternal.',
                'inherent' => ['Karakteristik dan kompleksitas bisnis', 'Sumber daya manusia', 'Teknologi informasi dan infrastruktur pendukung', 'Penyimpangan (fraud) internal dan eksternal', 'Kejadian eksternal'],
                'sub' => ['Proses & prosedur', 'Sumber daya manusia', 'Teknologi informasi & keamanan siber', 'Fraud', 'Kejadian eksternal & alih daya']],
            'compliance' => ['code' => 'KPT', 'label' => 'Risiko Kepatuhan', 'en' => 'Compliance Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'all', 'appetite' => 4, 'tolerance' => 6,
                'desc' => 'Risiko akibat bank tidak mematuhi dan/atau tidak melaksanakan peraturan perundang-undangan dan ketentuan yang berlaku (termasuk prinsip syariah bagi BPRS).',
                'inherent' => ['Jenis dan signifikansi pelanggaran', 'Frekuensi pelanggaran atau rekam jejak kepatuhan', 'Pelanggaran ketentuan atas transaksi keuangan tertentu (APU-PPT, pelaporan)'],
                'sub' => ['Ketentuan prudensial OJK', 'APU-PPT', 'Pelaporan kepada OJK', 'Perlindungan konsumen']],
            'liquidity' => ['code' => 'LIK', 'label' => 'Risiko Likuiditas', 'en' => 'Liquidity Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'all', 'appetite' => 6, 'tolerance' => 9,
                'desc' => 'Risiko akibat ketidakmampuan bank memenuhi kewajiban yang jatuh tempo dari sumber pendanaan arus kas dan/atau aset likuid berkualitas tinggi tanpa mengganggu aktivitas dan kondisi keuangan.',
                'inherent' => ['Komposisi aset, kewajiban, dan transaksi rekening administratif', 'Konsentrasi aset dan kewajiban (deposan inti)', 'Kerentanan pada kebutuhan pendanaan', 'Akses pada sumber pendanaan'],
                'sub' => ['Konsentrasi deposan', 'Kecukupan aset likuid', 'Kesenjangan jatuh tempo']],
            'reputation' => ['code' => 'REP', 'label' => 'Risiko Reputasi', 'en' => 'Reputation Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'large', 'appetite' => 6, 'tolerance' => 9,
                'desc' => 'Risiko akibat menurunnya tingkat kepercayaan pemangku kepentingan yang bersumber dari persepsi negatif terhadap bank.',
                'inherent' => ['Pengaruh reputasi pemilik bank dan perusahaan terkait', 'Pelanggaran etika bisnis', 'Kompleksitas produk dan kerja sama bisnis', 'Frekuensi, materialitas, dan eksposur pemberitaan negatif', 'Frekuensi dan materialitas keluhan nasabah'],
                'sub' => ['Pengaduan nasabah', 'Pemberitaan negatif']],
            'strategic' => ['code' => 'STR', 'label' => 'Risiko Stratejik', 'en' => 'Strategic Risk', 'applies' => ['bpr', 'bprs'], 'phase' => 'large', 'appetite' => 8, 'tolerance' => 12,
                'desc' => 'Risiko akibat ketidaktepatan dalam pengambilan dan/atau pelaksanaan keputusan stratejik serta kegagalan mengantisipasi perubahan lingkungan bisnis.',
                'inherent' => ['Kesesuaian strategi dengan kondisi lingkungan bisnis', 'Strategi berisiko tinggi dan strategi berisiko rendah', 'Posisi bisnis bank', 'Pencapaian Rencana Bisnis Bank (RBB)'],
                'sub' => ['Pencapaian RBB', 'Persaingan & posisi bisnis']],
            'rate_of_return' => ['code' => 'IMB', 'label' => 'Risiko Imbal Hasil', 'en' => 'Rate of Return Risk', 'applies' => ['bprs'], 'phase' => 'large', 'appetite' => 6, 'tolerance' => 9,
                'desc' => 'Risiko akibat perubahan tingkat imbal hasil yang dibayarkan BPRS kepada nasabah karena perubahan imbal hasil yang diterima dari penyaluran dana, yang dapat memengaruhi perilaku nasabah dana pihak ketiga.',
                'inherent' => ['Komposisi aset dan kewajiban berbasis bagi hasil', 'Strategi bisnis dan penetapan nisbah', 'Perilaku nasabah (displaced commercial risk)', 'Faktor eksternal (imbal hasil pesaing)'],
                'sub' => ['Penetapan nisbah bagi hasil', 'Displaced commercial risk']],
            'equity_investment' => ['code' => 'INV', 'label' => 'Risiko Investasi', 'en' => 'Equity Investment Risk', 'applies' => ['bprs'], 'phase' => 'large', 'appetite' => 6, 'tolerance' => 9,
                'desc' => 'Risiko akibat BPRS ikut menanggung kerugian usaha nasabah yang dibiayai dalam pembiayaan berbasis bagi hasil (mudharabah dan musyarakah).',
                'inherent' => ['Porsi pembiayaan berbasis bagi hasil (mudharabah/musyarakah)', 'Kualitas pembiayaan bagi hasil', 'Strategi dan sektor usaha yang dibiayai', 'Faktor eksternal'],
                'sub' => ['Pembiayaan mudharabah', 'Pembiayaan musyarakah']],
        ],
        // Peringkat risiko inheren, kualitas penerapan manajemen risiko (KPMR), dan tingkat risiko (1 = terbaik)
        'inherent_ratings' => [1 => 'Low', 2 => 'Low to Moderate', 3 => 'Moderate', 4 => 'Moderate to High', 5 => 'High'],
        'kpmr_ratings' => [1 => 'Strong', 2 => 'Satisfactory', 3 => 'Fair', 4 => 'Marginal', 5 => 'Unsatisfactory'],
        'level_ratings' => [1 => 'Low', 2 => 'Low to Moderate', 3 => 'Moderate', 4 => 'Moderate to High', 5 => 'High'],
        // Matriks penetapan tingkat risiko: baris = peringkat inheren, kolom = peringkat KPMR
        'level_matrix' => [
            1 => [1 => 1, 2 => 1, 3 => 2, 4 => 3, 5 => 3],
            2 => [1 => 1, 2 => 2, 3 => 2, 4 => 3, 5 => 4],
            3 => [1 => 2, 2 => 2, 3 => 3, 4 => 4, 5 => 4],
            4 => [1 => 2, 2 => 3, 3 => 4, 4 => 4, 5 => 5],
            5 => [1 => 3, 2 => 3, 3 => 4, 4 => 5, 5 => 5],
        ],
        // Produk dan Aktivitas Baru: wajib dikaji risikonya sebelum diluncurkan dan dilaporkan kepada OJK
        'pab_types' => [
            'funding' => 'Produk penghimpunan dana (tabungan/deposito)',
            'lending' => 'Produk penyaluran kredit/pembiayaan',
            'service' => 'Produk jasa (transfer, pembayaran, dll.)',
            'digital' => 'Layanan perbankan elektronik / kanal digital',
            'partnership' => 'Kerja sama dengan pihak lain (channeling, agen, bancassurance)',
            'outsourcing' => 'Alih daya (outsourcing) pekerjaan',
            'network' => 'Pembukaan/perubahan jaringan kantor',
            'other' => 'Aktivitas baru lainnya',
        ],
        'pab_organs' => ['direksi' => 'Direksi', 'dekom' => 'Dewan Komisaris', 'dps' => 'Dewan Pengawas Syariah (opini syariah)'],
        'committees' => ['audit' => 'Komite Audit', 'risk_monitoring' => 'Komite Pemantau Risiko', 'risk_management' => 'Komite Manajemen Risiko'],
        // Pelaksana fungsi manajemen risiko: SKMR (wajib bagi modal inti >= ambang) atau Pejabat Eksekutif
        'risk_functions' => ['skmr' => 'Satuan Kerja Manajemen Risiko (SKMR)', 'pe' => 'Pejabat Eksekutif yang menangani fungsi manajemen risiko'],
    ],
    // Pemetaan risiko operasional mengikuti Katalog Risiko BPR/S (German Sparkassenstiftung – Perbarindo DPD Jawa Tengah)
    'risk_map' => [
        'areas' => [
            '01' => 'Front Liner', '02' => 'Penagihan & Penyelamatan Kredit', '03' => 'Admin Kredit', '04' => 'Marketing Kredit & Dana',
            '05' => 'Analis Kredit', '06' => 'Umum, IT & Keuangan', '07' => 'Sumber Daya Manusia', '08' => 'Kepatuhan & Audit',
            '09' => 'KPR Siap Huni', '10' => 'Kredit Kendaraan Bermotor', '11' => 'Simpanan Pelajar', '12' => 'Antar Bank Aktiva',
            '13' => 'Deposito', '14' => 'Kredit Karyawan', '15' => 'Tabungan Reguler', '16' => 'Simpanan Hari Raya',
        ],
        // tujuh kategori jenis kejadian risiko operasional (Basel / SEOJK)
        'event_types' => [
            'internal_fraud' => '1. Internal Fraud',
            'external_fraud' => '2. Eksternal Fraud',
            'employment' => '3. Praktek Kepegawaian & Keselamatan Kerja',
            'clients' => '4. Klien, Produk & Praktek Bisnis',
            'damage' => '5. Kerusakan Aset Fisik',
            'disruption' => '6. Terganggunya Bisnis & Kegagalan Sistem',
            'execution' => '7. Manajemen Proses, Pelaksanaan & Penyerahan Produk/Jasa',
        ],
        'source' => 'Katalog Risiko BPR/S — German Sparkassenstiftung & Perbarindo DPD Jawa Tengah',
        'source_url' => 'https://perbarindojtg.com/katalog-risiko/',
    ],
    'unit_types' => ['organization' => 'Kantor Pusat', 'directorate' => 'Direktorat', 'division' => 'Divisi / Bagian', 'function' => 'Satuan Kerja / Fungsi (SKMR, SKAI, Kepatuhan)', 'branch' => 'Kantor Cabang', 'cash_office' => 'Kantor Kas', 'unit' => 'Seksi / Unit'],
];
