<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Paginasi server untuk koleksi yang sudah dihitung (mis. status terhitung atau filter cakupan di PHP):
     * hanya satu halaman yang dikirim ke browser, ringkasan/KPI tetap dihitung dari seluruh koleksi.
     */
    protected function paginateCollection(\Illuminate\Support\Collection $items, int $perPage = 25, string $pageName = 'page'): \Illuminate\Pagination\LengthAwarePaginator
    {
        $total = $items->count();
        $last = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, \Illuminate\Pagination\Paginator::resolveCurrentPage($pageName)), $last);
        return (new \Illuminate\Pagination\LengthAwarePaginator($items->forPage($page, $perPage)->values(), $total, $perPage, $page, ['path' => request()->url(), 'pageName' => $pageName]))
            ->withQueryString();
    }

    /** Batasi query ke unit yang boleh diakses pengguna bercakupan unit. */
    protected function scopeUnits(Builder|Relation $query, string $column = 'unit_id', ?Request $request = null): Builder|Relation
    {
        $user = ($request ?? request())->user();
        $ids = $user?->accessibleUnitIds();
        if ($ids !== null) {
            $query->whereIn($column, $ids);
        }
        return $query;
    }

    /**
     * Batasi query ke kantor aktif (Konsolidasi / Kantor Pusat / Kantor Cabang) yang dipilih di header.
     * $includeUnattached: baris tanpa unit (berlaku seluruh bank) ikut tampil di Kantor Pusat.
     */
    protected function scopeOffice(Builder|Relation $query, string $column = 'unit_id', bool $includeUnattached = false): Builder|Relation
    {
        return \App\Support\Offices::apply($query, null, $column, $includeUnattached);
    }

    /** Subquery id risiko di kantor aktif, atau null bila konsolidasi. */
    protected function officeRiskIds()
    {
        $ids = \App\Support\Offices::currentUnitIds();
        return $ids === null ? null : \App\Models\Risk::query()->select('id')->whereIn('unit_id', $ids);
    }

    /** Daftar unit sebagai opsi select (terurut hierarki); $office: hanya unit di kantor aktif. */
    protected function unitOptions(bool $scoped = false, bool $office = false): array
    {
        $ids = $scoped ? request()->user()?->accessibleUnitIds() : null;
        $officeIds = $office ? \App\Support\Offices::currentUnitIds() : null;
        return \App\Models\OrgUnit::orderBy('path')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->when($officeIds !== null, fn ($q) => $q->whereIn('id', $officeIds))->get(['id', 'name', 'code', 'level', 'parent_id'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => str_repeat('— ', $u->level) . $u->name, 'code' => $u->code, 'parent_id' => $u->parent_id])->all();
    }

    protected function userOptions(array $roles = []): array
    {
        return \App\Models\User::where('active', true)->when($roles, fn ($q) => $q->whereIn('role', $roles))
            ->orderBy('name')->get(['id', 'name', 'role', 'unit_id'])->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->roleLabel(), 'unit_id' => $u->unit_id])->all();
    }

    protected function riskOptions(): array
    {
        return $this->scopeUnits(\App\Models\Risk::query())->where('status', '!=', 'closed')->orderBy('code')->get(['id', 'code', 'name', 'unit_id', 'owner_id'])->all();
    }

    protected function ok(string $message)
    {
        return back()->with('success', $message);
    }
}
