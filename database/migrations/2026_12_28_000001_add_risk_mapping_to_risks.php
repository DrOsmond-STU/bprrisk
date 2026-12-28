<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemetaan risiko operasional ala Katalog Risiko BPR/S (German Sparkassenstiftung – Perbarindo DPD Jateng):
 * area pemetaan (16 katalog), grup kegiatan, aktivitas, jenis kejadian (7 kategori Basel) dan jabatan pemilik risiko.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risks', function (Blueprint $t) {
            $t->string('map_area', 4)->nullable()->after('scope_id');
            $t->string('activity_group', 160)->nullable()->after('map_area');
            $t->string('activity', 255)->nullable()->after('activity_group');
            $t->string('event_type', 30)->nullable()->after('activity');
            $t->string('owner_position', 160)->nullable()->after('event_type');
            $t->string('catalog_ref', 60)->nullable()->after('owner_position');
            $t->index(['organization_id', 'map_area']);
            $t->index(['organization_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $t) {
            $t->dropIndex(['organization_id', 'map_area']);
            $t->dropIndex(['organization_id', 'event_type']);
            $t->dropColumn(['map_area', 'activity_group', 'activity', 'event_type', 'owner_position', 'catalog_ref']);
        });
    }
};
