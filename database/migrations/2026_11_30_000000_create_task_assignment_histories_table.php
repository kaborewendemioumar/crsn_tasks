<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_assignment_histories', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->unsignedBigInteger('task_id')->nullable();
            $table->unsignedBigInteger('previous_task_id')->nullable();
            $table->string('task_title');
            $table->string('previous_task_title')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('previous_user_id')->nullable();
            $table->string('user_name');
            $table->string('previous_user_name')->nullable();
            $table->string('actor_name');
            $table->timestamps();

            $table->index(['user_id', 'previous_user_id']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_assignment_histories');
    }
};
