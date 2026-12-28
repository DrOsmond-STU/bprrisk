<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskProfile;
use App\Models\RiskProfileItem;
use App\Support\Ojk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Penilaian Profil Risiko semesteran BPR/BPRS (POJK 13/POJK.03/2015; POJK 23/POJK.03/2018).
 * Alur: buat penilaian per posisi (Juni/Desember) → nilai risiko inheren dan KPMR tiap jenis risiko dengan bantuan
 * ringkasan Risk Register → tingkat risiko dari matriks → tetapkan peringkat komposit → finalkan → laporan PDF.
 */
class RiskProfileController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', RiskProfile::class);
        $org = $request->user()->organization;
        $profiles = RiskProfile::with('creator:id,name')->orderByDesc('year')->orderByDesc('semester')->get();
        [$dueYear, $dueSem] = $this->latestPosition();
        $due = $profiles->first(fn ($p) => $p->year === $dueYear && $p->semester === $dueSem);
        $finals = $profiles->where('status', 'final')->sortBy(fn ($p) => $p->year * 10 + $p->semester)->values();
        $latest = $finals->last()?->load('items');
        return Inertia::render('Profiles/Index', [
            'profiles' => $this->paginateCollection($profiles, 10),
            'bank' => $this->bankInfo($org),
            'types' => array_values(Ojk::riskTypes($org)),
            'ratings' => $this->ratings(),
            'due' => ['year' => $dueYear, 'semester' => $dueSem, 'label' => ($dueSem === 1 ? 'Juni ' : 'Desember ') . $dueYear, 'profile' => $due?->only('id', 'status')],
            'latest' => $latest ? ['id' => $latest->id, 'label' => $latest->label(), 'composite' => $latest->composite(), 'items' => $latest->items->map->only('risk_type', 'level')] : null,
            'trend' => $finals->map(fn ($p) => ['label' => ($p->semester === 1 ? 'Jun ' : 'Des ') . $p->year, 'composite' => $p->composite()])->values(),
            'semesters' => RiskProfile::SEMESTERS,
            'can' => ['write' => $request->user()->can('create', RiskProfile::class), 'delete' => $request->user()->can('delete', new RiskProfile())],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', RiskProfile::class);
        $org = $request->user()->organization;
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'semester' => ['required', 'integer', Rule::in([1, 2]), Rule::unique('risk_profiles')->where('organization_id', $org->id)->where('year', $request->input('year'))],
            'assessor' => ['nullable', 'string', 'max:160'],
            'assessed_at' => ['nullable', 'date'],
        ], ['semester.unique' => 'Profil risiko untuk posisi ini sudah ada.']);
        $previous = RiskProfile::where('status', 'final')->with('items')->orderByDesc('year')->orderByDesc('semester')->first();
        $profile = DB::transaction(function () use ($data, $org, $request, $previous) {
            $p = new RiskProfile($data);
            $p->forceFill(['status' => 'draft', 'bank_type' => Ojk::bankType($org), 'created_by' => $request->user()->id])->save();
            $register = $this->registerSummary();
            $i = 0;
            foreach (Ojk::riskTypes($org) as $key => $rt) {
                $prev = $previous?->items->firstWhere('risk_type', $key);
                RiskProfileItem::create(['risk_profile_id' => $p->id, 'risk_type' => $key, 'mandatory' => $rt['mandatory'], 'weight' => $prev?->weight ?? 1, 'sort' => $i++, 'register' => $register[$key] ?? null]);
            }
            return $p;
        });
        AuditLog::record('created', $profile, ['period' => [null, $profile->label()]], 'risk_profile');
        return redirect()->route('profiles.show', $profile)->with('success', 'Penilaian profil risiko dibuat. Nilai risiko inheren dan KPMR setiap jenis risiko.');
    }

    public function show(Request $request, RiskProfile $profile)
    {
        $this->authorize('view', $profile);
        $profile->load(['creator:id,name', 'items']);
        $all = config('manrisk.ojk.risk_types');
        $previous = RiskProfile::where('status', 'final')->where(fn ($q) => $q->where('year', '<', $profile->year)->orWhere(fn ($q) => $q->where('year', $profile->year)->where('semester', '<', $profile->semester)))
            ->with('items')->orderByDesc('year')->orderByDesc('semester')->first();
        $editable = $request->user()->can('update', $profile) && $profile->status === 'draft';
        return Inertia::render('Profiles/Show', [
            'profile' => $profile->only('id', 'year', 'semester', 'bank_type', 'status', 'composite_rating', 'composite_final', 'composite_reason', 'assessor', 'assessed_at', 'conclusion', 'finalized_at', 'board_reviewed_at', 'board_review_note', 'reported_at', 'report_ref') + ['label' => $profile->label(), 'creator' => $profile->creator?->name],
            'items' => $profile->items->map(fn ($it) => $it->only('id', 'risk_type', 'mandatory', 'weight', 'inherent_rating', 'kpmr_rating', 'level', 'inherent_analysis', 'kpmr_analysis', 'register') + [
                'meta' => collect($all[$it->risk_type] ?? [])->only('code', 'label', 'desc', 'inherent')->all(),
                'previous' => $previous?->items->firstWhere('risk_type', $it->risk_type)?->level,
            ]),
            'live' => $editable ? $this->registerSummary() : null,
            'previous' => $previous ? ['label' => $previous->label(), 'composite' => $previous->composite()] : null,
            'ratings' => $this->ratings(),
            'pillars' => config('manrisk.ojk.pillars'),
            'regulation' => config('manrisk.ojk.regulations')[$profile->bank_type] ?? config('manrisk.ojk.regulations.bpr'),
            'can' => ['edit' => $editable, 'govern' => $request->user()->can('update', $profile) && $profile->status === 'final', 'delete' => $request->user()->can('delete', $profile) && $profile->status === 'draft'],
        ]);
    }

    public function saveItems(Request $request, RiskProfile $profile)
    {
        $this->authorize('update', $profile);
        abort_if($profile->status !== 'draft', 422, 'Profil risiko final tidak dapat diubah.');
        $data = $request->validate([
            'items' => ['required', 'array', 'max:20'],
            'items.*.id' => ['required', 'integer'],
            'items.*.inherent_rating' => ['nullable', 'integer', 'between:1,5'],
            'items.*.kpmr_rating' => ['nullable', 'integer', 'between:1,5'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.inherent_analysis' => ['nullable', 'string', 'max:6000'],
            'items.*.kpmr_analysis' => ['nullable', 'string', 'max:6000'],
            'assessor' => ['nullable', 'string', 'max:160'],
            'assessed_at' => ['nullable', 'date'],
            'conclusion' => ['nullable', 'string', 'max:6000'],
            'composite_final' => ['nullable', 'integer', 'between:1,5'],
            'composite_reason' => ['nullable', 'string', 'max:4000'],
        ]);
        DB::transaction(function () use ($data, $profile) {
            $items = $profile->items()->get()->keyBy('id');
            $register = $this->registerSummary();
            $changes = [];
            foreach ($data['items'] as $row) {
                $it = $items->get($row['id']);
                if (!$it) {
                    continue; // hanya item milik profil ini
                }
                $before = [$it->inherent_rating, $it->kpmr_rating];
                $it->fill([
                    'inherent_rating' => $row['inherent_rating'] ?? null, 'kpmr_rating' => $row['kpmr_rating'] ?? null,
                    'weight' => array_key_exists('weight', $row) && $row['weight'] !== null ? $row['weight'] : $it->weight,
                    'inherent_analysis' => $row['inherent_analysis'] ?? null, 'kpmr_analysis' => $row['kpmr_analysis'] ?? null,
                    'register' => $register[$it->risk_type] ?? null,
                ]);
                $it->level = Ojk::level($it->inherent_rating, $it->kpmr_rating);
                if ($before !== [$it->inherent_rating, $it->kpmr_rating]) {
                    $changes[$it->risk_type] = [implode('/', array_map(fn ($v) => $v ?? '-', $before)), "{$it->inherent_rating}/{$it->kpmr_rating}"];
                }
                $it->save();
            }
            $profile->fill(collect($data)->only('assessor', 'assessed_at', 'conclusion', 'composite_final', 'composite_reason')->all());
            $profile->setRelation('items', $profile->items()->get());
            $profile->recompute();
            if ($changes) {
                AuditLog::record('scored', $profile, $changes, 'risk_profile.items');
            }
        });
        return $this->ok('Penilaian profil risiko disimpan.');
    }

    public function finalize(RiskProfile $profile)
    {
        $this->authorize('update', $profile);
        abort_if($profile->status !== 'draft', 422);
        $profile->load('items');
        $missing = $profile->items->filter(fn ($it) => $it->mandatory && (!$it->inherent_rating || !$it->kpmr_rating));
        if ($missing->isNotEmpty()) {
            $labels = $missing->map(fn ($it) => config("manrisk.ojk.risk_types.{$it->risk_type}.label"))->implode(', ');
            return back()->with('error', "Lengkapi peringkat inheren dan KPMR untuk jenis risiko wajib: {$labels}.");
        }
        $profile->recompute();
        if ($profile->composite_final && $profile->composite_final !== $profile->composite_rating && !trim((string) $profile->composite_reason)) {
            return back()->with('error', 'Peringkat komposit yang ditetapkan berbeda dari hasil perhitungan; isi alasan penetapan terlebih dahulu.');
        }
        $profile->forceFill(['status' => 'final', 'finalized_at' => now(), 'composite_final' => $profile->composite_final ?: $profile->composite_rating])->save();
        AuditLog::record('finalized', $profile, ['composite' => [null, $profile->composite_final]], 'risk_profile');
        $label = config('manrisk.ojk.level_ratings')[$profile->composite_final] ?? '—';
        return $this->ok("{$profile->label()} difinalkan: peringkat komposit {$profile->composite_final} ({$label}).");
    }

    /**
     * Tindak lanjut profil risiko final: pembahasan oleh Direksi dan Dewan Komisaris (pilar pengawasan aktif) dan
     * penyampaian laporan profil risiko kepada OJK. Hanya untuk profil final; penilaiannya sendiri tetap terkunci.
     */
    public function governance(Request $request, RiskProfile $profile)
    {
        $this->authorize('update', $profile);
        abort_if($profile->status !== 'final', 422, 'Finalkan profil risiko sebelum mencatat pembahasan dan penyampaian ke OJK.');
        $data = $request->validate([
            'board_reviewed_at' => ['nullable', 'date', 'before_or_equal:today'],
            'board_review_note' => ['nullable', 'string', 'max:4000'],
            'reported_at' => ['nullable', 'date', 'before_or_equal:today'],
            'report_ref' => ['nullable', 'string', 'max:120', 'required_with:reported_at'],
        ], ['report_ref.required_with' => 'Isi nomor surat / referensi penyampaian laporan kepada OJK.']);
        $profile->forceFill($data)->save(); // perubahan tercatat otomatis di audit trail (Auditable)
        return $this->ok('Tindak lanjut profil risiko disimpan.');
    }

    public function destroy(RiskProfile $profile)
    {
        $this->authorize('delete', $profile);
        abort_if($profile->status !== 'draft', 422, 'Profil risiko final tidak dapat dihapus.');
        $profile->delete();
        return redirect()->route('profiles.index')->with('success', 'Draf profil risiko dihapus.');
    }

    public function pdf(Request $request, RiskProfile $profile)
    {
        $this->authorize('view', $profile);
        $profile->load(['items', 'creator:id,name']);
        AuditLog::record('exported', $profile, [], 'risk_profile.pdf');
        \App\Services\ReportService::raiseMemory('512M');
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.risk_profile', ['title' => 'Laporan ' . $profile->label(), 'org' => $request->user()->organization?->name,
            'generated_at' => now(), 'by' => $request->user()->name, 'filter_label' => null, 'p' => $profile, 'types' => config('manrisk.ojk.risk_types'),
            'ratings' => $this->ratings(), 'pillars' => config('manrisk.ojk.pillars'), 'regulation' => config('manrisk.ojk.regulations')[$profile->bank_type] ?? config('manrisk.ojk.regulations.bpr'),
            'bank' => $this->bankInfo($request->user()->organization)]);
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="profil-risiko-' . $profile->year . '-s' . $profile->semester . '.pdf"']);
    }

    /** Posisi profil risiko terakhir yang sudah lewat: akhir Juni atau akhir Desember. */
    private function latestPosition(): array
    {
        $now = now();
        return $now->month >= 7 ? [(int) $now->year, 1] : [(int) $now->year - 1, 2];
    }

    private function ratings(): array
    {
        return ['inherent' => config('manrisk.ojk.inherent_ratings'), 'kpmr' => config('manrisk.ojk.kpmr_ratings'), 'level' => config('manrisk.ojk.level_ratings'), 'matrix' => config('manrisk.ojk.level_matrix')];
    }

    private function bankInfo($org): array
    {
        $s = $org?->settings ?? [];
        return ['type' => Ojk::bankType($org), 'type_label' => config('manrisk.ojk.bank_types')[Ojk::bankType($org)], 'regulation' => Ojk::regulation($org), 'large' => Ojk::isLarge($org),
            'modal_inti' => $s['modal_inti'] ?? null, 'threshold' => (float) config('manrisk.ojk.modal_inti_threshold'),
            'risk_function' => config('manrisk.ojk.risk_functions')[$s['risk_function'] ?? ''] ?? null];
    }

    /**
     * Ringkasan Risk Register aktif per jenis risiko OJK (dari kode OJK kategori akar): jumlah risiko, yang
     * melampaui toleransi, skor residual tertinggi, eksposur residual, dan insiden 6 bulan terakhir.
     */
    private function registerSummary(): array
    {
        $map = RiskCategory::ojkTypeMap();
        $risks = Risk::where('status', '!=', 'closed')->get(['id', 'category_id', 'residual_score', 'residual_level', 'evaluation', 'residual_exposure']);
        $incidents = \App\Models\Incident::where('occurred_at', '>=', now()->subMonths(6))->with('risk:id,category_id')->get(['id', 'risk_id', 'loss_amount']);
        $out = [];
        foreach ($risks->groupBy(fn ($r) => $map[$r->category_id] ?? null) as $type => $rs) {
            if (!$type) {
                continue;
            }
            $out[$type] = ['risks' => $rs->count(), 'above_tolerance' => $rs->whereIn('evaluation', ['treat', 'escalate', 'critical'])->count(), 'max_score' => (int) $rs->max('residual_score'),
                'exposure' => (float) $rs->sum('residual_exposure'), 'incidents' => 0, 'loss' => 0.0];
        }
        foreach ($incidents as $inc) {
            $type = $inc->risk ? ($map[$inc->risk->category_id] ?? null) : null;
            if ($type) {
                $out[$type] ??= ['risks' => 0, 'above_tolerance' => 0, 'max_score' => 0, 'exposure' => 0.0, 'incidents' => 0, 'loss' => 0.0];
                $out[$type]['incidents']++;
                $out[$type]['loss'] += (float) $inc->loss_amount;
            }
        }
        return $out;
    }
}
