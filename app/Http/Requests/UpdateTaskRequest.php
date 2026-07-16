<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::enum(TaskStatus::class)],
            'due_date' => ['sometimes', 'required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Task $task */
            $task = $this->route('task');
            $user = $this->user();

            if ($this->has('due_date') && ! $task->isOwnedBy($user) && ! $user->role->isAdmin()) {
                $validator->errors()->add('due_date', 'Only the task owner can change the due date.');
            }

            if ($this->input('status') === TaskStatus::Completed->value) {
                $dueDate = $this->has('due_date')
                    ? $this->date('due_date')
                    : $task->due_date;

                $canCompleteEarly = $task->isOwnedBy($user) || $user->role->isElevated();

                if ($dueDate->isFuture() && ! $canCompleteEarly) {
                    $validator->errors()->add(
                        'status',
                        'A task cannot be marked as completed before its due date unless you are the owner or have elevated permissions.'
                    );
                }
            }

            if ($this->has('status') && ! $user->can('updateStatus', $task)) {
                $validator->errors()->add('status', 'You are not allowed to update the status of this task.');
            }
        });
    }
}
