<?php

namespace App\Support;

use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Multi kantor (Kantor Pusat dan Kantor Cabang) dalam satu grup BPR/BPRS.
 *
 * Kantor diturunkan dari struktur organisasi: unit bertipe "branch" (Kantor Cabang) beserta seluruh sub-unitnya
 * (mis. Kantor Kas) adalah satu kantor cabang; unit lain milik Kantor Pusat. Pilihan "group" berarti konsolidasi
 * seluruh kantor. Filter kantor selalu diiriskan dengan cakupan unit pengguna, sehingga pengguna cabang hanya
 * melihat kantornya sendiri.
 *
 * Kunci kantor: 'group' (konsolidasi), 'hq' (Kantor Pusat), atau id unit Kantor Cabang (string angka).
 */
class Offices
{
    public const GROUP = 'group';
    public const HQ = 'hq';
    public const SESSION = 'office';

    /** Unit Kantor Cabang terurut sesuai struktur. */
    public static function branches(): Collection
    {
        return OrgUnit::where('type', 'branch')->orderBy('path')->get(['id', 'name', 'code', 'path', 'parent_id', 'active']);
    }

    /** Apakah organisasi memiliki kantor cabang (fitur multi kantor aktif). */
    public static function enabled(): bool
    {
        return OrgUnit::where('type', 'branch')->exists();
    }

    /** Peta kunci kantor → daftar id unit. Kantor Pusat = semua unit di luar subtree kantor cabang. */
    public static function map(): array
    {
        // disimpan per permintaan HTTP (struktur organisasi tidak berubah di tengah satu permintaan)
        $req = app()->runningInConsole() ? null : request();
        if ($req && $req->attributes->has('offices.map')) {
            return $req->attributes->get('offices.map');
        }
        $map = self::build();
        $req?->attributes->set('offices.map', $map);
        return $map;
    }

    private static function build(): array
    {
        $units = OrgUnit::orderBy('path')->get(['id', 'path', 'type']);
        $branchPaths = $units->where('type', 'branch')->filter(fn ($b) => $b->path)->mapWithKeys(fn ($b) => [(string) $b->id => (string) $b->path])->all();
        $map = [self::HQ => []] + array_fill_keys(array_keys($branchPaths), []);
        foreach ($units as $u) {
            // unit milik kantor cabang terdalam yang menjadi induknya; selain itu milik Kantor Pusat
            $owner = self::HQ;
            $depth = -1;
            foreach ($branchPaths as $id => $path) {
                if ($u->path && str_starts_with((string) $u->path, $path) && strlen($path) > $depth) {
                    [$owner, $depth] = [(string) $id, strlen($path)];
                }
            }
            $map[$owner][] = $u->id;
        }
        return $map;
    }

    /** id unit sebuah kantor; null = konsolidasi (tanpa batas). */
    public static function unitIds(?string $key): ?array
    {
        if ($key === null || $key === '' || $key === self::GROUP) {
            return null;
        }
        return self::map()[$key] ?? [0];
    }

    /** Kunci kantor tempat sebuah unit berada. */
    public static function officeOf(?int $unitId, ?array $map = null): string
    {
        if (!$unitId) {
            return self::HQ;
        }
        foreach ($map ?? self::map() as $key => $ids) {
            if ($key !== self::HQ && in_array($unitId, $ids, true)) {
                return (string) $key;
            }
        }
        return self::HQ;
    }

    /**
     * Kantor yang dapat dipilih pengguna: [key, label, short, type, units].
     * Pengguna bercakupan unit hanya mendapat kantor yang beririsan dengan unitnya; konsolidasi hanya tersedia
     * bila pengguna dapat melihat lebih dari satu kantor.
     */
    public static function options(?User $user): array
    {
        $map = self::map();
        $names = OrgUnit::whereIn('id', array_filter(array_keys($map), 'is_numeric'))->pluck('name', 'id');
        $scope = $user?->accessibleUnitIds();
        $offices = [];
        foreach ($map as $key => $ids) {
            if ($key !== self::HQ && !isset($names[(int) $key])) {
                continue;
            }
            if ($scope !== null && !array_intersect($ids, $scope)) {
                continue;
            }
            $offices[] = ['key' => (string) $key, 'label' => $key === self::HQ ? 'Kantor Pusat' : $names[(int) $key], 'type' => $key === self::HQ ? 'hq' : 'branch', 'units' => count($ids)];
        }
        if (count($offices) > 1) {
            array_unshift($offices, ['key' => self::GROUP, 'label' => 'Konsolidasi', 'type' => 'group', 'units' => null]);
        }
        return $offices;
    }

