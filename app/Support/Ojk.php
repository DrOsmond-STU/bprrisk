<?php

namespace App\Support;

use App\Models\Organization;

/**
 * Aturan manajemen risiko OJK untuk BPR (POJK 13/POJK.03/2015) dan BPR Syariah (POJK 23/POJK.03/2018).
 * Satu-satunya tempat yang menentukan jenis bank, jenis risiko yang wajib dikelola, dan penetapan tingkat risiko
 * profil risiko (inheren × KPMR).
 */
class Ojk
{
    public static function bankType(?Organization $org): string
    {
        $t = $org?->settings['bank_type'] ?? null;
        return isset(config('manrisk.ojk.bank_types')[$t]) ? $t : 'bpr';
    }

    /** ['code' => 'POJK ...', 'title' => '...'] untuk jenis bank organisasi. */
    public static function regulation(?Organization $org): array
    {
        return config('manrisk.ojk.regulations')[self::bankType($org)];
    }

    /** Modal inti mencapai ambang penerapan penuh (SKMR, Komite Manajemen Risiko, seluruh jenis risiko). */
    public static function isLarge(?Organization $org): bool
    {
        $modal = (float) ($org?->settings['modal_inti'] ?? 0);
        return $modal >= (float) config('manrisk.ojk.modal_inti_threshold');
    }

    /** Jenis risiko yang berlaku bagi jenis bank organisasi, dengan penanda wajib saat ini. */
    public static function riskTypes(?Organization $org): array
    {
        $type = self::bankType($org);
        $large = self::isLarge($org);
        $out = [];
        foreach (config('manrisk.ojk.risk_types') as $key => $rt) {
            if (in_array($type, $rt['applies'], true)) {
                $out[$key] = $rt + ['key' => $key, 'mandatory' => $rt['phase'] === 'all' || $large];
            }
        }
        return $out;
    }

    /** Tingkat risiko (1–5) dari peringkat inheren dan KPMR menurut matriks yang berlaku. */
    public static function level(?int $inherent, ?int $kpmr): ?int
    {
        if (!$inherent || !$kpmr) {
            return null;
        }
        return config('manrisk.ojk.level_matrix')[max(1, min(5, $inherent))][max(1, min(5, $kpmr))] ?? null;
    }

    /** Peringkat komposit indikatif: rata-rata tertimbang tingkat risiko, dibulatkan ke peringkat terdekat. */
    public static function composite(iterable $items): ?int
    {
        $sum = 0.0;
        $w = 0.0;
        foreach ($items as $it) {
            $lv = is_array($it) ? ($it['level'] ?? null) : $it->level;
            $wt = (float) (is_array($it) ? ($it['weight'] ?? 1) : $it->weight);
            if ($lv && $wt > 0) {
                $sum += $lv * $wt;
                $w += $wt;
            }
        }
        return $w > 0 ? (int) max(1, min(5, round($sum / $w))) : null;
    }

    /** Kunci skema level Scoring yang setara dengan peringkat 1–5. */
    public const RATING_LEVEL = [1 => 'low', 2 => 'low_medium', 3 => 'medium', 4 => 'high', 5 => 'very_high'];
}
