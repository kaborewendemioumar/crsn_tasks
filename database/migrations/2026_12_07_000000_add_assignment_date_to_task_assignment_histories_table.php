<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_assignment_histories', function (Blueprint $table) {
            $table->date('assignment_date')->nullable()->after('actor_name');
        });
    }

    public function down(): void
    {
        Schema::table('task_assignment_histories', function (Blueprint $table) {
            $table->dropColumn('assignment_date');
        });
    }
};
