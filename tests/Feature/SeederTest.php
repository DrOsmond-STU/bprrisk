<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/** Seeder lengkap (inti + akun + demo) harus berjalan tanpa galat dan mengisi semua modul. */
class SeederTest extends BaseTestCase
{
    use RefreshDatabase;

    public function test_full_seed_runs_and_populates_every_module(): void
    {
        $this->seed();
        foreach (['risks' => 44, 'controls' => 22, 'action_plans' => 60, 'kris' => 17, 'kri_values' => 200, 'incidents' => 10, 'loss_events' => 15, 'reviews' => 16, 'documents' => 19, 'improvements' => 8,
            'approvals' => 10, 'users' => 25, 'org_units' => 17, 'risk_snapshots' => 300, 'risk_quarter_targets' => 100, 'risk_profiles' => 4, 'risk_profile_items' => 24, 'ai_dashboards' => 1, 'report_schedules' => 3, 'alerts' => 5] as $t => $min) {
            $this->assertGreaterThanOrEqual($min, \DB::table($t)->count(), "tabel {$t}");
        }
        $this->assertSame(\DB::table('improvements')->count(), \DB::table('improvements')->distinct()->count('code'));
        // tema BPR: profil bank, kajian produk/aktivitas baru, profil risiko final, risiko per jenis risiko OJK
        $org = \App\Models\Organization::first();
        $this->assertSame('bpr', $org->settings['bank_type']);
        $this->assertTrue(\App\Support\Ojk::isLarge($org));
        $this->assertSame(3, \DB::table('scopes')->where('kind', 'pab')->count());
        $this->assertSame(3, \DB::table('risk_profiles')->where('status', 'final')->count());
        $this->assertSame(0, \DB::table('risks')->whereNull('residual_exposure')->count());
        $map = \App\Models\RiskCategory::ojkTypeMap(\App\Models\RiskCategory::withoutGlobalScopes()->get()->pipe(fn ($c) => \App\Models\RiskCategory::tree($c)));
        $types = \DB::table('risks')->pluck('category_id')->map(fn ($id) => $map[$id] ?? null)->unique()->filter()->sort()->values()->all();
        $this->assertSame(['compliance', 'credit', 'liquidity', 'operational', 'reputation', 'strategic'], $types);
    }

    public function test_demo_has_head_office_and_branches_with_data(): void
    {
        $this->seed();
        $this->actingAs(\App\Models\User::withoutGlobalScopes()->where('email', 'admin@manrisk.id')->first());
        $this->assertSame('organization', \DB::table('org_units')->where('name', 'Kantor Pusat')->value('type'));
        $branches = \App\Support\Offices::branches();
        $this->assertSame(['Kantor Cabang Sleman', 'Kantor Cabang Bantul', 'Kantor Cabang Kulon Progo'], $branches->pluck('name')->all());
        $recap = app(\App\Services\OfficeSummary::class)->rows();
        $this->assertCount(4, $recap['rows']); // Kantor Pusat + 3 cabang
        foreach ($recap['rows'] as $o) {
            $this->assertGreaterThan(0, $o['risks'], $o['name']);
            $this->assertGreaterThan(0, $o['incidents'], $o['name']);
            $this->assertGreaterThan(0, $o['kri_alert'] + \App\Models\Kri::query()->whereIn('risk_id', \App\Models\Risk::query()->select('id')->whereIn('unit_id', \App\Support\Offices::unitIds($o['key'])))->count(), $o['name']);
        }
        $this->assertSame($recap['total']['risks'], array_sum(array_column($recap['rows'], 'risks')));
        // setiap kantor kas berada di bawah kantor cabang, dan setiap cabang punya pengguna
        foreach ($branches as $b) {
            $ids = \App\Support\Offices::unitIds((string) $b->id);
            $this->assertTrue(\DB::table('org_units')->whereIn('id', $ids)->where('type', 'cash_office')->exists(), $b->name);
            $this->assertTrue(\DB::table('users')->whereIn('unit_id', $ids)->exists(), $b->name);
        }
        // laporan terjadwal & riwayat laporan per kantor dan konsolidasi
        $offices = \App\Models\ReportSchedule::withoutGlobalScopes()->get()->pluck('params.office')->unique();
        $this->assertTrue($offices->contains('group') && $offices->contains('hq') && $offices->intersect($branches->pluck('id')->map(fn ($id) => (string) $id))->count() === 3);
    }
}
