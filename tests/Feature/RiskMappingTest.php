<?php

namespace Tests\Feature;

use App\Exports\ReportExport;
use App\Models\Risk;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pemetaan risiko operasional ala Katalog Risiko BPR/S: area, grup kegiatan, aktivitas, jenis kejadian, jabatan pemilik. */
class RiskMappingTest extends TestCase
{
    use RefreshDatabase;

    private array $map = ['map_area' => '01', 'activity_group' => 'SETORAN ANGSURAN', 'activity' => 'Menerima setoran angsuran tunai', 'event_type' => 'internal_fraud', 'owner_position' => 'Teller'];

    public function test_wizard_stores_mapping_fields_and_rejects_unknown_codes(): void
    {
        $this->as('risk_officer')->post('/risks', $this->riskPayload($this->map))->assertSessionHasNoErrors();
        $risk = Risk::latest('id')->first();
        $this->assertSame('01', $risk->map_area);
        $this->assertSame('internal_fraud', $risk->event_type);
        $this->assertSame('Teller', $risk->owner_position);
        $this->as('risk_officer')->post('/risks', $this->riskPayload(['map_area' => '99', 'event_type' => 'meteor']))->assertSessionHasErrors(['map_area', 'event_type']);
        // tanpa pemetaan tetap boleh (opsional)
        $this->as('risk_officer')->post('/risks', $this->riskPayload(['name' => 'Risiko tanpa pemetaan']))->assertSessionHasNoErrors();
    }

    public function test_register_filters_by_area_and_event_type_and_searches_activity(): void
    {
        $a = $this->makeRisk($this->map + ['name' => 'Selisih setoran angsuran']);
        $b = $this->makeRisk(['name' => 'Gangguan CBS', 'map_area' => '06', 'event_type' => 'disruption', 'activity' => 'Pemeliharaan server']);
        $ids = fn ($q) => collect($this->as('risk_manager')->get('/risks?' . $q)->viewData('page')['props']['risks']['data'])->pluck('id')->all();
        $this->assertSame([$a->id], $ids('map_area=01'));
        $this->assertSame([$b->id], $ids('event_type=disruption'));
        $this->assertSame([$b->id], $ids('q=' . urlencode('Pemeliharaan server')));
        $this->as('risk_manager')->get('/risks?map_area=99')->assertSessionHasErrors('map_area');
    }

    public function test_excel_export_carries_mapping_columns(): void
    {
        $risk = $this->makeRisk($this->map);
        $this->actingAs($this->users['risk_manager']);
        $x = new ReportExport('register', ['title' => 'Risk Register', 'risks' => collect([$risk->fresh(['unit', 'category', 'owner'])])]);
        $h = $x->headings();
        $row = array_combine($h, $x->array()[0]);
        $this->assertSame('Front Liner', $row['Area Pemetaan']);
        $this->assertSame('1. Internal Fraud', $row['Jenis Kejadian']);
        $this->assertSame('SETORAN ANGSURAN', $row['Grup Kegiatan']);
        $this->assertSame('Teller', $row['Jabatan Pemilik Risiko']);
    }

    public function test_import_accepts_optional_mapping_columns(): void
    {
        $this->assertSame('05', ImportService::mapArea('05 Analis Kredit'));
        $this->assertSame('12', ImportService::mapArea('Antar Bank Aktiva'));
        $this->assertSame('disruption', ImportService::eventType('6. Terganggunya Bisnis & Kegagalan Sistem'));
        $this->assertSame('external_fraud', ImportService::eventType('Eksternal Fraud'));
        $this->assertNull(ImportService::eventType('lain-lain'));
        $user = $this->users['risk_manager'];
        $this->actingAs($user);
        $base = ['_line' => 2, 'nama' => 'Uang palsu pada setoran', 'unit' => $this->unitA->code, 'kategori' => \App\Models\RiskCategory::withoutGlobalScopes()->where('organization_id', $this->org->id)->value('name'), 'pemilik' => $user->email, 'sasaran' => null,
            'penyebab' => 'alat deteksi tidak dipakai', 'peristiwa' => 'menerima uang palsu', 'dampak' => 'kerugian kas', 'sumber' => 'external', 'jenis_sumber' => 'people', 'kontrol' => 'Sinar UV',
            'l_inh' => 3, 'i_inh' => 3, 'l_res' => 2, 'i_res' => 3, 'l_tgt' => 1, 'i_tgt' => 3, 'treatment' => 'reduce'];
        $res = app(ImportService::class)->validateRisks([$base + ['area' => '01', 'grup' => 'SETORAN', 'aktivitas' => 'Terima setoran', 'jenis_kejadian' => '2', 'jabatan' => 'Teller']], $user);
        $this->assertCount(1, $res['valid']);
        $this->assertSame(['01', 'external_fraud', 'Teller'], [$res['valid'][0]['data']['map_area'], $res['valid'][0]['data']['event_type'], $res['valid'][0]['data']['owner_position']]);
        $bad = app(ImportService::class)->validateRisks([$base + ['area' => '77', 'grup' => null, 'aktivitas' => null, 'jenis_kejadian' => null, 'jabatan' => null]], $user);
        $this->assertCount(1, $bad['errors']);
    }

    public function test_demo_seed_contains_160_catalog_risks_with_rtp(): void
    {
        $this->seed();
        $catalog = Risk::withoutGlobalScopes()->whereNotNull('catalog_ref')->get();
        $this->assertCount(160, $catalog);
        $this->assertCount(16, $catalog->pluck('map_area')->unique());
        $this->assertTrue($catalog->every(fn ($r) => $r->activity_group && $r->activity && $r->event_type && $r->owner_position));
        $this->assertSame(7, $catalog->pluck('event_type')->unique()->count());
        $this->assertTrue($catalog->every(fn ($r) => $r->actionPlans()->withoutGlobalScopes()->exists()), 'setiap risiko katalog punya RTP');
        $this->assertGreaterThan(1, $catalog->pluck('unit_id')->unique()->count());
    }
}
