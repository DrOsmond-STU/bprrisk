<?php

namespace Database\Seeders;

use App\Models\ActionPlan;
use App\Models\ActionProgress;
use App\Models\AiDashboard;
use App\Models\Approval;
use App\Models\ApprovalStep;
use App\Models\Consultation;
use App\Models\ContextFactor;
use App\Models\Control;
use App\Models\ControlAssessment;
use App\Models\CriteriaVersion;
use App\Models\Document;
use App\Models\FrameworkItem;
use App\Models\Improvement;
use App\Models\Incident;
use App\Models\Kri;
use App\Models\KriValue;
use App\Models\Lesson;
use App\Models\LossEvent;
use App\Models\Objective;
use App\Models\Organization;
use App\Models\OrgUnit;
use App\Models\Process;
use App\Models\Program;
use App\Models\ReportSchedule;
use App\Models\Review;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskProfile;
use App\Models\RiskProfileItem;
use App\Models\RiskQuarterTarget;
use App\Models\RiskSnapshot;
use App\Models\RiskVersion;
use App\Models\Scope;
use App\Models\User;
use App\Support\Ojk;
use App\Support\Scoring;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo fiktif bertema BPR (database/seeders/data/bpr_demo.php) untuk seluruh menu: struktur kantor, pemilik risiko,
 * sasaran RBB, 44 risiko per jenis risiko POJK beserta eksposur, target triwulan, kontrol, action plan, KRI rasio BPR,
 * insiden & loss database, review, dokumen, perbaikan, persetujuan, kajian produk/aktivitas baru, profil risiko
 * semesteran, penilaian pilar POJK & ISO 31000, dashboard AI, dan jadwal laporan.
 * Hanya dijalankan bila organisasi belum memiliki risiko.
 */
class DemoSeeder extends Seeder
{
    private array $d;
    private Organization $org;
    private array $units = [];      // nama unit → id
    private array $people = [];     // kunci pemilik → User
    private array $objectives = []; // SS-1 → id
    private array $processes = [];  // nama proses → id
    private array $scopes = [];     // kunci PAB → id
    private array $risks = [];      // R-001 → Risk
    private array $controls = [];   // C-01 → Control
    private array $cats = [];       // nama kategori → RiskCategory
    private Scoring $scoring;
    private int $seed = 31000;
    private string $domain = 'bpr-demo.id';

    public function run(): void
    {
        $this->d = require __DIR__ . '/data/bpr_demo.php';
        // 160 risiko operasional dari Katalog Risiko BPR/S (Perbarindo DPD Jateng) beserta RTP-nya
        $this->d['risks'] = array_merge($this->d['risks'], require __DIR__ . '/data/katalog_risiko.php');
        $this->org = Organization::firstOrFail();
        if (Risk::withoutGlobalScopes()->where('organization_id', $this->org->id)->exists()) {
            $this->command?->warn('Data demo sudah ada, dilewati.');
            return;
        }
        $admin = User::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('role', 'super_admin')->first();
        auth()->login($admin); // agar organization_id & audit terisi otomatis

        $this->seedOrganization();
        $this->scoring = new Scoring(CriteriaVersion::current());
        $this->cats = RiskCategory::get()->keyBy('name')->all();
        $this->seedUnits();
        $this->seedPeople();
        $this->seedObjectives();
        $this->seedContext();
        $this->seedControls();
        $this->seedRisks();
        $this->seedActions();
        $this->seedKris();
        $this->seedIncidents();
        $this->seedReviews();
        $this->seedDocuments();
        $this->seedImprovements();
        $this->seedApprovals();
        $this->seedProfiles();
        $this->seedFramework();
        $this->seedExtras();
        $this->seedHistory();
        app(\App\Services\AlertService::class)->dailySweep($this->org->id);
        auth()->logout();
    }

    private function mk(string $class, array $attrs)
    {
        $created = $attrs['created_at'] ?? null;
        unset($attrs['created_at']);
        $m = $class::create($attrs);
        if ($created) {
            $m->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();
        }
        return $m;
    }

    private function rnd(): float
    {
        $this->seed = ($this->seed * 1103515245 + 12345) % 2147483648;
        return $this->seed / 2147483648;
    }

    private function between(int $a, int $b): int
    {
        return $a + (int) floor($this->rnd() * ($b - $a + 1));
    }

    private function user(string $role): ?User
    {
        return User::where('role', $role)->orderBy('id')->first();
    }

    /** Profil BPR, taksonomi OJK, limit risiko per jenis risiko, dan skema kriteria OJK. */
    private function seedOrganization(): void
    {
        $settings = array_merge($this->org->settings ?? [], $this->d['settings']);
        $this->org->forceFill(['settings' => $settings])->save();
        CoreSeeder::seedOjkTaxonomy($this->org->fresh());
        foreach ($this->d['limits'] as $code => $limit) {
            RiskCategory::where('ojk_code', $code)->update(['risk_limit' => $limit]);
        }
        $active = CriteriaVersion::current();
        if ($active && $active->scheme !== 'ojk') {
            $active->forceFill(['scheme' => 'ojk', 'matrix' => Scoring::defaultMatrix('ojk')])->save();
        }
        // Riwayat kriteria: versi 1 (awal tahun) diarsipkan, versi 2 (Juli, ambang eskalasi diturunkan ke 15) aktif
        if ($active && $active->version === 1) {
            $active->forceFill(['thresholds' => ['escalate' => 16, 'critical' => 20], 'effective_from' => now()->startOfYear(), 'active' => false])->save();
            $v2 = $active->replicate();
            $v2->forceFill(['version' => 2, 'effective_from' => now()->year . '-07-01', 'thresholds' => ['escalate' => 15, 'critical' => 20], 'active' => true,
                'created_by' => User::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('role', 'risk_manager')->value('id')])->save();
        }
    }

