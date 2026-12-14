<?php

namespace Tests\Feature;

use App\Models\Livrable;
use App\Models\Plan;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Notifications\LivrableSubmitted;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class LivrableSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_a_comment_as_a_livrable(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($user);

        $response = $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Activité réalisée sans document final.',
        ]);

        $response->assertRedirect(route('livrables.index'));
        $this->assertDatabaseHas('livrables', [
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'commentaire',
            'fichier' => null,
            'commentaire' => 'Activité réalisée sans document final.',
        ]);

        $livrable = Livrable::firstOrFail();
        $manager = User::findOrFail(TaskAssignment::where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->value('assigned_by'));

        Notification::assertSentTo($manager, LivrableSubmitted::class, function (LivrableSubmitted $notification) use ($livrable, $manager): bool {
            return $notification->livrable->is($livrable)
                && $notification->toMail($manager)->actionUrl === route('livrables.show', $livrable);
        });

        $this->actingAs($user)
            ->get(route('livrables.show', $livrable))
            ->assertOk()
            ->assertSee('Commentaire simple')
            ->assertSee('Activité réalisée sans document final.')
            ->assertDontSee(route('livrables.download', $livrable), false);
    }

    public function test_user_can_submit_a_pdf_livrable(): void
    {
        Notification::fake();
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($user);

        $response = $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'fichier',
            'fichier' => UploadedFile::fake()->create('resultat.pdf', 20, 'application/pdf'),
        ]);

        $response->assertRedirect(route('livrables.index'));
        $livrable = Livrable::firstOrFail();
        $this->assertSame('fichier', $livrable->type_livrable);
        $this->assertNotNull($livrable->fichier);
        Storage::disk('public')->assertExists('livrables/'.$livrable->fichier);
    }

    public function test_admin_who_assigned_a_task_receives_an_email_when_its_user_submits_a_livrable(): void
    {
        Notification::fake();

        $admin = User::factory()->create([
            'role' => 'administrateur',
            'canal_notification' => 'email',
        ]);
        $user = User::factory()->create(['role' => 'utilisateur']);
        $plan = Plan::create([
            'titre' => 'Plan de l’administrateur',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-30',
            'statut' => 'En cours',
            'user_id' => $admin->id,
        ]);
        $task = Task::create([
            'plan_id' => $plan->id,
            'titre' => 'Tâche affectée par l’administrateur',
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
        ]);

        $this->actingAs($admin)
            ->post(route('task-assignments.store'), [
                'task_id' => $task->id,
                'user_id' => $user->id,
                'date_affectation' => '2026-11-01',
                'date_fin_execution' => '2026-11-20',
            ])
            ->assertRedirect(route('task-assignments.index'));

        $assignment = TaskAssignment::where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->firstOrFail();
        $this->assertSame($admin->id, $assignment->assigned_by);

        $this->actingAs($user)
            ->post(route('livrables.store'), [
                'task_id' => $task->id,
                'type_livrable' => 'commentaire',
                'commentaire' => 'Résultat transmis à l’administrateur.',
            ])
            ->assertRedirect(route('livrables.index'))
            ->assertSessionHas('success', 'Livrable soumis avec succès.');

        Notification::assertSentTo($admin, LivrableSubmitted::class, function (LivrableSubmitted $notification) use ($admin): bool {
            return $notification->via($admin) === ['mail']
                && $notification->toMail($admin)->actionUrl === route('livrables.show', $notification->livrable);
        });
    }

    public function test_rejecting_a_livrable_succeeds_when_email_transport_is_unavailable(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $user = User::factory()->create([
            'role' => 'utilisateur',
            'canal_notification' => 'email',
        ]);
        $task = $this->createAssignedTask($user);
        $livrable = Livrable::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Livrable à rejeter.',
            'statut' => 'Soumis',
            'date_soumission' => now(),
        ]);

        $dispatcher = \Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('SMTP unavailable'));
        $this->app->instance(Dispatcher::class, $dispatcher);
        Log::spy();

        $this->actingAs($manager)
            ->from(route('livrables.show', $livrable))
            ->post(route('livrables.rejeter', $livrable), [
                'commentaire_rejet' => 'Correction demandée.',
            ])
            ->assertRedirect(route('livrables.show', $livrable))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('livrables', [
            'id' => $livrable->id,
            'statut' => 'Rejeté',
            'commentaire_rejet' => 'Correction demandée.',
        ]);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_submission_requires_the_content_for_the_selected_livrable_type(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($user);

        $response = $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
        ]);

        $response->assertSessionHasErrors('commentaire');
        $this->assertDatabaseCount('livrables', 0);
    }

    public function test_user_cannot_submit_a_livrable_for_an_unassigned_task(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask(User::factory()->create(['role' => 'utilisateur']));

        $response = $this->actingAs($user)->post(route('livrables.store'), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Commentaire non autorisé.',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('livrables', 0);
    }

    public function test_user_can_resubmit_a_rejected_comment_livrable(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($user);
        $livrable = Livrable::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Commentaire initial.',
            'commentaire_validation' => 'À préciser.',
            'commentaire_rejet' => 'Motif de rejet initial.',
            'statut' => 'Rejeté',
            'date_soumission' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('livrables.edit', $livrable))
            ->assertOk()
            ->assertSee('Resoumettre le livrable');

        $this->put(route('livrables.update', $livrable), [
            'task_id' => $task->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Commentaire corrigé.',
        ])->assertRedirect(route('livrables.index'));

        Notification::assertSentTo(
            User::findOrFail(TaskAssignment::where('task_id', $task->id)
                ->where('user_id', $user->id)
                ->value('assigned_by')),
            LivrableSubmitted::class
        );

        $manager = User::factory()->create(['role' => 'manager']);
        $this->actingAs($manager)
            ->post(route('livrables.valider', $livrable), [
                'commentaire_validation' => 'Livrable corrigé et validé.',
            ]);

        $this->assertDatabaseHas('livrables', [
            'id' => $livrable->id,
            'commentaire' => 'Commentaire corrigé.',
            'statut' => 'Validé',
            'commentaire_validation' => 'Livrable corrigé et validé.',
            'commentaire_rejet' => null,
        ]);

        $this->actingAs($manager)
            ->get(route('livrables.show', $livrable))
            ->assertOk()
            ->assertSee('Livrable corrigé et validé.')
            ->assertDontSee('Motif de rejet initial.');
    }

    private function createAssignedTask(User $user): Task
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $plan = Plan::create([
            'titre' => 'Plan test',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-30',
            'statut' => 'En cours',
            'user_id' => $manager->id,
        ]);

        $task = Task::create([
            'plan_id' => $plan->id,
            'titre' => 'Activité test',
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
        ]);

        TaskAssignment::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'assigned_by' => $manager->id,
        ]);

        return $task;
    }
}
