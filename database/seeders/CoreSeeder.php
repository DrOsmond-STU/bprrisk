<?php

namespace Database\Seeders;

use App\Models\CriteriaVersion;
use App\Models\FrameworkItem;
use App\Models\Organization;
use App\Models\RiskCategory;
use App\Support\Ojk;
use App\Support\Scoring;
use Illuminate\Database\Seeder;

/**
 * Data dasar yang wajib ada untuk setiap organisasi: kriteria (skema peringkat OJK), taksonomi jenis risiko
 * BPR/BPRS sesuai POJK, butir pilar penerapan manajemen risiko POJK, dan butir kerangka ISO 31000.
 */
class CoreSeeder extends Seeder
{
    public static function seedOrganization(Organization $org): void
    {
        $json = json_decode(file_get_contents(__DIR__ . '/data/demo.json'), true);
        if (!CriteriaVersion::withoutGlobalScopes()->where('organization_id', $org->id)->exists()) {
            $scheme = config('manrisk.default_scheme', 'ojk');
            CriteriaVersion::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'version' => 1, 'effective_from' => now()->startOfYear(), 'scheme' => $scheme,
                'likelihood' => array_map(fn ($l) => ['v' => $l['v'], 'label' => $l['id'], 'en' => $l['n'], 'desc' => $l['d']], $json['LIKELIHOOD']),
                'impact' => array_map(fn ($i) => ['v' => $i['v'], 'label' => $i['id'], 'en' => $i['n'], 'dims' => ['fin' => $i['fin'], 'ops' => $i['ops'], 'rep' => $i['rep'], 'law' => $i['law']]], $json['IMPACT']),
                'dimensions' => [['key' => 'fin', 'label' => 'Finansial'], ['key' => 'ops', 'label' => 'Operasional'], ['key' => 'rep', 'label' => 'Reputasi'], ['key' => 'law', 'label' => 'Hukum/Kepatuhan']],
                'matrix' => Scoring::defaultMatrix($scheme), 'thresholds' => ['escalate' => 16, 'critical' => 20], 'active' => true,
            ]);
        }
        if (!RiskCategory::withoutGlobalScopes()->where('organization_id', $org->id)->exists()) {
            self::seedOjkTaxonomy($org);
        }
        self::ensurePojkPillars($org);
        if (!FrameworkItem::withoutGlobalScopes()->where('organization_id', $org->id)->where('group', '!=', 'pojk')->exists()) {
            $items = [
                ['4.a', 'principle', 'Terintegrasi', 'Semua modul'], ['4.b', 'principle', 'Terstruktur dan komprehensif', 'Risk Register, Kriteria'], ['4.c', 'principle', 'Disesuaikan (customized)', 'Kriteria, Taksonomi'],
                ['4.d', 'principle', 'Inklusif', 'Konsultasi, Multi-peran'], ['4.e', 'principle', 'Dinamis', 'KRI, Early Warning, Review'], ['4.f', 'principle', 'Informasi terbaik yang tersedia', 'Dokumen, Insiden, Loss DB'],
                ['4.g', 'principle', 'Faktor manusia dan budaya', 'Lesson Learned, Pelatihan'], ['4.h', 'principle', 'Perbaikan berkelanjutan', 'Continual Improvement'],
                ['5.2', 'framework', 'Kepemimpinan dan komitmen', 'Executive Dashboard, Approval'], ['5.3', 'framework', 'Integrasi', 'Objective Mapping'], ['5.4', 'framework', 'Desain', 'Konteks, Kriteria, Organisasi'],
                ['5.5', 'framework', 'Implementasi', 'Risk Register, Treatment'], ['5.6', 'framework', 'Evaluasi', 'Review, Audit Trail'], ['5.7', 'framework', 'Perbaikan', 'Continual Improvement'],
                ['6.2', 'process', 'Komunikasi dan konsultasi', 'Konsultasi, Notifikasi'], ['6.3', 'process', 'Ruang lingkup, konteks, kriteria', 'Konteks & Kriteria'], ['6.4.2', 'process', 'Identifikasi risiko', 'Identifikasi'],
                ['6.4.3', 'process', 'Analisis risiko', 'Analisis, Matriks'], ['6.4.4', 'process', 'Evaluasi risiko', 'Evaluasi'], ['6.5', 'process', 'Perlakuan risiko', 'Treatment, Action Plan'],
                ['6.6', 'process', 'Pemantauan dan tinjauan', 'Monitoring, KRI, Review'], ['6.7', 'process', 'Pencatatan dan pelaporan', 'Dokumen, Laporan, Audit Trail'],
            ];
            foreach ($items as [$clause, $group, $title, $module]) {
                FrameworkItem::withoutGlobalScopes()->create(['organization_id' => $org->id, 'clause' => $clause, 'group' => $group, 'title' => $title, 'module' => $module, 'status' => 'partial', 'score' => 60]);
            }
        }
    }

    /**
     * Taksonomi dua tingkat: T1 = jenis risiko menurut POJK (kode OJK), T2 = kelompok risiko umum BPR/BPRS.
     * Hanya jenis risiko yang belum ada (berdasarkan kode OJK) yang dibuat, sehingga aman dipanggil ulang,
     * misalnya saat jenis bank diubah dari BPR menjadi BPR Syariah.
     */
    public static function seedOjkTaxonomy(Organization $org): void
    {
        $existing = RiskCategory::withoutGlobalScopes()->where('organization_id', $org->id)->whereNotNull('ojk_code')->pluck('ojk_code')->all();
        $sort = (int) RiskCategory::withoutGlobalScopes()->where('organization_id', $org->id)->max('sort');
        foreach (Ojk::riskTypes($org) as $rt) {
            if (in_array($rt['code'], $existing, true)) {
                continue;
            }
            $root = RiskCategory::withoutGlobalScopes()->create(['organization_id' => $org->id, 'name' => $rt['label'], 'name_en' => $rt['en'], 'description' => $rt['desc'],
                'ojk_code' => $rt['code'], 'appetite' => $rt['appetite'], 'tolerance' => $rt['tolerance'], 'sort' => ++$sort]);
            foreach ($rt['sub'] as $i => $name) {
                RiskCategory::withoutGlobalScopes()->create(['organization_id' => $org->id, 'parent_id' => $root->id, 'name' => $name, 'ojk_code' => $rt['code'] . '.' . ($i + 1),
                    'appetite' => $rt['appetite'], 'tolerance' => $rt['tolerance'], 'sort' => ++$sort]);
            }
        }
    }

    /** Butir penilaian mandiri empat pilar penerapan manajemen risiko (POJK 13/POJK.03/2015; POJK 23/POJK.03/2018). */
    public static function ensurePojkPillars(Organization $org): void
    {
        if (FrameworkItem::withoutGlobalScopes()->where('organization_id', $org->id)->where('group', 'pojk')->exists()) {
            return;
        }
        $modules = ['oversight' => 'Executive Dashboard, Approval, Review', 'policy' => 'Kriteria, Taksonomi, Risk limit, Dokumen', 'process' => 'Risk Register, KRI, Monitoring, Laporan', 'control' => 'Kontrol, Audit Trail, Insiden'];
        $n = 0;
        foreach (config('manrisk.ojk.pillars') as $key => $title) {
            FrameworkItem::withoutGlobalScopes()->create(['organization_id' => $org->id, 'clause' => 'P' . (++$n), 'group' => 'pojk', 'title' => $title, 'module' => $modules[$key], 'status' => 'partial', 'score' => 50]);
        }
    }

    public function run(): void
    {
        $bankType = env('MR_BANK_TYPE', 'bpr') === 'bprs' ? 'bprs' : 'bpr';
        $org = Organization::firstOrCreate(['code' => env('MR_ORG_CODE', 'BPR')], ['name' => env('MR_ORG_NAME', 'Bank Perekonomian Rakyat'), 'settings' => ['review_cycle' => 'quarterly', 'fiscal_year_start' => 1, 'currency' => 'IDR', 'bank_type' => $bankType]]);
        self::seedOrganization($org);
    }
}
