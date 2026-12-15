<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $owner): Project
    {
        $project = Project::create(['name' => 'Testprojekt', 'owner_id' => $owner->id]);
        $project->members()->attach($owner->id, ['role' => 'owner']);

        return $project;
    }

    public function test_guest_cannot_access_projects(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
    }

    public function test_user_can_create_project_and_becomes_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/projects', ['name' => 'Neues Projekt'])
            ->assertCreated()
            ->assertJsonPath('name', 'Neues Projekt')
            ->assertJsonPath('owner_id', $user->id);

        $this->assertDatabaseHas('project_user', [
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_project_requires_a_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projects', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_index_returns_only_own_projects(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->createProject($user);
        $this->createProject($other);

        Sanctum::actingAs($user);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_non_member_cannot_view_project(): void
    {
        $project = $this->createProject(User::factory()->create());

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_member_can_view_but_not_update_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->createProject($owner);
        $project->members()->attach($member->id, ['role' => 'member']);

        Sanctum::actingAs($member);

        $this->getJson("/api/projects/{$project->id}")->assertOk();
        $this->patchJson("/api/projects/{$project->id}", ['name' => 'Neu'])->assertForbidden();
    }

    public function test_owner_can_update_project(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);

        Sanctum::actingAs($owner);

        $this->patchJson("/api/projects/{$project->id}", ['name' => 'Umbenannt'])
            ->assertOk()
            ->assertJsonPath('name', 'Umbenannt');
    }

    public function test_only_owner_can_delete_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->createProject($owner);
        $project->members()->attach($member->id, ['role' => 'member']);

        Sanctum::actingAs($member);
        $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/projects/{$project->id}")->assertNoContent();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }
}
