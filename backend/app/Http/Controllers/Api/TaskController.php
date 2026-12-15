<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $tasks = $project->tasks()
            ->with('assignee:id,name')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('priority'), fn ($q, $v) => $q->where('priority', $v))
            ->when($request->query('assignee_id'), fn ($q, $v) => $q->where('assignee_id', $v))
            ->when($request->query('search'), fn ($q, $v) => $q->whereRaw(
                'LOWER(title) LIKE ?',
                ['%' . mb_strtolower($v) . '%']
            ))
            ->orderBy('status')
            ->orderBy('position')
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $data = $request->validate($this->rules($project));

        $status = $data['status'] ?? 'todo';
        $data['status'] = $status;
        $data['position'] = $project->tasks()->where('status', $status)->count();

        $task = $project->tasks()->create($data);

        return response()->json($task->load('assignee:id,name'), 201);
    }

    public function show(Task $task): JsonResponse
    {
        Gate::authorize('view', $task->project);

        return response()->json(
            $task->load(['assignee:id,name', 'comments.user:id,name'])
        );
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task->project);

        $data = $request->validate($this->rules($task->project, partial: true));

        DB::transaction(function () use ($task, $data) {
            $newStatus = $data['status'] ?? $task->status;
            $moved = array_key_exists('position', $data) || $newStatus !== $task->status;

            if ($moved) {
                // 1. Lücke in der alten Spalte schließen
                Task::where('project_id', $task->project_id)
                    ->where('status', $task->status)
                    ->where('position', '>', $task->position)
                    ->decrement('position');

                // 2. Zielposition bestimmen (ohne die verschobene Aufgabe selbst)
                $count = Task::where('project_id', $task->project_id)
                    ->where('status', $newStatus)
                    ->where('id', '!=', $task->id)
                    ->count();

                $newPosition = min(max($data['position'] ?? $count, 0), $count);

                // 3. Platz in der Zielspalte schaffen
                Task::where('project_id', $task->project_id)
                    ->where('status', $newStatus)
                    ->where('id', '!=', $task->id)
                    ->where('position', '>=', $newPosition)
                    ->increment('position');

                $data['status'] = $newStatus;
                $data['position'] = $newPosition;
            }

            $task->update($data);
        });

        return response()->json($task->fresh()->load('assignee:id,name'));
    }

    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('view', $task->project);

        DB::transaction(function () use ($task) {
            Task::where('project_id', $task->project_id)
                ->where('status', $task->status)
                ->where('position', '>', $task->position)
                ->decrement('position');

            $task->delete();
        });

        return response()->json(null, 204);
    }

    private function rules(Project $project, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'assignee_id' => [
                'nullable',
                Rule::exists('project_user', 'user_id')->where('project_id', $project->id),
            ],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
