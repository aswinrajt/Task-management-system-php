<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->visibleTo($request->user())
            ->with(['owner', 'users'])
            ->latest()
            ->paginate(15);

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $this->authorize('create', Task::class);

        $task = DB::transaction(function () use ($request) {
            $task = Task::create([
                'title' => $request->string('title'),
                'description' => $request->input('description'),
                'status' => $request->input('status'),
                'due_date' => $request->date('due_date'),
                'owner_id' => $request->user()->id,
            ]);

            $task->attachOwner($request->user());

            if ($request->filled('assignee_ids')) {
                $task->attachContributors($request->input('assignee_ids'));
            }

            return $task;
        });

        $task->load(['owner', 'users']);

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        $task->load(['owner', 'users']);

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task->update($request->validated());
        $task->load(['owner', 'users']);

        return new TaskResource($task);
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->forceDelete();

        return response()->json([
            'message' => 'Task deleted successfully.',
        ]);
    }

    public function archived(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::onlyTrashed()
            ->visibleTo($request->user())
            ->with(['owner', 'users'])
            ->latest('deleted_at')
            ->paginate(15);

        return TaskResource::collection($tasks);
    }

    public function archive(Task $task): JsonResponse
    {
        $this->authorize('archive', $task);

        $task->delete();

        return response()->json([
            'message' => 'Task archived successfully.',
        ]);
    }

    public function restore(int $taskId): JsonResponse
    {
        $task = Task::onlyTrashed()->findOrFail($taskId);

        $this->authorize('restore', $task);

        $task->restore();

        $task->load(['owner', 'users']);

        return response()->json([
            'message' => 'Task restored successfully.',
            'task' => new TaskResource($task),
        ]);
    }
}
