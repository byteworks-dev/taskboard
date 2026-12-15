<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $owner): Project
    {
        $project = Project::create(['name' => 'Testprojekt', 'owner_id' => $owner->id]);
        $project->members()->attach($owner->id, ['role' => 'owner']);

        return $project;
    }

    private function createTask(Project $project, string $title, string $status, int $position): Task
    {
        return Task::create([
            'project_id' => $project->id,
            'title' => $title,
            'status' => $status,
            'position' => $position,
        ]);
    }

    public function test_member_can_create_task_at_end_of_column(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Erste'])
            ->assertCreated()
            ->assertJsonPath('status', 'todo')
            ->assertJsonPath('position', 0);

        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Zweite'])
            ->assertCreated()
            ->assertJsonPath('position', 1);
    }

    public function test_non_member_cannot_access_tasks(): void
    {
        $project = $this->createProject(User::factory()->create());
        $task = $this->createTask($project, 'Geheim', 'todo', 0);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/projects/{$project->id}/tasks")->assertForbidden();
        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'X'])->assertForbidden();
        $this->patchJson("/api/tasks/{$task->id}", ['title' => 'Y'])->assertForbidden();
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
    }

    public function test_task_requires_title_and_valid_status(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", ['status' => 'erfunden'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'status']);
    }

    public function test_assignee_must_be_project_member(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $project = $this->createProject($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/projects/{$project->id}/tasks", [
            'title' => 'Aufgabe',
            'assignee_id' => $outsider->id,
        ])->assertStatus(422)->assertJsonValidationErrors('assignee_id');

        $this->postJson("/api/projects/{$project->id}/tasks", [
            'title' => 'Aufgabe',
            'assignee_id' => $owner->id,
        ])->assertCreated();
    }

    public function test_moving_task_to_other_column_reorders_positions(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        $a = $this->createTask($project, 'A', 'todo', 0);
        $b = $this->createTask($project, 'B', 'todo', 1);
        $c = $this->createTask($project, 'C', 'todo', 2);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$a->id}", ['status' => 'in_progress', 'position' => 0])
            ->assertOk();

        $this->assertSame(['in_progress', 0], [$a->fresh()->status, $a->fresh()->position]);
        $this->assertSame(0, $b->fresh()->position);
        $this->assertSame(1, $c->fresh()->position);
    }

    public function test_moving_task_within_column_reorders_positions(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        $a = $this->createTask($project, 'A', 'todo', 0);
        $b = $this->createTask($project, 'B', 'todo', 1);
        $c = $this->createTask($project, 'C', 'todo', 2);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$c->id}", ['position' => 0])->assertOk();

        $this->assertSame(0, $c->fresh()->position);
        $this->assertSame(1, $a->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);
    }

    public function test_index_can_filter_by_status_and_search(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        $this->createTask($project, 'Login bauen', 'todo', 0);
        $this->createTask($project, 'Design prüfen', 'done', 0);

        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks?status=done")
            ->assertOk()->assertJsonCount(1);

        $this->getJson("/api/projects/{$project->id}/tasks?search=login")
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Login bauen');
    }

    public function test_deleting_task_closes_gap_in_column(): void
    {
        $user = User::factory()->create();
        $project = $this->createProject($user);
        $a = $this->createTask($project, 'A', 'todo', 0);
        $b = $this->createTask($project, 'B', 'todo', 1);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$a->id}")->assertNoContent();

        $this->assertSame(0, $b->fresh()->position);
    }
}
