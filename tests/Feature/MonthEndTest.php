<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Tanggal 29–31: deret 12 bulan terakhir tidak boleh dobel (mis. 30 Des − 10 bulan ≠ Maret). */
class MonthEndTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_demo_seed_and_trend_pages_work_on_the_30th(): void
    {
        Carbon::setTestNow('2026-12-30 10:00:00');
        $this->seed();
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('risk_snapshots')->selectRaw('risk_id, period, count(*) n')->groupBy('risk_id', 'period')->havingRaw('count(*) > 1')->count());
        $page = $this->as('risk_manager')->get('/dashboard')->assertOk()->viewData('page')['props'];
        $this->as('risk_manager')->get('/risks/matrix')->assertOk();
        $this->assertNotEmpty($page);
    }
}
