<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak tata kelola & pelaporan OJK (POJK 13/POJK.03/2015; POJK 23/POJK.03/2018):
 * - Profil risiko: pembahasan oleh Direksi dan Dewan Komisaris (pilar pengawasan aktif) serta penyampaian kepada OJK.
 * - Kajian Produk dan Aktivitas Baru: tanggal dan nomor pelaporan rencana produk/aktivitas baru kepada OJK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_profiles', function (Blueprint $table) {
            $table->date('board_reviewed_at')->nullable()->after('finalized_at');
            $table->text('board_review_note')->nullable()->after('board_reviewed_at');
            $table->date('reported_at')->nullable()->after('board_review_note');
            $table->string('report_ref', 120)->nullable()->after('reported_at');
        });
        Schema::table('scopes', function (Blueprint $table) {
            $table->date('ojk_reported_at')->nullable()->after('decision_date');
            $table->string('ojk_report_ref', 120)->nullable()->after('ojk_reported_at');
        });
    }

    public function down(): void
    {
        Schema::table('scopes', function (Blueprint $table) {
            $table->dropColumn(['ojk_reported_at', 'ojk_report_ref']);
        });
        Schema::table('risk_profiles', function (Blueprint $table) {
            $table->dropColumn(['board_reviewed_at', 'board_review_note', 'reported_at', 'report_ref']);
        });
    }
};
