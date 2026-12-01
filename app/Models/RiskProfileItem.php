<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penilaian satu jenis risiko dalam profil risiko: peringkat inheren, KPMR, dan tingkat risiko (1–5). */
class RiskProfileItem extends Model
{
    protected $fillable = ['risk_profile_id', 'risk_type', 'mandatory', 'weight', 'inherent_rating', 'kpmr_rating', 'level', 'inherent_analysis', 'kpmr_analysis', 'register', 'sort'];

    protected $casts = ['mandatory' => 'boolean', 'weight' => 'float', 'inherent_rating' => 'integer', 'kpmr_rating' => 'integer', 'level' => 'integer', 'register' => 'array'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(RiskProfile::class, 'risk_profile_id');
    }
}
