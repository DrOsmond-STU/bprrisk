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
}
