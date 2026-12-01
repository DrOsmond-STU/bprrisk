<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use App\Support\Ojk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penilaian Profil Risiko BPR/BPRS per semester (posisi akhir Juni dan akhir Desember) sesuai POJK 13/POJK.03/2015
 * dan POJK 23/POJK.03/2018: setiap jenis risiko dinilai risiko inheren dan kualitas penerapan manajemen risikonya
 * (KPMR), tingkat risiko ditetapkan dengan matriks, lalu peringkat komposit ditetapkan dengan judgement.
 */
class RiskProfile extends Model
{
    use BelongsToOrganization, Auditable;

    // status, peringkat komposit indikatif, pembuat, dan finalisasi hanya diisi server lewat forceFill
    protected $fillable = ['year', 'semester', 'assessor', 'assessed_at', 'conclusion', 'composite_final', 'composite_reason'];

    protected $casts = ['assessed_at' => 'date', 'finalized_at' => 'datetime', 'board_reviewed_at' => 'date', 'reported_at' => 'date', 'composite_rating' => 'integer', 'composite_final' => 'integer', 'year' => 'integer', 'semester' => 'integer'];

    public const SEMESTERS = [1 => 'Semester I (posisi akhir Juni)', 2 => 'Semester II (posisi akhir Desember)'];

    public function items(): HasMany
    {
        return $this->hasMany(RiskProfileItem::class)->orderBy('sort');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        return 'Profil Risiko ' . ($this->semester === 1 ? 'Juni' : 'Desember') . ' ' . $this->year;
    }

    /** Hitung ulang tingkat risiko setiap item dan peringkat komposit indikatif. */
    public function recompute(): void
    {
        foreach ($this->items as $item) {
            $item->level = Ojk::level($item->inherent_rating, $item->kpmr_rating);
            if ($item->isDirty('level')) {
                $item->save();
            }
        }
        $this->forceFill(['composite_rating' => Ojk::composite($this->items)])->save();
    }

    /** Peringkat komposit yang berlaku: hasil penetapan penilai, selain itu hasil perhitungan indikatif. */
    public function composite(): ?int
    {
        return $this->composite_final ?: $this->composite_rating;
    }
}
