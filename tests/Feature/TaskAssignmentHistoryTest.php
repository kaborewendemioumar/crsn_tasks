<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\TaskAssignmentHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TaskAssignmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_page_links_to_both_history_views(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($manager)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee('Historique de livrables')
            ->assertSee(route('livrables.history'), false)
            ->assertSee('Historique des affectations')
            ->assertSee(route('task-assignments.history'), false);
    }

    public function test_assignment_creation_reassignment_and_removal_are_preserved_in_history(): void
    {
        Notification::fake();

        $manager = User::factory()->create(['role' => 'manager']);
        $firstUser = User::factory()->create(['role' => 'utilisateur']);
        $secondUser = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createTask($manager, 'Tâche suivie');

        $this->actingAs($manager)
            ->post(route('task-assignments.store'), [
                'task_id' => $task->id,
                'user_id' => $firstUser->id,
                'date_affectation' => '2026-11-30',
                'date_fin_execution' => '2026-12-10',
            ])
            ->assertRedirect(route('task-assignments.index'));

        $assignment = TaskAssignment::firstOrFail();

        $this->put(route('task-assignments.update', $assignment), [
            'task_id' => $task->id,
            'user_id' => $secondUser->id,
            'date_affectation' => '2026-11-30',
            'date_fin_execution' => '2026-12-10',
        ])->assertRedirect(route('task-assignments.index'));

        $this->delete(route('task-assignments.destroy', $assignment))
            ->assertRedirect(route('task-assignments.index'));

        $this->assertSame(
            [
                TaskAssignmentHistory::EVENT_ASSIGNED,
                TaskAssignmentHistory::EVENT_REASSIGNED,
                TaskAssignmentHistory::EVENT_REMOVED,
            ],
            TaskAssignmentHistory::orderBy('id')->pluck('event_type')->all()
        );

        $this->get(route('task-assignments.history'))
            ->assertOk()
            ->assertSee($task->titre)
            ->assertSee($firstUser->name.' → '.$secondUser->name)
            ->assertSee($manager->name)
            ->assertSee('Date de fin d’exécution')
            ->assertSee('10/12/2026')
            ->assertDontSee('Réattribuée')
            ->assertDontSee('Date de l’événement');
    }

    public function test_reassignment_numbers_and_dates_advance_after_an_assignment_is_removed(): void
    {
        Notification::fake();

        $manager = User::factory()->create(['role' => 'manager']);
        $firstUser = User::factory()->create(['role' => 'utilisateur']);
        $secondUser = User::factory()->create(['role' => 'utilisateur']);
        $task = $this->createTask($manager, 'Tâche réattribuée');

        $this->actingAs($manager)
            ->post(route('task-assignments.store'), [
                'task_id' => $task->id,
                'user_id' => $firstUser->id,
                'date_affectation' => '2026-11-30',
                'date_fin_execution' => '2026-12-10',
            ])
            ->assertRedirect(route('task-assignments.index'));

        $this->delete(route('task-assignments.destroy', TaskAssignment::firstOrFail()))
            ->assertRedirect(route('task-assignments.index'));

        $this->post(route('task-assignments.store'), [
            'task_id' => $task->id,
            'user_id' => $secondUser->id,
            'date_affectation' => '2026-12-02',
            'date_fin_execution' => '2026-12-15',
        ])->assertRedirect(route('task-assignments.index'));

        $this->get(route('task-assignments.history'))
            ->assertOk()
            ->assertSee('Affectation 1')
            ->assertSee('Affectation 2')
            ->assertSee('30/11/2026')
            ->assertSee('02/12/2026')
            ->assertSee('10/12/2026')
            ->assertSee('15/12/2026')
            ->assertDontSee('Date de l’événement');
    }

    public function test_user_sees_only_assignment_history_involving_them(): void
    {
        $user = User::factory()->create(['role' => 'utilisateur']);
        $otherUser = User::factory()->create(['role' => 'utilisateur']);

        TaskAssignmentHistory::create([
            'event_type' => TaskAssignmentHistory::EVENT_REASSIGNED,
            'task_title' => 'Ma tâche',
            'previous_task_title' => 'Ma tâche',
            'user_id' => $otherUser->id,
            'previous_user_id' => $user->id,
            'user_name' => $otherUser->name,
            'previous_user_name' => $user->name,
            'actor_name' => 'Responsable',
        ]);
        TaskAssignmentHistory::create([
            'event_type' => TaskAssignmentHistory::EVENT_ASSIGNED,
            'task_title' => 'Tâche d’un autre',
            'user_id' => $otherUser->id,
            'user_name' => $otherUser->name,
            'actor_name' => 'Responsable',
        ]);

        $this->actingAs($user)
            ->get(route('task-assignments.history'))
            ->assertOk()
            ->assertSee('Ma tâche')
            ->assertDontSee('Tâche d’un autre');
    }

    private function createTask(User $manager, string $title): Task
    {
        $plan = Plan::create([
            'titre' => 'Plan historique',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-12-31',
            'statut' => 'En cours',
            'user_id' => $manager->id,
        ]);

        return Task::create([
            'plan_id' => $plan->id,
            'titre' => $title,
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
        ]);
    }
}
