<?php

namespace App\Services;

use App\Models\ActionPlan;
use App\Models\Incident;
use App\Models\Kri;
use App\Models\OrgUnit;
use App\Models\Risk;
use App\Support\Offices;

/**
 * Rekap per kantor untuk tampilan dan laporan konsolidasi grup: Kantor Pusat dan setiap Kantor Cabang
 * berdampingan, ditambah baris total konsolidasi.
 */
class OfficeSummary
{
    /**
     * @param array|null $scope id unit yang boleh dihitung (cakupan pengguna ∩ filter laporan); null = semua
     * @param int|null $year tahun insiden/kerugian (bawaan tahun berjalan)
     * @param \Illuminate\Support\Collection|null $risks daftar risiko yang sudah tersaring (opsional, mis. dari laporan)
     */
    public function rows(?array $scope = null, ?int $year = null, $risks = null): array
    {
        $year ??= now()->year;
        $map = Offices::map();
        $names = OrgUnit::whereIn('id', array_filter(array_keys($map), 'is_numeric'))->pluck('name', 'id');
        $risks ??= Risk::where('status', '!=', 'closed')->when($scope !== null, fn ($q) => $q->whereIn('unit_id', $scope))->get(['id', 'unit_id', 'residual_score', 'residual_level', 'evaluation', 'residual_exposure', 'target_score']);
        $riskOffice = [];
        foreach ($risks as $r) {
            $riskOffice[$r->id] = Offices::officeOf($r->unit_id, $map);
        }
        $incidents = Incident::whereYear('occurred_at', $year)->when($scope !== null, fn ($q) => $q->whereIn('unit_id', $scope))->get(['id', 'unit_id', 'loss_amount', 'status']);
        $plans = ActionPlan::whereNull('cancelled_at')->where('progress', '<', 100)->where('due_date', '<', now()->startOfDay())
            ->when($scope !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('unit_id', $scope)->orWhereIn('risk_id', Risk::query()->select('id')->whereIn('unit_id', $scope))))
            ->with('risk:id,unit_id')->get(['id', 'unit_id', 'risk_id']);
        $kris = Kri::where('active', true)->whereIn('status', ['warning', 'critical'])->with('risk:id,unit_id')
            ->when($scope !== null, fn ($q) => $q->whereIn('risk_id', Risk::query()->select('id')->whereIn('unit_id', $scope)))->get(['id', 'risk_id', 'status']);

        $rows = [];
        foreach ($map as $key => $ids) {
            if ($key !== Offices::HQ && !isset($names[(int) $key])) {
                continue;
            }
            if ($scope !== null && !array_intersect($ids, $scope)) {
                continue;
            }
            $rs = $risks->filter(fn ($r) => ($riskOffice[$r->id] ?? null) === (string) $key);
            $inc = $incidents->filter(fn ($i) => Offices::officeOf($i->unit_id, $map) === (string) $key);
            $rows[] = [
                'key' => (string) $key,
                'name' => $key === Offices::HQ ? 'Kantor Pusat' : $names[(int) $key],
                'type' => $key === Offices::HQ ? 'hq' : 'branch',
                'units' => count($ids),
                'risks' => $rs->count(),
                'high' => $rs->whereIn('residual_level', ['high', 'very_high'])->count(),
                'escalate' => $rs->whereIn('evaluation', ['escalate', 'critical'])->count(),
                'avg' => round((float) $rs->avg('residual_score'), 1),
                'exposure' => (float) $rs->sum('residual_exposure'),
                'above_target' => $rs->filter(fn ($r) => $r->residual_score > $r->target_score)->count(),
                'plans_overdue' => $plans->filter(fn ($p) => Offices::officeOf($p->unit_id ?: $p->risk?->unit_id, $map) === (string) $key)->count(),
                'incidents' => $inc->count(),
                'incidents_open' => $inc->where('status', '!=', 'closed')->count(),
                'loss' => (float) $inc->sum('loss_amount'),
                'kri_alert' => $kris->filter(fn ($k) => Offices::officeOf($k->risk?->unit_id, $map) === (string) $key)->count(),
            ];
        }
        $sum = fn ($f) => array_sum(array_column($rows, $f));
        $all = $risks->count();
        $total = ['key' => Offices::GROUP, 'name' => 'Konsolidasi', 'type' => 'group', 'units' => $sum('units'), 'risks' => $all, 'high' => $sum('high'), 'escalate' => $sum('escalate'),
            'avg' => round((float) $risks->avg('residual_score'), 1), 'exposure' => $sum('exposure'), 'above_target' => $sum('above_target'), 'plans_overdue' => $sum('plans_overdue'),
            'incidents' => $sum('incidents'), 'incidents_open' => $sum('incidents_open'), 'loss' => $sum('loss'), 'kri_alert' => $sum('kri_alert')];
        foreach ($rows as &$row) {
            $row['share'] = $total['exposure'] > 0 ? round($row['exposure'] / $total['exposure'] * 100, 1) : 0.0;
        }
        return ['rows' => $rows, 'total' => $total + ['share' => 100.0], 'year' => $year];
    }
}
