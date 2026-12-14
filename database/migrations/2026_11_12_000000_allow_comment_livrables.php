<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livrables', function (Blueprint $table) {
            $table->string('type_livrable')->default('fichier');
            $table->string('fichier')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('livrables', function (Blueprint $table) {
            $table->string('fichier')->nullable(false)->change();
            $table->dropColumn('type_livrable');
        });
    }
};