    private function seedUnits(): void
    {
        $walk = function (array $nodes, ?OrgUnit $parent) use (&$walk) {
            foreach ($nodes as $i => [$name, $code, $type, $children]) {
                $unit = OrgUnit::create(['parent_id' => $parent?->id, 'name' => $name, 'code' => $code, 'type' => $type, 'sort' => $i]);
                $unit->refreshPath();
                $this->units[$name] = $unit->id;
                $walk($children, $unit);
            }
        };
        $walk($this->d['units'], null);
    }

    private function seedPeople(): void
    {
        foreach ($this->d['people'] as $key => [$name, $position, $unit]) {
            $email = strtolower(str_replace(' ', '.', $name)) . '@' . $this->domain;
            $user = User::create(['name' => $name, 'email' => $email, 'password' => env('MR_SEED_PASSWORD', 'ManRisk#2026'), 'role' => 'risk_owner', 'position' => $position,
                'unit_id' => $this->units[$unit], 'active' => true, 'password_changed_at' => now()]);
            $this->people[$key] = $user;
            OrgUnit::where('id', $this->units[$unit])->update(['head_user_id' => $user->id]);
        }
        foreach ($this->d['users'] as [$name, $local, $role, $unit, $position]) {
            User::create(['name' => $name, 'email' => "{$local}@{$this->domain}", 'password' => env('MR_SEED_PASSWORD', 'ManRisk#2026'), 'role' => $role, 'position' => $position,
                'unit_id' => $unit ? $this->units[$unit] : null, 'active' => true, 'password_changed_at' => now()->subDays($this->between(1, 60))]);
        }
        // akun peran bawaan ditempatkan pada unit BPR
        foreach ($this->d['roles'] as $role => [$unit, $position]) {
            User::where('role', $role)->where('email', 'not like', '%@' . $this->domain)->update(['unit_id' => $unit ? $this->units[$unit] : null, 'position' => $position]);
        }
        foreach (['SKMR' => 'risk_manager', 'SKAI' => 'auditor'] as $code => $role) {
            OrgUnit::where('code', $code)->update(['head_user_id' => $this->user($role)?->id]);
        }
    }

    private function seedObjectives(): void
    {
        foreach ($this->d['objectives'] as $i => [$code, $name, $kpi]) {
            $this->objectives[$code] = Objective::create(['code' => $code, 'name' => $name, 'kpi' => $kpi, 'period' => '2026', 'sort' => $i + 1])->id;
        }
        $progs = [];
        foreach ($this->d['programs'] as [$name, $obj, $unit, $budget]) {
            $progs[$obj][] = Program::create(['name' => $name, 'objective_id' => $this->objectives[$obj], 'unit_id' => $this->units[$unit] ?? null, 'budget' => $budget * 1e6])->id;
        }
        foreach ($this->d['risks'] as $r) {
            $name = $r[5];
            if (!isset($this->processes[$name])) {
                $owner = $this->people[$r[2]];
                $unitId = isset($r[22]['unit']) ? ($this->units[$r[22]['unit']] ?? $owner->unit_id) : $owner->unit_id;
                $this->processes[$name] = Process::create(['name' => $name, 'unit_id' => $unitId, 'program_id' => $progs[$r[4]][0] ?? null])->id;
            }
        }
    }

    private function seedContext(): void
    {
        $scope = Scope::create(['name' => 'Penilaian Risiko Bank Tahun 2026', 'objective' => 'Memetakan dan mengelola risiko yang dapat menghambat pencapaian Rencana Bisnis Bank 2026 serta menjadi dasar profil risiko semesteran.',
            'boundaries' => 'Seluruh divisi kantor pusat, Kantor Cabang Sleman dan Bantul beserta kantor kas.', 'period' => 'Jan–Des 2026',
            'area' => 'Perkreditan UMKM, penghimpunan dana, likuiditas, operasional & TI, kepatuhan & APU-PPT, layanan nasabah.', 'created_by' => auth()->id()]);
        foreach ($this->d['factors'] as [$kind, $factor, $cond, $nature]) {
            ContextFactor::create(['scope_id' => $scope->id, 'kind' => $kind, 'factor' => $factor, 'condition' => $cond, 'nature' => $nature]);
        }
        foreach ($this->d['consultations'] as [$title, $date, $who, $decision, $status]) {
            Consultation::create(['scope_id' => $scope->id, 'title' => $title, 'held_on' => $date, 'participants' => $who, 'decisions' => $decision, 'status' => $status]);
        }
        foreach ($this->d['pab'] as $key => [$name, $type, $value, $unit, $organ, $date, $period, $bg, $assume, $impact, $conclusion]) {
            $this->scopes[$key] = Scope::create(['name' => $name, 'kind' => 'pab', 'pab_type' => $type, 'transaction_value' => $value * 1e6, 'unit_id' => $this->units[$unit], 'decision_organ' => $organ,
                'decision_date' => $date, 'period' => $period, 'objective' => $bg, 'boundaries' => $assume, 'area' => $impact, 'conclusion' => $conclusion, 'created_by' => $this->user('risk_manager')?->id,
                // produk yang sudah disetujui Direksi dilaporkan kepada OJK sebelum diluncurkan
                'ojk_reported_at' => $date ? Carbon::parse($date)->addDays(14)->toDateString() : null,
                'ojk_report_ref' => $date ? 'S-' . (40 + count($this->scopes)) . '/BPR-DIR/' . Carbon::parse($date)->addDays(14)->format('m/Y') : null])->id;
        }
        ContextFactor::create(['scope_id' => $this->scopes['tabungan_digital'], 'kind' => 'external', 'factor' => 'Perilaku nasabah', 'condition' => 'Nasabah muda terbiasa membuka rekening daring tanpa datang ke kantor.', 'nature' => 'opportunity']);
        Consultation::create(['scope_id' => $this->scopes['tabungan_digital'], 'title' => 'Rapat Direksi persetujuan tabungan digital', 'held_on' => '2026-04-08', 'participants' => 'Direksi, SKMR, Kepatuhan, Divisi Dana', 'decisions' => 'Disetujui dengan syarat device binding dan limit transaksi.', 'status' => 'done']);
    }