    public static function label(?string $key): string
    {
        if ($key === null || $key === '' || $key === self::GROUP) {
            return 'Konsolidasi (seluruh kantor)';
        }
        if ($key === self::HQ) {
            return 'Kantor Pusat';
        }
        return OrgUnit::whereKey((int) $key)->value('name') ?? "Kantor #{$key}";
    }

    /** Kunci kantor yang valid bagi pengguna, atau null bila tidak valid. */
    public static function normalize(?string $key, ?User $user): ?string
    {
        $keys = array_column(self::options($user), 'key');
        if ($key === null || $key === '') {
            return null;
        }
        return in_array($key, $keys, true) ? $key : null;
    }

    /** Kantor aktif dari sesi (dipilih di header); bawaan konsolidasi atau satu-satunya kantor pengguna. */
    public static function current(?Request $request = null): string
    {
        $request ??= request();
        $user = $request->user();
        $options = self::options($user);
        if (!$options) {
            return self::GROUP;
        }
        $key = $request->hasSession() ? $request->session()->get(self::SESSION) : null;
        $valid = array_column($options, 'key');
        return in_array($key, $valid, true) ? $key : $valid[0];
    }

    /** id unit kantor aktif; null = konsolidasi. */
    public static function currentUnitIds(?Request $request = null): ?array
    {
        return self::unitIds(self::current($request));
    }

    /** KRI mengikuti unit risiko yang dipantaunya; KRI tanpa risiko (rasio tingkat bank) dihitung Kantor Pusat. */
    public static function applyKri(Builder|Relation $query, ?string $key = null): Builder|Relation
    {
        $key ??= self::current();
        $ids = self::unitIds($key);
        if ($ids === null) {
            return $query;
        }
        $risks = \App\Models\Risk::query()->select('id')->whereIn('unit_id', $ids);
        return $query->where(fn ($q) => $q->whereIn('risk_id', $risks)->when($key === self::HQ, fn ($w) => $w->orWhereNull('risk_id')));
    }

    /** Kontrol: unit pemilik di kantor, terkait risiko di kantor, atau tanpa unit (berlaku seluruh bank) untuk Kantor Pusat. */
    public static function applyControl(Builder|Relation $query, ?string $key = null): Builder|Relation
    {
        $key ??= self::current();
        $ids = self::unitIds($key);
        if ($ids === null) {
            return $query;
        }
        return $query->where(fn ($q) => $q->whereIn('unit_id', $ids)->orWhereHas('risks', fn ($r) => $r->whereIn('unit_id', $ids))
            ->when($key === self::HQ, fn ($w) => $w->orWhereNull('unit_id')));
    }

    /** Action plan: unit pelaksana di kantor, atau risikonya milik kantor tersebut. */
    public static function applyPlan(Builder|Relation $query, ?string $key = null): Builder|Relation
    {
        $key ??= self::current();
        $ids = self::unitIds($key);
        if ($ids === null) {
            return $query;
        }
        return $query->where(fn ($q) => $q->whereIn('unit_id', $ids)->orWhereIn('risk_id', \App\Models\Risk::query()->select('id')->whereIn('unit_id', $ids)));
    }

    /** Batasi query ke kantor (bawaan: kantor aktif). $includeUnattached: baris tanpa unit dihitung Kantor Pusat. */
    public static function apply(Builder|Relation $query, ?string $key = null, string $column = 'unit_id', bool $includeUnattached = false): Builder|Relation
    {
        $key ??= self::current();
        $ids = self::unitIds($key);
        if ($ids === null) {
            return $query;
        }
        if ($includeUnattached && $key === self::HQ) {
            return $query->where(fn ($q) => $q->whereIn($column, $ids)->orWhereNull($column));
        }
        return $query->whereIn($column, $ids);
    }
}
