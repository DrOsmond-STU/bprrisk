<?php

namespace Tests\Feature;

use App\Models\CriteriaVersion;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Support\RiskLimits;
use App\Support\Scoring;

/** Penyesuaian dengan ketentuan OJK untuk BPR (POJK 13/POJK.03/2015) dan BPR Syariah (POJK 23/POJK.03/2018). */
class OjkComplianceTest extends \Tests\TestCase
{
    private function category(array $attrs): RiskCategory
    {
        $c = new RiskCategory($attrs + ['appetite' => 6, 'tolerance' => 9]);
        $c->organization_id = $this->org->id;
        $c->save();
        return $c;
    }

    public function test_new_organization_uses_ojk_scheme_and_taxonomy(): void
    {
        $this->assertSame('ojk', CriteriaVersion::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('active', true)->value('scheme'));
        $roots = RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->whereNull('parent_id')->pluck('ojk_code')->all();
        $this->assertSame(['KRD', 'OPR', 'KPT', 'LIK', 'REP', 'STR'], $roots); // BPR konvensional: 6 jenis risiko
        $this->assertTrue(\App\Models\FrameworkItem::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('group', 'pojk')->count() === 4);
        // kategori turunan dipetakan ke jenis risiko akarnya
        $sub = RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('ojk_code', 'LIK.1')->first();
        $map = RiskCategory::ojkTypeMap(RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->get()->pipe(fn ($c) => RiskCategory::tree($c)));
        $this->assertSame('liquidity', $map[$sub->id]);
    }

    public function test_ojk_criteria_scheme_recalculates_five_levels(): void
    {
        $risk = $this->makeRisk(['residual_l' => 2, 'residual_i' => 3]); // skor 6
        $this->assertSame('low_medium', $risk->residual_level);
        $current = CriteriaVersion::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('active', true)->first();
        $payload = $current->only('likelihood', 'impact', 'dimensions', 'thresholds') + ['effective_from' => now()->toDateString(), 'scheme' => 'standard', 'matrix' => Scoring::defaultMatrix('standard'), 'activate' => true];
        $this->as('risk_admin')->post('/criteria', $payload)->assertSessionHas('success');
        $this->assertSame('medium', $risk->fresh()->residual_level);
        $payload = ['scheme' => 'ojk', 'matrix' => Scoring::defaultMatrix('ojk')] + $payload;
        $this->as('risk_admin')->post('/criteria', $payload)->assertSessionHas('success');
        $this->assertSame('low_medium', $risk->fresh()->residual_level);
        $this->as('risk_admin')->get('/dashboard')->assertInertia(fn ($p) => $p->where('labels.level_scheme', 'ojk')->where('labels.levels.low_medium', 'Low to Moderate')->where('labels.levels.very_high', 'High'));
        // level 5 tingkat dapat dipakai sebagai filter register
        $this->as('risk_admin')->get('/risks?level=low_medium')->assertInertia(fn ($p) => $p->where('risks.total', 1));
        // matriks skema OJK menolak kunci di luar skemanya
        $bad = $payload;
        $bad['matrix']['1-1'] = 'nonsense';
        $this->as('risk_admin')->post('/criteria', $bad)->assertSessionHasErrors('matrix.1-1');
    }

    public function test_taxonomy_three_tiers_and_aggregated_filter(): void
    {
        $t1 = $this->category(['name' => 'Risiko Bisnis BPR', 'ojk_code' => 'X1']);
        $t2 = $this->category(['name' => 'Risiko Operasional', 'parent_id' => $t1->id]);
        $t3 = $this->category(['name' => 'Gangguan sistem TI', 'parent_id' => $t2->id]);
        $this->makeRisk(['category_id' => $t3->id]);
        $tree = RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->get();
        $node = RiskCategory::tree($tree)->firstWhere('id', $t3->id);
        $this->assertSame(3, $node->depth);
        $this->assertSame('Risiko Bisnis BPR › Risiko Operasional › Gangguan sistem TI', $node->path);
        // memilih T1 menampilkan risiko di T3 turunannya
        $this->as('risk_admin')->get("/risks?category_id={$t1->id}")->assertInertia(fn ($p) => $p->where('risks.total', 1));
        // tingkat keempat ditolak
        $this->as('risk_admin')->post('/criteria/categories', ['name' => 'T4', 'parent_id' => $t3->id, 'appetite' => 6, 'tolerance' => 9])->assertSessionHasErrors('parent_id');
        // memindahkan T1 (pohon 3 tingkat) ke bawah kategori lain juga ditolak
        $other = $this->category(['name' => 'Lain']);
        $this->as('risk_admin')->put("/criteria/categories/{$t1->id}", ['name' => 'Risiko Bisnis BPR', 'parent_id' => $other->id, 'appetite' => 6, 'tolerance' => 9])->assertSessionHasErrors('parent_id');
        $this->as('risk_admin')->post('/criteria/categories', ['name' => 'Kategori baru', 'parent_id' => $t1->id, 'ojk_code' => 'X1.9', 'risk_limit' => 5000000, 'appetite' => 6, 'tolerance' => 9])->assertSessionHas('success');
        $this->as('risk_admin')->get('/criteria')->assertInertia(fn ($p) => $p->where('categories', fn ($cats) => collect($cats)->firstWhere('id', $t1->id)['risks_total'] === 1));
    }

