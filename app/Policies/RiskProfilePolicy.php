<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Profil risiko disusun fungsi manajemen risiko (SKMR / Pejabat Eksekutif MR) dan dapat dibaca Direksi, Dewan
 * Komisaris/DPS, dan auditor intern. Pengguna bercakupan unit tidak melihatnya karena memuat data seluruh bank.
 */
class RiskProfilePolicy extends BasePolicy
{
    protected array $writers = ['super_admin', 'risk_admin', 'risk_manager'];
    protected array $deleters = ['super_admin', 'risk_admin'];
    protected ?string $unitColumn = null;

    public function viewAny(User $user): bool
    {
        return !$user->isUnitScoped();
    }

    public function view(User $user, Model $model): bool
    {
        return !$user->isUnitScoped() && $this->inScope($user, $model);
    }
}
