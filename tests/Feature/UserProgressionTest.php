<?php

namespace Tests\Feature;

use App\Models\Livrable;
use App\Models\Plan;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProgressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_assigned_tasks_and_can_consult_a_tasks_progress(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($user, 4);

        Livrable::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'fichier',
            'fichier' => 'resultat.pdf',
            'statut' => 'Validé',
            'date_soumission' => now(),
        ]);
        Livrable::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'Activité réalisée sans document final.',
            'statut' => 'Validé',
            'date_soumission' => now(),
        ]);
        Livrable::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'type_livrable' => 'commentaire',
            'commentaire' => 'En attente de validation.',
            'statut' => 'Soumis',
            'date_soumission' => now(),
        ]);

        $assignment = TaskAssignment::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('task-assignments.my-progression'))
            ->assertOk()
            ->assertSee($task->titre)
            ->assertSee('Consulter ma progression')
            ->assertSee(route('task-assignments.consulter-my-progression', $assignment), false);

        $this->get(route('task-assignments.my-tasks'))
            ->assertOk()
            ->assertDontSee(route('task-assignments.consulter-my-progression', $assignment), false);

        $this->get(route('task-assignments.consulter-my-progression', $assignment))
            ->assertOk()
            ->assertSee($task->titre)
            ->assertSee('50%')
            ->assertSee('2 / 4 livrables validés')
            ->assertSee('aria-valuenow="50"', false);
    }

    public function test_progress_page_does_not_show_tasks_assigned_to_other_users(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $otherUser = User::factory()->create(['role' => 'utilisateur']);
        $this->createAssignedTask($otherUser, 3, 'Tâche privée');

        $this->actingAs($user)
            ->get(route('task-assignments.my-progression'))
            ->assertOk()
            ->assertSee('Aucune tâche ne vous est affectée')
            ->assertDontSee('Tâche privée');
    }

    public function test_user_cannot_consult_another_users_task_progress(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $otherUser = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createAssignedTask($otherUser, 3, 'Tâche privée');
        $assignment = TaskAssignment::where('user_id', $otherUser->id)
            ->where('task_id', $task->id)
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('task-assignments.consulter-my-progression', $assignment))
            ->assertNotFound();
    }

    private function createAssignedTask(User $user, int $livrablesPrevus, string $titre = 'Activité test'): Task
    {
        $plan = Plan::create([
            'titre' => 'Plan test',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-30',
            'statut' => 'En cours',
            'user_id' => $user->id,
        ]);

        $task = Task::create([
            'plan_id' => $plan->id,
            'titre' => $titre,
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
            'nombre_livrables_prevus' => $livrablesPrevus,
        ]);

        TaskAssignment::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
        ]);

        return $task;
    }
}