    private function seedControls(): void
    {
        $auditor = $this->user('auditor');
        $i = 0;
        foreach ($this->d['controls'] as $code => [$name, $objective, $ownerKey, $freq, $type, $mode, $des, $ope, $last]) {
            $owner = $this->people[$ownerKey];
            $next = Carbon::parse($last)->add(match ($freq) { 'daily' => '1 day', 'weekly' => '1 week', 'monthly' => '1 month', 'quarterly' => '3 months', 'semester' => '6 months', 'annual' => '1 year', default => '6 months' })->toDateString();
            $control = Control::create([
                'code' => 'C-2026-' . str_pad((string) ++$i, 3, '0', STR_PAD_LEFT), 'name' => $name, 'objective' => $objective, 'description' => "Pemilik kontrol: {$owner->position}.",
                'owner_id' => $owner->id, 'unit_id' => $owner->unit_id, 'frequency' => $freq, 'type' => $type, 'mode' => $mode,
                'design_eff' => $des, 'operating_eff' => $ope, 'last_tested_at' => $last, 'next_test_at' => $next, 'active' => true, 'created_by' => auth()->id(),
            ]);
            $this->controls[$code] = $control;
            ControlAssessment::create(['control_id' => $control->id, 'tested_at' => $last, 'tester_id' => $auditor?->id, 'design_eff' => $des, 'operating_eff' => $ope,
                'note' => $ope <= 2 ? 'Pelaksanaan belum konsisten di seluruh kantor; perlu penguatan.' : 'Kontrol berjalan sesuai desain berdasarkan sampel pengujian SKAI.']);
            ControlAssessment::create(['control_id' => $control->id, 'tested_at' => Carbon::parse($last)->subMonthsNoOverflow(6)->toDateString(), 'tester_id' => $auditor?->id,
                'design_eff' => max(1, $des - $this->between(0, 1)), 'operating_eff' => max(1, $ope - $this->between(0, 1)), 'note' => 'Pengujian semester sebelumnya.']);
        }
    }

    private function category(string $name): RiskCategory
    {
        return $this->cats[$name] ?? $this->cats['Risiko Operasional'] ?? reset($this->cats);
    }

