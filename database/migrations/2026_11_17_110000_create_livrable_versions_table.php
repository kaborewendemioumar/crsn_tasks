<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livrable_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livrable_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('type_livrable');
            $table->string('fichier')->nullable();
            $table->longText('commentaire')->nullable();
            $table->string('statut');
            $table->text('commentaire_validation')->nullable();
            $table->text('commentaire_rejet')->nullable();
            $table->dateTime('date_soumission')->nullable();
            $table->timestamps();

            $table->unique(['livrable_id', 'version']);
        });

        DB::table('livrables')
            ->select([
                'id',
                'type_livrable',
                'fichier',
                'commentaire',
                'statut',
                'commentaire_validation',
                'commentaire_rejet',
                'date_soumission',
                'created_at',
                'updated_at',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($livrables): void {
                foreach ($livrables as $livrable) {
                    DB::table('livrable_versions')->insert([
                        'livrable_id' => $livrable->id,
                        'version' => 1,
                        'type_livrable' => $livrable->type_livrable ?? 'fichier',
                        'fichier' => $livrable->fichier,
                        'commentaire' => $livrable->commentaire,
                        'statut' => $livrable->statut,
                        'commentaire_validation' => $livrable->commentaire_validation,
                        'commentaire_rejet' => $livrable->commentaire_rejet,
                        'date_soumission' => $livrable->date_soumission,
                        'created_at' => $livrable->created_at ?? now(),
                        'updated_at' => $livrable->updated_at ?? now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('livrable_versions');
    }
};
