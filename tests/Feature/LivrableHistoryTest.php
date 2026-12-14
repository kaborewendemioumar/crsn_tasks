<?php

namespace Tests\Feature;

use App\Models\Livrable;
use App\Models\LivrableVersion;
use App\Models\Plan;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LivrableHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_file_and_resubmitted_file_are_kept_and_downloadable(): void
    {
        Notification::fake();
        Storage::fake('public');
        [$manager, $user, $task] = $this->createAssignedTask();

        $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'fichier',
            'fichier' => UploadedFile::fake()->create('ancien.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('livrables.index'));

        $livrable = Livrable::firstOrFail();
        $ancienneVersion = $livrable->versions()->firstOrFail();
        $ancienChemin = 'livrables/'.$ancienneVersion->fichier;

        $this->actingAs($manager)->post(route('livrables.rejeter', $livrable), [
            'commentaire_rejet' => 'Veuillez corriger le document.',
        ]);

        $this->actingAs($user)->put(route('livrables.update', $livrable), [
            'task_id' => $task->id,
            'type_livrable' => 'fichier',
            'fichier' => UploadedFile::fake()->create('corrige.pdf', 25, 'application/pdf'),
        ])->assertRedirect(route('livrables.index'));

        $versions = LivrableVersion::where('livrable_id', $livrable->id)
            ->orderBy('version')
            ->get();

        $this->assertCount(2, $versions);
        $this->assertSame('Rejeté', $versions[0]->statut);
        $this->assertNotNull($versions[0]->date_validation_rejet);
        $this->assertSame('Soumis', $versions[1]->statut);
        $this->assertNull($versions[1]->date_validation_rejet);
        Storage::disk('public')->assertExists($ancienChemin);
        Storage::disk('public')->assertExists('livrables/'.$versions[1]->fichier);

        $this->actingAs($user)
            ->get(route('livrables.history'))
            ->assertOk()
            ->assertSee('Retour à Historique')
            ->assertSee(route('history.index'), false)
            ->assertSee('Date de validation / rejet')
            ->assertSee($versions[0]->date_validation_rejet->format('d/m/Y H:i'))
            ->assertSee('Version 1')
            ->assertSee('Version 2')
            ->assertSee('ancien.pdf')
            ->assertSee('corrige.pdf');

        $this->get(route('livrables.history.download', $versions[0]))->assertOk();
        $this->get(route('livrables.history.download', $versions[1]))->assertOk();
    }

    public function test_comment_versions_can_be_downloaded_as_text_and_are_private_to_their_owner(): void
    {
        Notification::fake();
        [$manager, $user, $task] = $this->createAssignedTask();
        $otherUser = User::factory()->create(['role' => 'utilisateur']);

        $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Compte rendu en commentaire.',
        ])->assertRedirect(route('livrables.index'));

        $version = LivrableVersion::firstOrFail();

        $this->get(route('livrables.history.download', $version))
            ->assertOk()
            ->assertStreamedContent('Compte rendu en commentaire.');

        $this->actingAs($otherUser)
            ->get(route('livrables.history'))
            ->assertOk()
            ->assertSee('Aucun livrable dans');

        $this->get(route('livrables.history.download', $version))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('livrables.history'))
            ->assertOk()
            ->assertSee($user->name);
    }

    public function test_validation_date_is_saved_and_displayed_in_livrable_history(): void
    {
        Notification::fake();
        [$manager, $user, $task] = $this->createAssignedTask();

        $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Livrable à valider.',
        ])->assertRedirect(route('livrables.index'));

        $livrable = Livrable::firstOrFail();
        $this->actingAs($manager)->post(route('livrables.valider', $livrable), [
            'commentaire_validation' => 'Livrable validé.',
        ]);

        $version = $livrable->versions()->firstOrFail()->refresh();
        $this->assertSame('Validé', $version->statut);
        $this->assertNotNull($version->date_validation_rejet);

        $this->get(route('livrables.history'))
            ->assertOk()
            ->assertSee($version->date_validation_rejet->format('d/m/Y H:i'));
    }

    public function test_rejection_date_is_saved_on_the_latest_resubmitted_version(): void
    {
        Notification::fake();
        [$manager, $user, $task] = $this->createAssignedTask();

        $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Première version.',
        ]);
        $livrable = Livrable::firstOrFail();

        $this->actingAs($manager)->post(route('livrables.rejeter', $livrable), [
            'commentaire_rejet' => 'À corriger.',
        ]);
        $this->actingAs($user)->put(route('livrables.update', $livrable), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Version corrigée.',
        ]);
        $this->actingAs($manager)->post(route('livrables.rejeter', $livrable), [
            'commentaire_rejet' => 'Une autre correction est nécessaire.',
        ]);

        $versions = $livrable->versions()->orderBy('version')->get();
        $this->assertCount(2, $versions);
        $this->assertSame(['Rejeté', 'Rejeté'], $versions->pluck('statut')->all());
        $this->assertNotNull($versions[0]->date_validation_rejet);
        $this->assertNotNull($versions[1]->date_validation_rejet);
    }

    private function createAssignedTask(): array
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $user = User::factory()->create(['role' => 'utilisateur']);

        $plan = Plan::create([
            'titre' => 'Plan historique',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-30',
            'statut' => 'En cours',
            'user_id' => $manager->id,
        ]);
        $task = Task::create([
            'plan_id' => $plan->id,
            'titre' => 'Tâche historique',
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
        ]);
        TaskAssignment::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'assigned_by' => $manager->id,
        ]);

        return [$manager, $user, $task];
    }
}