    private function seedRisks(): void
    {
        $criteria = CriteriaVersion::current();
        $manager = $this->user('risk_manager');
        $periods = collect(range(11, 0))->map(fn ($i) => now()->subMonthsNoOverflow($i)->format('Y-m'));
        $year = (int) now()->year;
        foreach ($this->d['risks'] as $r) {
            [$code, $name, $ownerKey, $cat, $obj, $proc, $cause, $event, $impact, $src, $inh, $res, $tgt, $treat, $status, $trend, $due, $ctrls, $exp, $created] = $r;
            [$srcType, $srcKind] = explode(':', $src);
            $owner = $this->people[$ownerKey];
            $category = $this->category($cat);
            $meta = $r[22] ?? [];
            $risk = new Risk([
                'code' => str_replace('R-', "R-{$year}-", $code), 'name' => $name, 'unit_id' => isset($meta['unit']) ? $this->units[$meta['unit']] : $owner->unit_id, 'objective_id' => $this->objectives[$obj] ?? null, 'process_id' => $this->processes[$proc] ?? null,
                'scope_id' => isset($r[21]) ? $this->scopes[$r[21]] : null, 'category_id' => $category->id, 'owner_id' => $owner->id,
                'cause' => ucfirst($cause), 'event' => ucfirst($event), 'impact' => ucfirst($impact), 'source_type' => $srcType, 'source_kind' => $srcKind,
                'existing_controls' => $meta['controls_text'] ?? ($ctrls ? 'Kontrol yang ada: ' . implode('; ', array_map(fn ($c) => $this->d['controls'][$c][0], $ctrls)) . '.' : 'Belum ada kontrol formal.'),
                'map_area' => $meta['map_area'] ?? null, 'activity_group' => $meta['activity_group'] ?? null, 'activity' => $meta['activity'] ?? null,
                'event_type' => $meta['event_type'] ?? null, 'owner_position' => $meta['owner_position'] ?? null, 'catalog_ref' => $meta['catalog_ref'] ?? null,
                'treatment' => $treat, 'status' => $status, 'due_date' => $due, 'criteria_version_id' => $criteria?->id,
                'inherent_l' => $inh[0], 'inherent_i' => $inh[1], 'residual_l' => $res[0], 'residual_i' => $res[1], 'target_l' => $tgt[0], 'target_i' => $tgt[1],
                'inherent_exposure' => $exp[0] * 1e6, 'residual_exposure' => $exp[1] * 1e6, 'target_exposure' => $exp[2] * 1e6,
                'version' => 1, 'created_by' => $owner->id, 'updated_by' => $owner->id,
            ]);
            $resScore = $res[0] * $res[1];
            $risk->previous_score = $trend === 'up' ? max(1, $resScore - $this->between(2, 4)) : ($trend === 'down' ? min(25, $resScore + $this->between(2, 4)) : $resScore);
            $this->scoring->apply($risk, $category);
            $risk->organization_id = $this->org->id;
            $risk->created_at = "$created 09:00:00";
            $risk->submitted_at = $status !== 'draft' ? "$created 10:00:00" : null;
            $risk->approved_at = in_array($status, ['treating', 'monitoring', 'closed'], true) ? Carbon::parse($created)->addDays(4) : null;
            if ($status === 'closed') {
                $risk->closed_at = Carbon::parse($due)->subDays($this->between(5, 30));
                $risk->closed_reason = 'Kontrol telah efektif; skor residual berada dalam selera risiko selama dua periode review.';
            }
            $risk->saveQuietly();
            $this->risks[$code] = $risk;
            $risk->controls()->sync(array_map(fn ($c) => $this->controls[$c]->id, $ctrls));
            $reassessed = $trend !== 'flat' && in_array($status, ['treating', 'monitoring'], true);
            $first = $reassessed ? [$trend === 'up' ? max(1, $res[0] - 1) : min(5, $res[0] + 1), $res[1]] : $res;
            RiskVersion::create(['risk_id' => $risk->id, 'version' => 1, 'inherent_l' => $risk->inherent_l, 'inherent_i' => $risk->inherent_i, 'residual_l' => $first[0], 'residual_i' => $first[1], 'target_l' => $risk->target_l, 'target_i' => $risk->target_i,
                'snapshot' => $risk->only('name', 'cause', 'event', 'impact', 'treatment', 'inherent_score') + ['residual_score' => $first[0] * $first[1]], 'note' => 'Versi awal (identifikasi)', 'created_by' => $owner->id,
                'approved_at' => $risk->approved_at, 'approved_by' => $risk->approved_at ? $manager?->id : null]);
            if ($reassessed) {
                $at = now()->subDays($this->between(20, 60));
                $this->mk(RiskVersion::class, ['risk_id' => $risk->id, 'version' => 2, 'inherent_l' => $risk->inherent_l, 'inherent_i' => $risk->inherent_i, 'residual_l' => $risk->residual_l, 'residual_i' => $risk->residual_i, 'target_l' => $risk->target_l, 'target_i' => $risk->target_i,
                    'snapshot' => $risk->only('name', 'cause', 'event', 'impact', 'treatment', 'inherent_score', 'residual_score', 'residual_level', 'evaluation'),
                    'note' => $trend === 'up' ? 'Penilaian ulang: kemungkinan naik setelah review triwulan dan pergerakan KRI.' : 'Penilaian ulang: kontrol baru efektif, kemungkinan turun.',
                    'created_by' => $owner->id, 'approved_at' => $at, 'approved_by' => $manager?->id, 'created_at' => $at]);
                $risk->forceFill(['version' => 2])->saveQuietly();
            }
            // Snapshot bulanan sejak risiko diidentifikasi: bergerak dari skor sebelumnya menuju skor residual saat ini
            $start = $risk->previous_score;
            $startExp = $risk->residual_exposure * ($start / max(1, $risk->residual_score));
            foreach ($periods as $i => $p) {
                if ($p < substr($created, 0, 7)) {
                    continue;
                }
                $t = $i / 11;
                $score = max(1, min(25, (int) round($start + ($risk->residual_score - $start) * $t) + ($i < 11 ? $this->between(-1, 1) : 0)));
                RiskSnapshot::create(['risk_id' => $risk->id, 'period' => $p, 'inherent_score' => $risk->inherent_score, 'residual_score' => $score, 'residual_exposure' => round($startExp + ($risk->residual_exposure - $startExp) * $t, -5),
                    'level' => $this->scoring->levelForScore($score), 'status' => $risk->status, 'created_at' => "$p-28 23:30:00"]);
            }
            // Target residual per triwulan (RBB): bergerak dari residual awal tahun menuju target
            if (!in_array($status, ['draft', 'closed'], true)) {
                foreach ([1, 2, 3, 4] as $q) {
                    $l = max($tgt[0], $res[0] - intdiv($q, 3));
                    $im = max($tgt[1], $res[1] - intdiv($q + 1, 4));
                    RiskQuarterTarget::create(['risk_id' => $risk->id, 'year' => $year, 'quarter' => $q, 'target_l' => $l, 'target_i' => $im, 'target_score' => $l * $im,
                        'target_exposure' => round(($exp[1] - ($exp[1] - $exp[2]) * $q / 4) * 1e6, -5)]);
                }
            }
        }
    }

    private function seedActions(): void
    {
        $n = 0;
        $year = (int) now()->year;
        foreach ($this->d['risks'] as $r) {
            $risk = $this->risks[$r[0]];
            foreach ($r[20] ?? [] as [$title, $budget, $months, $prog, $prio]) {
                $n++;
                $due = now()->startOfMonth()->addMonths($months)->addDays($this->between(9, 26));
                $start = Carbon::parse($r[19])->addDays($this->between(5, 20));
                if ($start->gte($due)) {
                    $start = $due->copy()->subMonthsNoOverflow(2);
                }
                $plan = ActionPlan::create([
                    'code' => "AP-{$year}-" . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'risk_id' => $risk->id, 'title' => $title, 'description' => ($risk->catalog_ref ? 'Rencana tindak pengendalian (RTP) untuk risiko ' . $risk->code . ' — ' . $risk->catalog_ref . ', jabatan pemilik: ' . $risk->owner_position : 'Rencana perlakuan untuk risiko ' . $risk->code) . '.', 'pic_id' => $risk->owner_id, 'unit_id' => $risk->unit_id,
                    'budget' => $budget * 1e6, 'actual_cost' => round($budget * 1e6 * min(100, $prog) / 100 * (0.8 + $this->rnd() * 0.3), -4), 'priority' => $prio, 'start_date' => $start, 'due_date' => $due, 'progress' => $prog,
                    'expected_dl' => $prog < 100 && $risk->residual_l > $risk->target_l ? 1 : 0, 'expected_di' => $prog < 100 && $risk->residual_i > $risk->target_i && $this->rnd() > 0.5 ? 1 : 0,
                    'completed_at' => $prog >= 100 ? min($due->copy()->subDays($this->between(0, 15)), now()) : null,
                    'verified_at' => $prog >= 100 ? now()->subDays($this->between(1, 20)) : null, 'verified_by' => $prog >= 100 ? $risk->owner_id : null, 'created_by' => $risk->owner_id,
                ]);
                if ($prog >= 100) {
                    $this->evidence($plan, "Bukti penyelesaian {$plan->code}: {$title}");
                }
                $from = 0;
                foreach ($prog >= 100 ? [50, 100] : ($prog > 0 ? [$prog] : []) as $to) {
                    $this->mk(ActionProgress::class, ['action_plan_id' => $plan->id, 'user_id' => $risk->owner_id, 'from_pct' => $from, 'to_pct' => $to,
                        'note' => $to >= 100 ? 'Seluruh kegiatan selesai; bukti pelaksanaan diunggah.' : 'Progres sesuai rencana kerja.', 'created_at' => min($start->copy()->addDays($this->between(10, 45)), now())]);
                    $from = $to;
                }
            }
        }
    }