    public function test_exposure_quarter_targets_and_risk_limits(): void
    {
        $this->as('risk_officer')->post('/risks', $this->riskPayload(['inherent_exposure' => 100, 'residual_exposure' => 200]))->assertSessionHasErrors('residual_exposure');
        $this->as('risk_officer')->post('/risks', $this->riskPayload([
            'inherent_exposure' => 5000000000, 'residual_exposure' => 2000000000, 'target_exposure' => 500000000,
            'quarter_targets' => [['quarter' => 1, 'target_l' => 3, 'target_i' => 3, 'target_exposure' => 1500000000], ['quarter' => 4, 'target_l' => 2, 'target_i' => 3]],
        ]))->assertSessionHas('success');
        $risk = Risk::withoutGlobalScopes()->latest('id')->first();
        $this->assertEquals(2000000000, $risk->residual_exposure);
        $this->assertSame([1, 4], $risk->quarterTargets()->pluck('quarter')->all());
        $this->assertSame(9, $risk->quarterTargets()->where('quarter', 1)->value('target_score'));
        $this->as('risk_officer')->get("/risks/{$risk->id}")->assertInertia(fn ($p) => $p->where('quarters.year', now()->year)->has('quarters.rows', 4));
        // risk limit kategori dan organisasi
        $risk->category->update(['risk_limit' => 2500000000]);
        $usage = RiskLimits::usage(Risk::withoutGlobalScopes()->where('organization_id', $this->org->id)->get())->firstWhere('id', $risk->category_id);
        $this->assertSame('near', $usage['status']);
        $this->assertEquals(80.0, $usage['pct']);
        $total = RiskLimits::total(collect([$risk]), ['risk_limit_total' => 1000000000]);
        $this->assertSame('breach', $total['status']);
        $this->as('risk_manager')->get('/risks/evaluation')->assertOk()->assertInertia(fn ($p) => $p->has('limits')->where('total.exposure', fn ($v) => (float) $v === 2000000000.0));
    }

    public function test_board_role_is_read_only_oversight(): void
    {
        $risk = $this->makeRisk();
        $this->as('board')->get('/dashboard/executive')->assertOk();
        $this->as('board')->get('/admin/audit')->assertOk();
        $this->as('board')->get("/risks/{$risk->id}")->assertOk();
        $this->as('board')->post('/risks', $this->riskPayload())->assertForbidden();
        $this->as('board')->get('/admin/users')->assertForbidden();
        $this->as('board')->get('/dashboard')->assertInertia(fn ($p) => $p->where('labels.role_lines.auditor', 'Lini 3 · Audit intern (SKAI)'));
    }

