<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        if ($project->members()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Dieser Nutzer ist bereits Mitglied.'],
            ]);
        }

        $project->members()->attach($user->id, ['role' => 'member']);

        return response()->json($user->only(['id', 'name', 'email']), 201);
    }

    public function destroy(Project $project, User $user): JsonResponse
    {
        Gate::authorize('update', $project);

        if ($user->id === $project->owner_id) {
            throw ValidationException::withMessages([
                'user' => ['Der Owner kann nicht entfernt werden.'],
            ]);
        }

        abort_unless($project->members()->whereKey($user->id)->exists(), 404);

        DB::transaction(function () use ($project, $user) {
            Task::where('project_id', $project->id)
                ->where('assignee_id', $user->id)
                ->update(['assignee_id' => null]);

            $project->members()->detach($user->id);
        });

        return response()->json(null, 204);
    }
}
