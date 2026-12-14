<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livrable_versions', function (Blueprint $table) {
            $table->dateTime('date_validation_rejet')->nullable()->after('statut');
        });

        DB::table('livrable_versions')
            ->whereIn('statut', ['Validé', 'Rejeté'])
            ->update([
                'date_validation_rejet' => DB::raw('COALESCE(updated_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('livrable_versions', function (Blueprint $table) {
            $table->dropColumn('date_validation_rejet');
        });
    }
};