    private function seedKris(): void
    {
        $periods = collect(range(11, 0))->map(fn ($i) => now()->subMonthsNoOverflow($i)->format('Y-m-01'));
        $alerts = app(\App\Services\AlertService::class);
        foreach ($this->d['kris'] as $i => [$name, $unit, $riskCode, $warn, $crit, $dec, $values]) {
            $risk = $this->risks[$riskCode];
            $kri = Kri::create([
                'code' => 'KRI-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'name' => $name, 'unit' => $unit, 'risk_id' => $risk->id, 'owner_id' => $risk->owner_id, 'source' => 'manual', 'frequency' => 'monthly',
                'direction' => $warn <= $crit ? 'up_bad' : 'down_bad', 'threshold_warn' => $warn, 'threshold_crit' => $crit, 'decimals' => $dec, 'active' => true, 'status' => 'normal',
            ]);
            foreach ($values as $j => $v) {
                $this->mk(KriValue::class, ['kri_id' => $kri->id, 'period' => $periods[$j], 'value' => $v, 'entered_by' => $risk->owner_id, 'created_at' => $periods[$j]]);
            }
            $last = end($values);
            $kri->update(['last_value' => $last, 'status' => $kri->statusFor((float) $last)]);
            $alerts->checkKri($kri->fresh(), 'normal');
        }
    }

    private function seedIncidents(): void
    {
        foreach ($this->d['incidents'] as [$code, $date, $loc, $riskCode, $title, $chrono, $cause, $impact, $loss, $response, $corrective, $status]) {
            $risk = $this->risks[$riskCode];
            $incident = Incident::create([
                'code' => $code, 'occurred_at' => $date . ' ' . sprintf('%02d:%02d:00', $this->between(7, 16), $this->between(0, 59)), 'location' => $loc, 'risk_id' => $risk->id, 'unit_id' => $this->units[$loc] ?? $risk->unit_id, /* unit lokasi kejadian (kantor kas/cabang) bila ada */ 'title' => $title,
                'chronology' => $chrono, 'cause' => $cause, 'impact' => $impact, 'loss_amount' => $loss * 1e6, 'loss_type' => $loss > 0 ? 'financial' : 'operational',
                'response' => $response, 'corrective_action' => $corrective, 'status' => $status, 'reported_by' => $risk->owner_id, 'closed_at' => $status === 'closed' ? Carbon::parse($date)->addDays($this->between(5, 25)) : null,
            ]);
            if ($incident->loss_amount > 0) {
                LossEvent::create(['incident_id' => $incident->id, 'category_id' => $risk->category_id, 'year' => $incident->occurred_at->year, 'risk_name' => $risk->name, 'event' => $incident->title, 'amount' => $incident->loss_amount, 'description' => $incident->impact]);
            }
            if ($status === 'closed') {
                Lesson::create(['subject_type' => 'incident', 'subject_id' => $incident->id, 'text' => 'Pembelajaran: ' . $corrective, 'created_by' => $risk->owner_id]);
            }
        }
        $roots = RiskCategory::whereNull('parent_id')->pluck('id', 'ojk_code');
        foreach ($this->d['losses'] as [$year, $riskName, $event, $amount, $code]) {
            LossEvent::create(['category_id' => $roots[$code] ?? null, 'year' => $year, 'risk_name' => $riskName, 'event' => $event, 'amount' => $amount * 1e6, 'description' => 'Data historis kerugian.']);
        }
    }

    private function seedReviews(): void
    {
        $manager = $this->user('risk_manager');
        $quarter = 'Q' . now()->subMonthsNoOverflow(2)->quarter;
        foreach ($this->d['reviews'] as [$code, $prev, $cur, $note]) {
            $risk = $this->risks[$code];
            $at = now()->subDays($this->between(5, 40));
            $this->mk(Review::class, ['period_type' => 'quarterly', 'period' => now()->subMonthsNoOverflow(2)->year . "-{$quarter}", 'risk_id' => $risk->id, 'previous_score' => $prev, 'current_score' => $cur,
                'trend' => $cur > $prev ? 'up' : ($cur < $prev ? 'down' : 'flat'), 'note' => $note, 'decision' => $cur >= 15 ? 'escalate' : ($cur > $prev ? 'change_treatment' : 'continue'),
                'reviewer_id' => $manager?->id, 'signed_at' => $at, 'created_at' => $at]);
        }
    }

