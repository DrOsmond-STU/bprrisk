<?php

namespace Tests\Feature;

use App\Models\ActionPlan;
use App\Models\Incident;
use App\Models\Kri;
use App\Models\OrgUnit;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Offices;
use Tests\TestCase;

/** Multi kantor: Kantor Pusat dan Kantor Cabang dalam satu grup, tampilan per kantor dan laporan konsolidasi. */
class MultiOfficeTest extends TestCase
{
    private OrgUnit $kcSatu;
    private OrgUnit $kasSatu;
    private OrgUnit $kcDua;
    private User $branchOfficer;

    protected function setUp(): void
    {
        parent::setUp();
        $mk = function (string $name, string $code, string $type, ?OrgUnit $parent = null) {
            $u = OrgUnit::withoutGlobalScopes()->create(['organization_id' => $this->org->id, 'name' => $name, 'code' => $code, 'type' => $type, 'parent_id' => $parent?->id]);
            $u->refreshPath();
            return $u->fresh();
        };
        $this->kcSatu = $mk('Kantor Cabang Satu', 'KC1', 'branch');
        $this->kasSatu = $mk('Kantor Kas Satu', 'KK1', 'cash_office', $this->kcSatu);
        $this->kcDua = $mk('Kantor Cabang Dua', 'KC2', 'branch');
        $this->branchOfficer = User::withoutGlobalScopes()->create(['organization_id' => $this->org->id, 'name' => 'RO Cabang Satu', 'email' => 'ro.kc1@uji.test', 'password' => 'Secret#Pass123',
            'role' => 'risk_officer', 'unit_id' => $this->kcSatu->id, 'active' => true, 'password_changed_at' => now()]);
    }

    private function seedRisks(): array
    {
        $hq = $this->makeRisk(['name' => 'Risiko kantor pusat', 'residual_l' => 5, 'residual_i' => 5, 'residual_exposure' => 600000000]);
        $kas = $this->makeRisk(['name' => 'Risiko kantor kas satu', 'residual_l' => 3, 'residual_i' => 3, 'residual_exposure' => 300000000], $this->kasSatu);
        $dua = $this->makeRisk(['name' => 'Risiko cabang dua', 'residual_l' => 2, 'residual_i' => 2, 'residual_exposure' => 100000000], $this->kcDua);
        $this->actingAs($this->users['super_admin']);
        foreach ([[$hq, $this->unitA], [$kas, $this->kasSatu], [$dua, $this->kcDua]] as $i => [$r, $u]) {
            Incident::create(['code' => "INC-{$i}", 'title' => "Insiden {$i}", 'occurred_at' => now()->subDays(3), 'unit_id' => $u->id, 'risk_id' => $r->id, 'status' => 'reported', 'loss_amount' => ($i + 1) * 1000000]);
            Kri::create(['code' => "KRI-{$i}", 'name' => "KRI {$i}", 'risk_id' => $r->id, 'source' => 'manual', 'frequency' => 'monthly', 'direction' => 'up_bad', 'threshold_warn' => 1, 'threshold_crit' => 2, 'last_value' => 3, 'status' => 'critical']);
            ActionPlan::create(['code' => "AP-{$i}", 'risk_id' => $r->id, 'title' => "Rencana {$i}", 'priority' => 'high', 'due_date' => now()->subDay(), 'progress' => 10, 'unit_id' => $u->id]);
        }
        return [$hq, $kas, $dua];
    }

    public function test_offices_are_derived_from_branch_units(): void
    {
        $this->actingAs($this->users['super_admin']);
        $map = Offices::map();
        $this->assertEqualsCanonicalizing([$this->unitA->id, $this->unitB->id], $map[Offices::HQ]);
        $this->assertEqualsCanonicalizing([$this->kcSatu->id, $this->kasSatu->id], $map[(string) $this->kcSatu->id]);
        $this->assertSame([$this->kcDua->id], $map[(string) $this->kcDua->id]);
        $this->assertSame((string) $this->kcSatu->id, Offices::officeOf($this->kasSatu->id)); // kantor kas ikut cabangnya
        $this->assertSame(['group', 'hq', (string) $this->kcSatu->id, (string) $this->kcDua->id], array_column(Offices::options($this->users['super_admin']), 'key'));
        // pengguna cabang hanya melihat kantornya, tanpa konsolidasi
        $this->assertSame([(string) $this->kcSatu->id], array_column(Offices::options($this->branchOfficer), 'key'));
    }

    public function test_office_switch_filters_operational_views(): void
    {
        [$hq, $kas, $dua] = $this->seedRisks();
        $admin = $this->users['super_admin'];
        $this->actingAs($admin)->get('/risks')->assertInertia(fn ($p) => $p->where('risks.total', 3)->where('office.current', 'group'));
        $this->actingAs($admin)->put('/office', ['office' => (string) $this->kcSatu->id])->assertSessionHas('success');
        $this->actingAs($admin)->get('/risks')->assertInertia(fn ($p) => $p->where('risks.total', 1)->where('risks.data.0.id', $kas->id)->where('office.label', 'Kantor Cabang Satu'));
        $this->actingAs($admin)->get('/dashboard')->assertInertia(fn ($p) => $p->where('kpi.total', 1)->where('kpi.incidents_open', 1)->where('kpi.kri_breach', 1));
        $this->actingAs($admin)->get('/risks/matrix')->assertOk();
        $this->actingAs($admin)->get('/incidents')->assertInertia(fn ($p) => $p->where('incidents.total', 1));
        $this->actingAs($admin)->get('/kris')->assertInertia(fn ($p) => $p->where('stats.total', 1));
        $this->actingAs($admin)->get('/action-plans')->assertInertia(fn ($p) => $p->where('plans.total', 1));
        // tautan langsung ?office=hq mengganti kantor aktif
        $this->actingAs($admin)->get('/risks?office=hq')->assertInertia(fn ($p) => $p->where('risks.total', 1)->where('risks.data.0.id', $hq->id)->where('office.current', 'hq'));
        // executive dashboard: perbandingan kantor hanya saat konsolidasi
        $this->actingAs($admin)->get('/dashboard/executive')->assertInertia(fn ($p) => $p->where('offices', null)->where('summary.total', 1));
        $this->actingAs($admin)->put('/office', ['office' => 'group']);
        $this->actingAs($admin)->get('/dashboard/executive')->assertInertia(fn ($p) => $p->where('summary.total', 3)->has('offices.rows', 3)->where('offices.total.risks', 3)
            ->where('offices.rows.0.name', 'Kantor Pusat')->where('offices.rows.1.risks', 1)->where('offices.rows.1.incidents', 1));
        $this->actingAs($admin)->put('/office', ['office' => 'tidak-ada'])->assertStatus(422);
    }

