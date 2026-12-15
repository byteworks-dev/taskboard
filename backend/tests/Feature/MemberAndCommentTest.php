<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberAndCommentTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $owner): Project
    {
        $project = Project::create(['name' => 'Testprojekt', 'owner_id' => $owner->id]);
        $project->members()->attach($owner->id, ['role' => 'owner']);

        return $project;
    }

    public function test_owner_can_invite_member_by_email(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $project = $this->createProject($owner);

        Sanctum::actingAs($owner);

        $this->postJson("/api/projects/{$project->id}/members", ['email' => $invitee->email])
            ->assertCreated()
            ->assertJsonPath('id', $invitee->id);

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $invitee->id,
            'role' => 'member',
        ]);
    }

    public function test_cannot_invite_same_user_twice(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);

        Sanctum::actingAs($owner);

        $this->postJson("/api/projects/{$project->id}/members", ['email' => $owner->email])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_invite_fails_for_unknown_email(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);

        Sanctum::actingAs($owner);

        $this->postJson("/api/projects/{$project->id}/members", ['email' => 'niemand@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_member_cannot_invite_others(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->createProject($owner);
        $project->members()->attach($member->id, ['role' => 'member']);

        Sanctum::actingAs($member);

        $this->postJson("/api/projects/{$project->id}/members", ['email' => $other->email])
            ->assertForbidden();
    }

    public function test_removing_member_unassigns_their_tasks(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->createProject($owner);
        $project->members()->attach($member->id, ['role' => 'member']);
        $task = Task::create([
            'project_id' => $project->id,
            'title' => 'Aufgabe',
            'assignee_id' => $member->id,
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/projects/{$project->id}/members/{$member->id}")->assertNoContent();

        $this->assertDatabaseMissing('project_user', ['user_id' => $member->id]);
        $this->assertNull($task->fresh()->assignee_id);
    }

    public function test_owner_cannot_be_removed(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/projects/{$project->id}/members/{$owner->id}")
            ->assertStatus(422);
    }

    public function test_member_can_comment_on_task(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Aufgabe']);

        Sanctum::actingAs($owner);

        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Sieht gut aus'])
            ->assertCreated()
            ->assertJsonPath('user.id', $owner->id);
    }

    public function test_non_member_cannot_comment(): void
    {
        $project = $this->createProject(User::factory()->create());
        $task = Task::create(['project_id' => $project->id, 'title' => 'Aufgabe']);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Hallo'])
            ->assertForbidden();
    }

    public function test_comment_requires_body(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Aufgabe']);

        Sanctum::actingAs($owner);

        $this->postJson("/api/tasks/{$task->id}/comments", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('body');
    }

    public function test_author_and_owner_can_delete_comment_but_others_cannot(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $bystander = User::factory()->create();
        $project = $this->createProject($owner);
        $project->members()->attach([
            $author->id => ['role' => 'member'],
            $bystander->id => ['role' => 'member'],
        ]);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Aufgabe']);

        $first = $task->comments()->create(['user_id' => $author->id, 'body' => 'Eins']);
        $second = $task->comments()->create(['user_id' => $author->id, 'body' => 'Zwei']);

        Sanctum::actingAs($bystander);
        $this->deleteJson("/api/comments/{$first->id}")->assertForbidden();

        Sanctum::actingAs($author);
        $this->deleteJson("/api/comments/{$first->id}")->assertNoContent();

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/comments/{$second->id}")->assertNoContent();

        $this->assertDatabaseCount('comments', 0);
    }
}