    private function seedDocuments(): void
    {
        $dir = 'documents/' . $this->org->id . '/demo';
        foreach ($this->d['docs'] as $i => [$title, $type, $ref, $version, $by, $date, $exp, $status]) {
            $subject = null;
            if ($ref && str_starts_with($ref, 'R-')) {
                $subject = $this->risks[$ref] ?? null;
            } elseif ($ref && str_starts_with($ref, 'C-')) {
                $subject = $this->controls[$ref] ?? null;
            } elseif ($ref && str_starts_with($ref, 'INC-')) {
                $subject = Incident::where('code', $ref)->first();
            }
            $name = 'demo-' . ($i + 1) . '.pdf';
            $pdf = $this->pdf($title, "Dokumen demo BPR RISK MANAJEMEN SISTEM - {$version} - {$by}");
            Storage::disk('local')->put("$dir/$name", $pdf);
            $this->mk(Document::class, ['subject_type' => $subject?->getMorphClass(), 'subject_id' => $subject?->getKey(), 'type' => $type, 'title' => $title, 'version' => (int) preg_replace('/\D/', '', explode('.', $version)[0]) ?: 1,
                'path' => "$dir/$name", 'original_name' => preg_replace('/[^\w .()\-]/u', '_', $title) . '.pdf', 'mime' => 'application/pdf', 'size' => strlen($pdf), 'hash' => hash('sha256', $pdf), 'uploaded_by' => auth()->id(),
                'expires_at' => $exp, 'status' => $status, 'created_at' => "$date 10:00:00"]);
        }
    }

    /** Dokumen bukti pelaksanaan (PDF kecil) yang dilekatkan ke objek. */
    private function evidence($subject, string $title, string $type = 'evidence'): void
    {
        $dir = 'documents/' . $this->org->id . '/demo';
        $name = 'evidence-' . $subject->getMorphClass() . '-' . $subject->getKey() . '-' . $this->between(100, 999) . '.pdf';
        $pdf = $this->pdf($title, 'Bukti demo BPR RISK MANAJEMEN SISTEM');
        Storage::disk('local')->put("$dir/$name", $pdf);
        $this->mk(Document::class, ['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'type' => $type, 'title' => $title, 'version' => 1, 'path' => "$dir/$name",
            'original_name' => preg_replace('/[^\w .()\-]/u', '_', mb_substr($title, 0, 80)) . '.pdf', 'mime' => 'application/pdf', 'size' => strlen($pdf), 'hash' => hash('sha256', $pdf),
            'uploaded_by' => auth()->id(), 'status' => 'approved', 'created_at' => now()->subDays($this->between(2, 40))]);
    }

