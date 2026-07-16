<?php

namespace App\Http\Controllers\Api;

use App\Enums\Responsibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTaskAssigneesRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class TaskAssigneeController extends Controller
{
    public function store(AssignTaskAssigneesRequest $request, Task $task): TaskResource
    {
        $task->attachContributors($request->input('user_ids'));
        $task->load(['owner', 'users']);

        return new TaskResource($task);
    }

    public function destroy(Task $task, User $user): JsonResponse
    {
        $this->authorize('assignUsers', $task);

        $assignment = $task->users()->where('users.id', $user->id)->first();

        if (! $assignment) {
            return response()->json([
                'message' => 'User is not assigned to this task.',
            ], 404);
        }

        if ($assignment->pivot->responsibility === Responsibility::Owner->value) {
            return response()->json([
                'message' => 'The task owner cannot be removed from the task.',
            ], 422);
        }

        $task->users()->detach($user->id);
        $task->load(['owner', 'users']);

        return response()->json([
            'message' => 'Assignee removed successfully.',
            'task' => new TaskResource($task),
        ]);
    }
}
