<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\ContextFactor;
use App\Models\Scope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** ISO 31000 §6.3: ruang lingkup, konteks internal/eksternal (SWOT), komunikasi & konsultasi. */
class ContextController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Scope::class);
        return Inertia::render('Context/Index', [
            'scopes' => Scope::with(['unit:id,name', 'creator:id,name'])->withCount(['factors', 'consultations', 'risks' => fn ($q) => $this->scopeUnits($q)])->latest()->get(),
            'pab_types' => config('manrisk.ojk.pab_types'),
            'decision_organs' => $this->organs(),
            'factors' => ContextFactor::with('scope:id,name')->orderBy('kind')->orderBy('nature')->get(),
            'consultations' => Consultation::with('scope:id,name')->orderByDesc('held_on')->paginate(10, ['*'], 'cpage')->withQueryString(),
            'units' => $this->unitOptions(),
            'can' => ['write' => auth()->user()->can('create', Scope::class), 'delete' => auth()->user()->can('delete', new Scope())],
        ]);
    }

    public function storeScope(Request $request)
    {
        $this->authorize('create', Scope::class);
        Scope::create($this->scopeRules($request) + ['created_by' => $request->user()->id]);
        return $this->ok('Ruang lingkup disimpan.');
    }

    public function updateScope(Request $request, Scope $scope)
    {
        $this->authorize('update', $scope);
        $scope->update($this->scopeRules($request));
        return $this->ok('Ruang lingkup diperbarui.');
    }

    public function destroyScope(Scope $scope)
    {
        $this->authorize('delete', $scope);
        $scope->delete();
        return $this->ok('Ruang lingkup dihapus.');
    }

    private function scopeRules(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'boundaries' => ['nullable', 'string', 'max:2000'],
            'period' => ['nullable', 'string', 'max:40'],
            'unit_id' => ['nullable', Rule::exists('org_units', 'id')->where('organization_id', $request->user()->organization_id)],
            'area' => ['nullable', 'string', 'max:2000'],
            'kind' => ['nullable', Rule::in(['regular', 'pab'])],
            'pab_type' => ['nullable', 'required_if:kind,pab', Rule::in(array_keys(config('manrisk.ojk.pab_types')))],
            'transaction_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'decision_organ' => ['nullable', Rule::in(array_keys($this->organs()))],
            'decision_date' => ['nullable', 'date'],
            'ojk_reported_at' => ['nullable', 'date', 'before_or_equal:today'],
            'ojk_report_ref' => ['nullable', 'string', 'max:120'],
            'conclusion' => ['nullable', 'string', 'max:4000'],
        ], ['pab_type.required_if' => 'Jenis produk/aktivitas wajib dipilih untuk kajian Produk dan Aktivitas Baru.']);
        $data['kind'] = $data['kind'] ?? 'regular';
        if ($data['kind'] !== 'pab') {
            $data = array_merge($data, ['pab_type' => null, 'transaction_value' => null, 'decision_organ' => null, 'decision_date' => null, 'ojk_reported_at' => null, 'ojk_report_ref' => null, 'conclusion' => null]);
        }
        return $data;
    }

    /** Organ yang menyetujui produk/aktivitas baru; Dewan Pengawas Syariah hanya untuk BPR Syariah. */
    private function organs(): array
    {
        $organs = config('manrisk.ojk.pab_organs');
        if (\App\Support\Ojk::bankType(auth()->user()?->organization) !== 'bprs') {
            unset($organs['dps']);
        }
        return $organs;
    }

    /**
     * Kajian risiko Produk dan Aktivitas Baru (POJK 13/POJK.03/2015; POJK 23/POJK.03/2018): wajib disusun sebelum
     * produk/aktivitas diluncurkan, disetujui organ berwenang, dan menjadi dasar pelaporan kepada OJK.
     */
    public function pabPdf(Scope $scope)
    {
        $this->authorize('view', $scope);
        abort_if($scope->kind !== 'pab', 404);
        // pengguna bercakupan unit hanya melihat risiko unitnya (sama dengan Risk Register)
        $risks = $this->scopeUnits($scope->risks())->with(['category:id,name,ojk_code', 'owner:id,name', 'unit:id,name', 'actionPlans:id,risk_id,code,title,due_date,progress,cancelled_at,verified_at,budget'])->orderByDesc('residual_score')->get();
        $scoring = app(\App\Support\Scoring::class);
        \App\Models\AuditLog::record('exported', $scope, [], 'pab.pdf');
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pab', ['title' => 'Kajian Risiko Produk dan Aktivitas Baru', 'org' => auth()->user()->organization?->name,
            'generated_at' => now(), 'by' => auth()->user()->name, 'filter_label' => null, 's' => $scope->load('unit:id,name', 'factors', 'consultations'), 'risks' => $risks,
            'level_labels' => \App\Support\Scoring::levels(), 'inherentLevel' => fn ($r) => $scoring->level($r->inherent_l, $r->inherent_i),
            'pab_types' => config('manrisk.ojk.pab_types'), 'organs' => config('manrisk.ojk.pab_organs'), 'settings' => auth()->user()->organization?->settings ?? [], 'unit_scoped' => auth()->user()->isUnitScoped(),
            'regulation' => \App\Support\Ojk::regulation(auth()->user()->organization)]);
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="kajian-risiko-pab-' . $scope->id . '.pdf"']);
    }

    public function storeFactor(Request $request)
    {
        $this->authorize('create', Scope::class);
        ContextFactor::create($this->factorRules($request));
        return $this->ok('Faktor konteks ditambahkan.');
    }

    public function updateFactor(Request $request, ContextFactor $factor)
    {
        $this->authorize('update', $factor->scope ?? new Scope(['organization_id' => $factor->organization_id]));
        $factor->update($this->factorRules($request));
        return $this->ok('Faktor konteks diperbarui.');
    }

    public function destroyFactor(ContextFactor $factor)
    {
        $this->authorize('delete', $factor->scope ?? new Scope(['organization_id' => $factor->organization_id]));
        $factor->delete();
        return $this->ok('Faktor konteks dihapus.');
    }

    private function factorRules(Request $request): array
    {
        return $request->validate([
            'scope_id' => ['nullable', Rule::exists('scopes', 'id')->where('organization_id', $request->user()->organization_id)],
            'kind' => ['required', Rule::in(['internal', 'external'])],
            'factor' => ['required', 'string', 'max:120'],
            'condition' => ['required', 'string', 'max:2000'],
            'nature' => ['required', Rule::in(['strength', 'weakness', 'opportunity', 'threat'])],
        ]);
    }

    public function storeConsultation(Request $request)
    {
        $this->authorize('create', Scope::class);
        Consultation::create($this->consultationRules($request));
        return $this->ok('Konsultasi disimpan.');
    }

    public function updateConsultation(Request $request, Consultation $consultation)
    {
        $this->authorize('update', $consultation->scope ?? new Scope(['organization_id' => $consultation->organization_id]));
        $consultation->update($this->consultationRules($request));
        return $this->ok('Konsultasi diperbarui.');
    }

    public function destroyConsultation(Consultation $consultation)
    {
        $this->authorize('delete', $consultation->scope ?? new Scope(['organization_id' => $consultation->organization_id]));
        $consultation->delete();
        return $this->ok('Konsultasi dihapus.');
    }

    private function consultationRules(Request $request): array
    {
        return $request->validate([
            'scope_id' => ['nullable', Rule::exists('scopes', 'id')->where('organization_id', $request->user()->organization_id)],
            'title' => ['required', 'string', 'max:255'],
            'held_on' => ['required', 'date'],
            'participants' => ['nullable', 'string', 'max:2000'],
            'decisions' => ['nullable', 'string', 'max:4000'],
            'status' => ['required', Rule::in(['planned', 'done'])],
        ]);
    }
}