    public function test_branch_user_is_limited_to_own_office(): void
    {
        $this->seedRisks();
        $ro = $this->branchOfficer;
        $this->actingAs($ro)->get('/risks')->assertInertia(fn ($p) => $p->where('risks.total', 1)->where('office.current', (string) $this->kcSatu->id)->has('office.options', 1));
        $this->actingAs($ro)->put('/office', ['office' => (string) $this->kcDua->id])->assertStatus(422);
        $this->actingAs($ro)->put('/office', ['office' => 'group'])->assertStatus(422);
        $this->actingAs($ro)->postJson('/reports', ['type' => 'register', 'format' => 'pdf', 'office' => (string) $this->kcDua->id])->assertJsonValidationErrors('office');
    }

    public function test_reports_per_office_and_consolidated_with_office_recap(): void
    {
        [$hq, $kas, $dua] = $this->seedRisks();
        $admin = $this->users['super_admin'];
        $this->actingAs($admin);
        $svc = app(ReportService::class);
        $branch = $svc->data('register', $admin, ['office' => (string) $this->kcSatu->id]);
        $this->assertSame([$kas->id], $branch['risks']->pluck('id')->all());
        $this->assertSame('Kantor Cabang Satu', $branch['office_label']);
        $this->assertNull($branch['offices']); // laporan satu kantor tanpa rekap
        $group = $svc->data('quarterly', $admin, ['year' => now()->year, 'quarter' => now()->quarter]);
        $this->assertSame('Konsolidasi (seluruh kantor)', $group['office_label']);
        $this->assertSame(['Kantor Pusat', 'Kantor Cabang Satu', 'Kantor Cabang Dua'], array_column($group['offices']['rows'], 'name'));
        $this->assertSame([1, 1, 1], array_column($group['offices']['rows'], 'risks'));
        $this->assertEquals(1000000000, $group['offices']['total']['exposure']);
        $this->assertEquals(60.0, $group['offices']['rows'][0]['share']);
        // Excel konsolidasi: kolom Kantor dan lembar rekap per kantor
        $out = $svc->render('register', 'xlsx', $admin, ['office' => 'group']);
        $this->assertStringContainsString('konsolidasi', $out['file']);
        $path = tempnam(sys_get_temp_dir(), 'xl');
        file_put_contents($path, $out['content']);
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        unlink($path);
        $this->assertSame(['Risk Register', 'Rekap per kantor'], $book->getSheetNames());
        $this->assertSame('Kantor', $book->getSheet(0)->getCell('D1')->getValue());
        $this->assertSame('Konsolidasi', $book->getSheet(1)->getCell('A5')->getValue());
        foreach (['executive', 'quarterly'] as $type) {
            $pdf = $svc->render($type, 'pdf', $admin, ['office' => 'group', 'year' => now()->year, 'quarter' => now()->quarter]);
            $this->assertStringStartsWith('%PDF', $pdf['content']);
        }
        $this->assertStringContainsString('kantor-cabang-satu', $svc->render('register', 'pdf', $admin, ['office' => (string) $this->kcSatu->id])['file']);
        // laporan lewat HTTP: bawaan kantor aktif di header
        $this->actingAs($admin)->put('/office', ['office' => (string) $this->kcDua->id]);
        $this->actingAs($admin)->post('/reports', ['type' => 'register', 'format' => 'xlsx'])->assertOk();
        $this->assertSame((string) $this->kcDua->id, \App\Models\ReportJob::withoutGlobalScopes()->latest('id')->value('params')['office']);
        // jadwal laporan menyimpan kantor
        $this->actingAs($admin)->post('/reports/schedules', ['type' => 'register', 'format' => 'xlsx', 'frequency' => 'monthly', 'day' => 3, 'recipients' => ['pinca@uji.test'], 'office' => (string) $this->kcSatu->id])->assertSessionHas('success');
        $this->assertSame((string) $this->kcSatu->id, \App\Models\ReportSchedule::withoutGlobalScopes()->latest('id')->value('params')['office']);
    }

    public function test_risk_profile_stays_bank_wide_regardless_of_office(): void
    {
        $this->seedRisks();
        $admin = $this->users['super_admin'];
        $this->actingAs($admin)->put('/office', ['office' => (string) $this->kcDua->id]);
        $this->actingAs($admin)->post('/risk-profiles', ['year' => 2026, 'semester' => 2])->assertRedirect();
        $p = \App\Models\RiskProfile::withoutGlobalScopes()->latest('id')->first();
        $this->actingAs($admin)->get("/risk-profiles/{$p->id}")->assertInertia(fn ($x) => $x->where('live.credit.risks', 3)); // seluruh risiko bank, bukan hanya kantor aktif
    }
}