    private function pdf(string $title, string $body): string
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], iconv('UTF-8', 'ASCII//TRANSLIT', $s) ?: $s);
        $stream = "BT /F1 16 Tf 50 780 Td ({$esc($title)}) Tj 0 -30 Td /F1 11 Tf ({$esc($body)}) Tj ET";
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n$stream\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }

    private function seedImprovements(): void
    {
        $manager = $this->user('risk_manager');
        foreach ($this->d['improvements'] as [$src, $ref, $title, $unit, $due, $status]) {
            Improvement::create(['code' => \App\Support\Numbering::next(Improvement::class, 'IMP', $this->org->id), 'source_type' => $src, 'source_ref' => $ref, 'title' => $title, 'description' => "Penanggung jawab: {$unit}.",
                'pic_id' => OrgUnit::where('name', $unit)->value('head_user_id') ?? $manager?->id, 'unit_id' => $this->units[$unit] ?? null, 'due_date' => $due, 'status' => $status]);
        }
        foreach ($this->d['lessons'] as $text) {
            Lesson::create(['text' => $text, 'created_by' => $manager?->id]);
        }
    }

    private function seedApprovals(): void
    {
        $svc = app(\App\Services\ApprovalService::class);
        $manager = $this->user('risk_manager');
        $management = $this->user('management');
        $year = (int) now()->year;
        $n = 0;
        foreach ($this->risks as $risk) {
            if ($risk->status !== 'pending') {
                continue;
            }
            $n++;
            $type = $n === 2 ? 'score_change' : 'new_risk';
            $approval = $this->mk(Approval::class, ['code' => "WF-{$year}-" . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'type' => $type, 'subject_type' => 'risk', 'subject_id' => $risk->id, 'requester_id' => $risk->owner_id,
                'current_step' => 1, 'total_steps' => 0, 'status' => 'pending', 'note' => $type === 'score_change' ? 'Skor residual diusulkan naik setelah evaluasi bunga deposito.' : 'Pengajuan risiko baru hasil identifikasi unit.',
                'created_at' => now()->subDays($this->between(1, 6))]);
            $chain = $svc->chainFor($risk, $type, $risk->owner);
            $approval->update(['total_steps' => count($chain)]);
            foreach ($chain as $i => $role) {
                ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => $i + 1, 'role' => $role, 'due_at' => $i === 0 ? $approval->created_at->copy()->addWeekdays(3) : null]);
            }
        }
        // riwayat persetujuan risiko yang sudah aktif
        foreach (array_slice(array_values(array_filter($this->risks, fn ($r) => $r->approved_at)), 0, 14) as $i => $risk) {
            $n++;
            $decided = $risk->approved_at->copy();
            $approval = $this->mk(Approval::class, ['code' => "WF-{$year}-" . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'type' => 'new_risk', 'subject_type' => 'risk', 'subject_id' => $risk->id, 'requester_id' => $risk->owner_id,
                'current_step' => 2, 'total_steps' => 2, 'status' => $i === 6 ? 'rejected' : 'approved', 'note' => 'Pengajuan risiko baru.', 'decided_at' => $decided, 'created_at' => $decided->copy()->subDays(3)]);
            ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => 1, 'role' => 'risk_manager', 'approver_id' => $manager?->id, 'action' => 'approve', 'note' => 'Sesuai kriteria dan selera risiko.', 'acted_at' => $decided->copy()->subDay()]);
            ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => 2, 'role' => 'management', 'approver_id' => $management?->id, 'action' => $i === 6 ? 'reject' : 'approve',
                'note' => $i === 6 ? 'Lengkapi data dukung eksposur, ajukan ulang.' : 'Disetujui Direksi.', 'acted_at' => $decided]);
        }
    }

    /** Profil risiko semesteran: tiga final dan satu draf berjalan. */
    private function seedProfiles(): void
    {
        $manager = $this->user('risk_manager');
        $types = Ojk::riskTypes($this->org->fresh());
        foreach ($this->d['profiles'] as [$year, $sem, $status, $compositeFinal, $reason, $conclusion, $items]) {
            $position = Carbon::create($year, $sem === 1 ? 6 : 12, 1)->endOfMonth();
            $p = new RiskProfile(['year' => $year, 'semester' => $sem, 'assessor' => 'SKMR — ' . ($manager?->name ?? 'Kepala SKMR'), 'assessed_at' => $status === 'final' ? $position->copy()->addDays(18) : now()->subDays(3),
                'conclusion' => $conclusion, 'composite_final' => $compositeFinal, 'composite_reason' => $reason]);
            $p->forceFill(['status' => 'draft', 'bank_type' => 'bpr', 'created_by' => $manager?->id])->save();
            $sort = 0;
            foreach ($types as $key => $rt) {
                [$inh, $kpmr, $inhNote, $kpmrNote] = $items[$key] ?? [null, null, null, null];
                RiskProfileItem::create(['risk_profile_id' => $p->id, 'risk_type' => $key, 'mandatory' => $rt['mandatory'], 'weight' => $key === 'credit' ? 2 : ($key === 'operational' ? 1.5 : 1), 'sort' => $sort++,
                    'inherent_rating' => $inh, 'kpmr_rating' => $kpmr, 'level' => Ojk::level($inh, $kpmr), 'inherent_analysis' => $inhNote, 'kpmr_analysis' => $kpmrNote]);
            }
            $p->load('items');
            $p->recompute();
            if ($status === 'final') {
                $p->forceFill(['status' => 'final', 'finalized_at' => $position->copy()->addDays(20), 'composite_final' => $compositeFinal ?: $p->composite_rating,
                    // dibahas Direksi & Dewan Komisaris (Komite Pemantau Risiko), lalu disampaikan kepada OJK
                    'board_reviewed_at' => $position->copy()->addDays(24), 'board_review_note' => 'Direksi dan Dewan Komisaris menyetujui profil risiko dan meminta rencana tindak atas jenis risiko dengan tingkat Moderate ke atas dipantau bulanan.',
                    'reported_at' => $position->copy()->addDays(28), 'report_ref' => 'S-' . (100 + $sort + $year % 100 * 2 + $sem) . '/BPR-SKMR/' . $position->copy()->addMonth()->format('m/Y')])->save();
            }
        }
    }

    private function seedFramework(): void
    {
        foreach ($this->d['framework'] as $clause => [$status, $score]) {
            FrameworkItem::where('clause', $clause)->update(['status' => $status, 'score' => $score,
                'note' => $status === 'partial' ? 'Perlu penguatan pada semester berikutnya; lihat rencana tindak profil risiko.' : 'Terpenuhi; dipantau melalui Komite Manajemen Risiko.']);
        }
    }

    /** Riwayat laporan, pemakaian AI, log autentikasi, dan persetujuan selain risiko baru. */
    /** Kunci kantor dari nama di data demo: group / hq / nama Kantor Cabang → id unit. */
    private function officeKey(string $office): string
    {
        return in_array($office, ['group', 'hq'], true) ? $office : (string) $this->units[$office];
    }

    private function seedHistory(): void
    {
        $by = fn ($role) => $this->user($role);
        // [jenis, format, peran, hari lalu, kantor]
        $jobs = [['executive', 'pdf', 'management', 3, 'group'], ['register', 'xlsx', 'risk_manager', 6, 'Kantor Cabang Sleman'], ['quarterly', 'pdf', 'risk_manager', 9, 'group'], ['kri', 'xlsx', 'risk_manager', 12, 'group'],
            ['profile', 'pdf', 'board', 15, 'group'], ['action_plans', 'xlsx', 'risk_officer', 18, 'hq'], ['incidents', 'pdf', 'auditor', 22, 'Kantor Cabang Bantul'], ['controls', 'pdf', 'auditor', 25, 'group'], ['top', 'pdf', 'management', 31, 'group'],
            ['register', 'pdf', 'risk_manager', 4, 'Kantor Cabang Kulon Progo'], ['executive', 'pdf', 'risk_manager', 8, 'Kantor Cabang Sleman']];
        foreach ($jobs as [$type, $format, $role, $days, $office]) {
            $at = now()->subDays($days)->setTime($this->between(8, 16), $this->between(0, 59));
            $params = ['office' => $this->officeKey($office)] + ($type === 'quarterly' ? ['year' => now()->year, 'quarter' => now()->subMonthsNoOverflow(2)->quarter] : []);
            $this->mk(\App\Models\ReportJob::class, ['user_id' => $by($role)?->id, 'type' => $type, 'format' => $format, 'params' => $params,
                'status' => 'done', 'finished_at' => $at->copy()->addSeconds(4), 'created_at' => $at]);
        }
        $features = ['assist:risk', 'assist:dashboard', 'assist:kris', 'assist:risk_profile', 'assist:action_plans', 'explain_score', 'treatment', 'analytics', 'summary', 'assist:context'];
        foreach (['risk_manager', 'risk_officer', 'risk_owner', 'management', 'board', 'risk_admin'] as $i => $role) {
            for ($n = 0; $n < 4; $n++) {
                \App\Models\AiInteraction::create(['organization_id' => $this->org->id, 'user_id' => $by($role)?->id, 'feature' => $features[($i + $n * 3) % count($features)], 'prompt_hash' => hash('sha256', "demo-$role-$n"),
                    'tokens_in' => $this->between(900, 3200), 'tokens_out' => $this->between(200, 900), 'model' => 'mode-lokal', 'ok' => true, 'created_at' => now()->subDays($this->between(0, 20))->setTime($this->between(8, 17), $this->between(0, 59))]);
            }
        }
        $agents = ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) Safari/605.1', 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0 Mobile'];
        foreach (User::all() as $u) {
            for ($d = $this->between(1, 3); $d > 0; $d--) {
                $at = now()->subDays($this->between(0, 14))->setTime($this->between(7, 9), $this->between(0, 59));
                \App\Models\AuthLog::create(['organization_id' => $this->org->id, 'user_id' => $u->id, 'email' => $u->email, 'event' => 'login_success', 'ip' => '10.20.' . $this->between(1, 4) . '.' . $this->between(10, 250), 'user_agent' => $agents[$u->id % 3], 'created_at' => $at]);
                \App\Models\AuthLog::create(['organization_id' => $this->org->id, 'user_id' => $u->id, 'email' => $u->email, 'event' => 'logout', 'ip' => '10.20.1.' . $this->between(10, 250), 'user_agent' => $agents[$u->id % 3], 'created_at' => $at->copy()->addHours($this->between(2, 8))]);
            }
            $u->forceFill(['last_login_at' => now()->subDays($this->between(0, 5)), 'last_login_ip' => '10.20.1.' . $this->between(10, 250)])->saveQuietly();
        }
        foreach ([['login_failed', 'fajar.ramadhan@bpr-demo.id', 'Sandi salah'], ['login_failed', 'tidak.dikenal@contoh.id', 'Akun tidak ditemukan'], ['password_changed', 'nita.kurniasih@bpr-demo.id', null], ['user_created', 'intan.permatasari@bpr-demo.id', 'by=admin@manrisk.id']] as [$event, $email, $detail]) {
            \App\Models\AuthLog::create(['organization_id' => $this->org->id, 'user_id' => User::where('email', $email)->value('id'), 'email' => $email, 'event' => $event, 'ip' => '10.20.2.' . $this->between(10, 250), 'user_agent' => $agents[0], 'detail' => $detail, 'created_at' => now()->subDays($this->between(1, 10))]);
        }
        // persetujuan penutupan & penerimaan risiko (risiko yang sudah ditutup) serta perubahan kriteria
        $year = (int) now()->year;
        $n = Approval::count();
        foreach ($this->risks as $risk) {
            if ($risk->status !== 'closed') {
                continue;
            }
            foreach (array_unique(['closure', $risk->treatment === 'retain' ? 'retain' : 'closure']) as $type) {
                $decided = $risk->closed_at->copy();
                $approval = $this->mk(Approval::class, ['code' => "WF-{$year}-" . str_pad((string) ++$n, 3, '0', STR_PAD_LEFT), 'type' => $type, 'subject_type' => 'risk', 'subject_id' => $risk->id, 'requester_id' => $risk->owner_id,
                    'current_step' => 2, 'total_steps' => 2, 'status' => 'approved', 'note' => $type === 'retain' ? 'Risiko residual dalam selera risiko; diusulkan diterima.' : $risk->closed_reason, 'decided_at' => $decided, 'created_at' => $decided->copy()->subDays(3)]);
                ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => 1, 'role' => 'risk_manager', 'approver_id' => $by('risk_manager')?->id, 'action' => 'approve', 'note' => 'Bukti kontrol efektif lengkap.', 'acted_at' => $decided->copy()->subDay()]);
                ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => 2, 'role' => 'management', 'approver_id' => $by('management')?->id, 'action' => 'approve', 'note' => 'Disetujui Direksi.', 'acted_at' => $decided]);
            }
        }
        $v2 = CriteriaVersion::where('version', 2)->first();
        if ($v2) {
            $decided = Carbon::parse($v2->effective_from)->subDays(3);
            $approval = $this->mk(Approval::class, ['code' => "WF-{$year}-" . str_pad((string) ++$n, 3, '0', STR_PAD_LEFT), 'type' => 'criteria', 'subject_type' => 'criteria_version', 'subject_id' => $v2->id, 'requester_id' => $by('risk_manager')?->id,
                'current_step' => 1, 'total_steps' => 1, 'status' => 'approved', 'note' => 'Ambang eskalasi diturunkan dari 16 ke 15 sesuai keputusan Komite Manajemen Risiko.', 'decided_at' => $decided, 'created_at' => $decided->copy()->subDays(2)]);
            ApprovalStep::create(['approval_id' => $approval->id, 'step_no' => 1, 'role' => 'management', 'approver_id' => $by('management')?->id, 'action' => 'approve', 'note' => 'Disetujui Direksi.', 'acted_at' => $decided]);
        }
    }

    /** Dashboard AI tersimpan dan jadwal laporan berkala. */
    private function seedExtras(): void
    {
        $manager = $this->user('risk_manager');
        $planner = app(\App\Services\Ai\AnalyticsPlanner::class);
        auth()->login($manager);
        foreach ($this->d['dashboards'] as [$title, $prompt, $shared]) {
            $spec = $planner->heuristic($prompt);
            if (!empty($spec['widgets'])) {
                AiDashboard::create(['user_id' => $manager->id, 'title' => $title, 'prompt' => $prompt, 'widgets' => $spec['widgets'], 'shared' => $shared]);
            }
        }
        foreach ($this->d['schedules'] as [$role, $type, $format, $freq, $day, $to, $office]) {
            ReportSchedule::create(['user_id' => $this->user($role)->id, 'type' => $type, 'format' => $format, 'frequency' => $freq, 'day' => $day, 'recipients' => $to, 'active' => true,
                'params' => ['office' => $this->officeKey($office)]]);
        }
    }
}