    public function test_organization_bank_settings_and_bprs_taxonomy(): void
    {
        $this->as('super_admin')->put('/settings/organization', ['name' => 'PT BPR Uji', 'code' => 'UJI', 'settings' => ['bank_type' => 'bpr', 'modal_inti' => 60000000000, 'total_aset' => 400000000000, 'risk_function' => 'skmr', 'committees' => ['audit', 'risk_monitoring', 'risk_management'], 'risk_strategy' => 'Strategi', 'risk_capacity' => 9000000000, 'risk_limit_total' => 6000000000]])->assertSessionHas('success');
        $org = $this->org->fresh();
        $this->assertTrue(\App\Support\Ojk::isLarge($org));
        $this->assertTrue(collect(\App\Support\Ojk::riskTypes($org))->every(fn ($t) => $t['mandatory']));
        $this->as('super_admin')->put('/settings/organization', ['name' => 'X', 'code' => 'UJI', 'settings' => ['bank_type' => 'bumn']])->assertSessionHasErrors('settings.bank_type');
        $this->as('super_admin')->put('/settings/organization', ['name' => 'X', 'code' => 'UJI', 'settings' => ['bank_type' => 'bpr', 'committees' => ['risk']]])->assertSessionHasErrors('settings.committees.0');
        // modal inti di bawah ambang: reputasi & stratejik bertahap
        $this->as('super_admin')->put('/settings/organization', ['name' => 'PT BPR Uji', 'code' => 'UJI', 'settings' => ['bank_type' => 'bpr', 'modal_inti' => 10000000000]])->assertSessionHas('success');
        $types = \App\Support\Ojk::riskTypes($this->org->fresh());
        $this->assertTrue($types['credit']['mandatory']);
        $this->assertFalse($types['strategic']['mandatory']);
        // beralih ke BPR Syariah menambah risiko imbal hasil dan investasi ke taksonomi
        $this->as('super_admin')->put('/settings/organization', ['name' => 'PT BPRS Uji', 'code' => 'UJI', 'settings' => ['bank_type' => 'bprs']])->assertSessionHas('success');
        $codes = RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->whereNull('parent_id')->pluck('ojk_code')->all();
        $this->assertContains('IMB', $codes);
        $this->assertContains('INV', $codes);
        $this->assertSame(8, count(array_filter($codes, fn ($c) => in_array($c, ['KRD', 'OPR', 'KPT', 'LIK', 'REP', 'STR', 'IMB', 'INV'], true))));
        $this->as('risk_admin')->get('/settings/organization')->assertInertia(fn ($p) => $p->where('ojk.regulation.code', 'POJK 23/POJK.03/2018')->has('ojk.types', 8));
    }

