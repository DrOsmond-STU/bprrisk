<?php

use App\Models\Organization;
use App\Support\Scoring;
use Database\Seeders\CoreSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peralihan dari kerangka Permen BUMN PER-2/MBU/03/2023 ke ketentuan OJK untuk BPR (POJK 13/POJK.03/2015)
 * dan BPR Syariah (POJK 23/POJK.03/2018):
 * - skema level 'bumn' menjadi 'ojk' (5 peringkat yang sama: Low … High);
 * - kode taksonomi BUMN menjadi kode jenis risiko OJK (bumn_code → ojk_code);
 * - Kegiatan Korporasi Signifikan menjadi kajian Produk dan Aktivitas Baru (kind kks → pab, kks_type → pab_type);
 * - Risk Maturity Index (khusus BUMN) dihapus dan diganti penilaian Profil Risiko semesteran
 *   (risiko inheren × kualitas penerapan manajemen risiko per jenis risiko, peringkat komposit);
 * - organisasi yang belum memiliki risiko sama sekali memperoleh taksonomi dan skema kriteria OJK bawaan.
 */
return new class extends Migration
{
    private const UNIT_TYPES = ['deputy' => 'directorate', 'bureau' => 'division', 'subdivision' => 'unit', 'holding' => 'organization', 'subsidiary' => 'branch'];

    public function up(): void
    {
        DB::table('criteria_versions')->where('scheme', 'bumn')->update(['scheme' => 'ojk']);

        Schema::table('risk_categories', fn (Blueprint $t) => $t->renameColumn('bumn_code', 'ojk_code'));

        Schema::table('scopes', fn (Blueprint $t) => $t->renameColumn('kks_type', 'pab_type'));
        DB::table('scopes')->where('kind', 'kks')->update(['kind' => 'pab']);
        // Jenis KKS dan organ BUMN tidak memiliki padanan langsung; kosongkan agar dipilih ulang.
        DB::table('scopes')->where('kind', 'pab')->update(['pab_type' => 'other']);
        DB::table('scopes')->whereIn('decision_organ', ['rups', 'holding'])->update(['decision_organ' => 'dekom']);

        foreach (self::UNIT_TYPES as $old => $new) {
            DB::table('org_units')->where('type', $old)->update(['type' => $new]);
        }

        Schema::dropIfExists('rmi_scores');
        Schema::dropIfExists('rmi_assessments');
        Schema::dropIfExists('rmi_parameters');

        Schema::create('risk_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('semester');             // 1 = posisi akhir Juni, 2 = posisi akhir Desember
            $table->string('bank_type', 10)->default('bpr');     // bpr | bprs (saat penilaian dibuat)
            $table->string('status', 20)->default('draft');      // draft | final
            $table->unsignedTinyInteger('composite_rating')->nullable(); // indikatif (rata-rata tertimbang)
            $table->unsignedTinyInteger('composite_final')->nullable();  // ditetapkan penilai
            $table->text('composite_reason')->nullable();
            $table->string('assessor', 160)->nullable();
            $table->date('assessed_at')->nullable();
            $table->text('conclusion')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'year', 'semester']);
        });

        Schema::create('risk_profile_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_profile_id')->constrained()->cascadeOnDelete();
            $table->string('risk_type', 30);
            $table->boolean('mandatory')->default(true);
            $table->decimal('weight', 6, 2)->default(1);
            $table->unsignedTinyInteger('inherent_rating')->nullable(); // 1–5
            $table->unsignedTinyInteger('kpmr_rating')->nullable();     // 1–5
            $table->unsignedTinyInteger('level')->nullable();           // 1–5 dari matriks
            $table->text('inherent_analysis')->nullable();
            $table->text('kpmr_analysis')->nullable();
            $table->json('register')->nullable(); // ringkasan Risk Register saat penilaian disimpan
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['risk_profile_id', 'risk_type']);
        });

        $this->adoptBaseline();
    }

    /** Organisasi tanpa risiko mendapat taksonomi & skema OJK; pengaturan BUMN dibersihkan di semua organisasi. */
    private function adoptBaseline(): void
    {
        foreach (Organization::all() as $org) {
            $settings = $org->settings ?? [];
            $settings['bank_type'] = ($settings['bank_type'] ?? null) === 'bprs' ? 'bprs' : 'bpr';
            if (isset($settings['committees'])) {
                $settings['committees'] = array_values(array_unique(array_map(fn ($c) => $c === 'risk' ? 'risk_monitoring' : $c, (array) $settings['committees'])));
            }
            unset($settings['risk_intensity'], $settings['entity_type'], $settings['parent_entity']);
            $org->forceFill(['settings' => $settings])->save();

            $hasRisks = DB::table('risks')->where('organization_id', $org->id)->exists();
            if (!$hasRisks) {
                DB::table('loss_events')->where('organization_id', $org->id)->update(['category_id' => null]);
                DB::table('risk_categories')->where('organization_id', $org->id)->update(['parent_id' => null]);
                DB::table('risk_categories')->where('organization_id', $org->id)->delete();
                CoreSeeder::seedOjkTaxonomy($org->fresh());
                DB::table('criteria_versions')->where('organization_id', $org->id)->where('active', true)
                    ->update(['scheme' => 'ojk', 'matrix' => json_encode(Scoring::defaultMatrix('ojk'))]);
            }
            CoreSeeder::ensurePojkPillars($org);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_profile_items');
        Schema::dropIfExists('risk_profiles');
        // Struktur RMI dipulihkan kosong (data penilaian RMI tidak dapat dikembalikan).
        Schema::create('rmi_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('dimension', 30);
            $table->string('code', 20);
            $table->string('name', 255);
            $table->text('guidance')->nullable();
            $table->decimal('weight', 6, 2)->default(1);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'code']);
        });
        Schema::create('rmi_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('type', 20)->default('internal');
            $table->string('assessor', 160)->nullable();
            $table->date('assessed_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->decimal('score', 4, 2)->nullable();
            $table->string('phase', 30)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'year']);
        });
        Schema::create('rmi_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('rmi_assessments')->cascadeOnDelete();
            $table->foreignId('parameter_id')->constrained('rmi_parameters')->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('evidence')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'parameter_id']);
        });
        DB::table('framework_items')->where('group', 'pojk')->delete();
        DB::table('scopes')->where('kind', 'pab')->update(['kind' => 'kks']);
        Schema::table('scopes', fn (Blueprint $t) => $t->renameColumn('pab_type', 'kks_type'));
        Schema::table('risk_categories', fn (Blueprint $t) => $t->renameColumn('ojk_code', 'bumn_code'));
        DB::table('criteria_versions')->where('scheme', 'ojk')->update(['scheme' => 'bumn']);
    }
};