    public function test_quarterly_report_pdf_and_excel(): void
    {
        $risk = $this->makeRisk(['inherent_exposure' => 3000000, 'residual_exposure' => 1000000]);
        \App\Models\RiskQuarterTarget::create(['risk_id' => $risk->id, 'year' => now()->year, 'quarter' => now()->quarter, 'target_l' => 3, 'target_i' => 3, 'target_score' => 9]);
        $ap = new \App\Models\ActionPlan(['code' => 'AP-1', 'risk_id' => $risk->id, 'title' => 'Mitigasi', 'pic_id' => $this->users['risk_owner']->id, 'due_date' => now()->addMonth(), 'budget' => 5000000, 'actual_cost' => 2500000]);
        $ap->organization_id = $this->org->id;
        $ap->save();
        $data = app(\App\Services\ReportService::class)->data('quarterly', $this->users['risk_manager'], ['quarter' => now()->quarter, 'year' => now()->year]);
        $this->assertStringContainsString('Triwulan ' . now()->quarter, $data['title']);
        $this->assertSame('POJK 13/POJK.03/2015', $data['regulation']['code']);
        $this->assertSame(1, $data['targets_met']);
        $this->assertEquals(2500000, $data['plan_cost']);
        $pdf = $this->as('risk_manager')->post('/reports', ['type' => 'quarterly', 'format' => 'pdf', 'quarter' => now()->quarter, 'year' => now()->year]);
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $xlsx = $this->as('risk_manager')->post('/reports', ['type' => 'quarterly', 'format' => 'xlsx', 'quarter' => now()->quarter]);
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->getContent());
    }

    public function test_risk_profile_semester_flow(): void
    {
        $credit = RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('ojk_code', 'KRD.2')->first();
        $this->makeRisk(['category_id' => $credit->id, 'residual_l' => 4, 'residual_i' => 4, 'residual_exposure' => 500000000]);
        $this->as('risk_owner')->get('/risk-profiles')->assertForbidden(); // data seluruh bank
        $this->as('risk_owner')->post('/risk-profiles', ['year' => 2026, 'semester' => 1])->assertForbidden();
        $this->as('risk_manager')->post('/risk-profiles', ['year' => 2026, 'semester' => 1, 'assessor' => 'SKMR'])->assertRedirect();
        $this->as('risk_manager')->post('/risk-profiles', ['year' => 2026, 'semester' => 1])->assertSessionHasErrors('semester');
        $p = \App\Models\RiskProfile::withoutGlobalScopes()->latest('id')->first();
        $this->assertSame(['credit', 'operational', 'compliance', 'liquidity', 'reputation', 'strategic'], $p->items()->pluck('risk_type')->all());
        $creditItem = $p->items()->where('risk_type', 'credit')->first();
        $this->assertSame(1, $creditItem->register['risks']); // ringkasan Risk Register per jenis risiko
        $this->assertFalse((bool) $p->items()->where('risk_type', 'strategic')->value('mandatory')); // modal inti belum diisi → bertahap
        $this->as('risk_manager')->post("/risk-profiles/{$p->id}/finalize")->assertSessionHas('error');
        $ratings = ['credit' => [4, 3], 'operational' => [3, 2], 'compliance' => [2, 2], 'liquidity' => [2, 1]];
        $rows = $p->items()->get()->map(fn ($it) => ['id' => $it->id, 'inherent_rating' => $ratings[$it->risk_type][0] ?? null, 'kpmr_rating' => $ratings[$it->risk_type][1] ?? null, 'weight' => $it->risk_type === 'credit' ? 2 : 1])->all();
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/items", ['items' => $rows])->assertSessionHas('success');
        $p->refresh();
        // matriks: kredit 4×3 → 4, operasional 3×2 → 2, kepatuhan 2×2 → 2, likuiditas 2×1 → 1
        $this->assertSame([4, 2, 2, 1], $p->items()->whereIn('risk_type', array_keys($ratings))->orderBy('sort')->pluck('level')->all());
        $this->assertSame(3, $p->composite_rating); // (4×2 + 2 + 2 + 1) / 5 = 2,6 → 3
        $this->as('risk_manager')->get("/risk-profiles/{$p->id}")->assertInertia(fn ($x) => $x->component('Profiles/Show')->where('can.edit', true)->has('items', 6)->where('items.0.meta.code', 'KRD'));
        // penetapan komposit berbeda wajib beralasan
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/items", ['items' => $rows, 'composite_final' => 2]);
        $this->as('risk_manager')->post("/risk-profiles/{$p->id}/finalize")->assertSessionHas('error');
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/items", ['items' => $rows, 'composite_final' => 2, 'composite_reason' => 'Kredit terkonsentrasi namun didukung agunan memadai.']);
        $this->as('risk_manager')->post("/risk-profiles/{$p->id}/finalize")->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('final', $p->status);
        $this->assertSame(2, $p->composite());
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/items", ['items' => $rows])->assertStatus(422);
        $this->as('risk_admin')->delete("/risk-profiles/{$p->id}")->assertStatus(422);
        $this->as('board')->get('/risk-profiles')->assertOk()->assertInertia(fn ($x) => $x->where('latest.composite', 2)->where('can.write', false)->has('trend', 1));
        $pdf = $this->as('board')->get("/risk-profiles/{$p->id}/pdf");
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // penilaian berikutnya mewarisi bobot penilaian final sebelumnya
        $this->as('risk_manager')->post('/risk-profiles', ['year' => 2026, 'semester' => 2])->assertRedirect();
        $next = \App\Models\RiskProfile::withoutGlobalScopes()->latest('id')->first();
        $this->assertEquals(2, $next->items()->where('risk_type', 'credit')->value('weight'));
    }

    public function test_bprs_profile_includes_sharia_specific_risks(): void
    {
        $this->org->forceFill(['settings' => ['bank_type' => 'bprs', 'modal_inti' => 80000000000]])->save();
        $this->as('risk_manager')->post('/risk-profiles', ['year' => 2026, 'semester' => 2])->assertRedirect();
        $p = \App\Models\RiskProfile::withoutGlobalScopes()->latest('id')->first();
        $this->assertSame('bprs', $p->bank_type);
        $this->assertSame(['credit', 'operational', 'compliance', 'liquidity', 'reputation', 'strategic', 'rate_of_return', 'equity_investment'], $p->items()->pluck('risk_type')->all());
        $this->assertSame(8, $p->items()->where('mandatory', true)->count());
        $this->as('risk_manager')->get('/context')->assertInertia(fn ($x) => $x->has('decision_organs.dps'));
    }

    public function test_new_product_activity_risk_assessment(): void
    {
        $this->as('risk_manager')->post('/context/scopes', ['name' => 'Tabungan digital', 'kind' => 'pab'])->assertSessionHasErrors('pab_type');
        $this->as('risk_manager')->post('/context/scopes', ['name' => 'Tabungan digital', 'kind' => 'pab', 'pab_type' => 'digital', 'decision_organ' => 'dps'])->assertSessionHasErrors('decision_organ'); // DPS hanya BPRS
        $this->as('risk_manager')->post('/context/scopes', ['name' => 'Tabungan digital', 'kind' => 'pab', 'pab_type' => 'digital', 'transaction_value' => 5000000000, 'decision_organ' => 'direksi', 'decision_date' => now()->toDateString(), 'conclusion' => 'Layak dengan mitigasi.'])->assertSessionHas('success');
        $scope = \App\Models\Scope::withoutGlobalScopes()->latest('id')->first();
        $this->assertSame('pab', $scope->kind);
        $this->as('risk_officer')->post('/risks', $this->riskPayload(['scope_id' => $scope->id, 'inherent_exposure' => 900000000, 'residual_exposure' => 300000000]))->assertSessionHas('success');
        $this->as('risk_officer')->get("/risks?scope_id={$scope->id}")->assertInertia(fn ($p) => $p->where('risks.total', 1));
        $this->as('risk_officer')->get('/context')->assertInertia(fn ($p) => $p->where('scopes.0.risks_count', 1)->has('pab_types')->missing('decision_organs.dps'));
        $this->as('risk_officer')->get("/risks/create?scope_id={$scope->id}")->assertInertia(fn ($p) => $p->where('prefill.scope_id', (string) $scope->id));
        $pdf = $this->as('board')->get("/context/scopes/{$scope->id}/pab-pdf");
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // ruang lingkup biasa tidak menyimpan atribut PAB dan tidak punya kajian PDF
        $this->as('risk_manager')->put("/context/scopes/{$scope->id}", ['name' => 'Ruang lingkup', 'pab_type' => 'digital'])->assertSessionHas('success');
        $this->assertNull($scope->fresh()->pab_type);
        $this->as('risk_manager')->get("/context/scopes/{$scope->id}/pab-pdf")->assertNotFound();
    }

    public function test_risk_profile_board_review_and_ojk_reporting(): void
    {
        $this->as('risk_manager')->post('/risk-profiles', ['year' => 2026, 'semester' => 1])->assertRedirect();
        $p = \App\Models\RiskProfile::withoutGlobalScopes()->latest('id')->first();
        $payload = ['board_reviewed_at' => '2026-07-24', 'board_review_note' => 'Disetujui; NPL dipantau bulanan.', 'reported_at' => '2026-07-28', 'report_ref' => 'S-112/BPR-SKMR/07/2026'];
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/governance", $payload)->assertStatus(422); // draf belum boleh dilaporkan
        $rows = $p->items()->get()->map(fn ($it) => ['id' => $it->id, 'inherent_rating' => 2, 'kpmr_rating' => 2])->all();
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/items", ['items' => $rows]);
        $this->as('risk_manager')->post("/risk-profiles/{$p->id}/finalize")->assertSessionHas('success');
        $this->as('board')->put("/risk-profiles/{$p->id}/governance", $payload)->assertForbidden();
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/governance", ['reported_at' => '2026-07-28'])->assertSessionHasErrors('report_ref');
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/governance", ['reported_at' => now()->addDay()->toDateString(), 'report_ref' => 'X'])->assertSessionHasErrors('reported_at');
        $this->as('risk_manager')->put("/risk-profiles/{$p->id}/governance", $payload)->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('2026-07-28', $p->reported_at->toDateString());
        $this->assertSame('S-112/BPR-SKMR/07/2026', $p->report_ref);
        $this->assertSame('final', $p->status);
        $this->assertTrue(\App\Models\AuditLog::withoutGlobalScopes()->where('subject_type', 'risk_profile')->where('subject_id', $p->id)->where('action', 'updated')->exists());
        $this->as('board')->get("/risk-profiles/{$p->id}")->assertInertia(fn ($x) => $x->where('profile.report_ref', 'S-112/BPR-SKMR/07/2026')->where('can.govern', false));
        $this->as('board')->get("/risk-profiles/{$p->id}/pdf")->assertOk();
    }

    public function test_new_product_ojk_reporting_fields(): void
    {
        $this->as('risk_manager')->post('/context/scopes', ['name' => 'Kredit klaster', 'kind' => 'pab', 'pab_type' => 'lending', 'decision_organ' => 'direksi', 'decision_date' => '2026-02-25',
            'ojk_reported_at' => '2026-03-10', 'ojk_report_ref' => 'S-41/BPR-DIR/03/2026'])->assertSessionHas('success');
        $scope = \App\Models\Scope::withoutGlobalScopes()->latest('id')->first();
        $this->assertSame('2026-03-10', $scope->ojk_reported_at->toDateString());
        $this->as('risk_manager')->post('/context/scopes', ['name' => 'Masa depan', 'kind' => 'pab', 'pab_type' => 'digital', 'ojk_reported_at' => now()->addWeek()->toDateString()])->assertSessionHasErrors('ojk_reported_at');
        $this->as('board')->get("/context/scopes/{$scope->id}/pab-pdf")->assertOk();
        // ruang lingkup biasa tidak menyimpan pelaporan PAB
        $this->as('risk_manager')->put("/context/scopes/{$scope->id}", ['name' => 'Biasa', 'ojk_reported_at' => '2026-03-10'])->assertSessionHas('success');
        $this->assertNull($scope->fresh()->ojk_reported_at);
    }
}
