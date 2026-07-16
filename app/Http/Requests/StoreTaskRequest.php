<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'due_date' => ['required', 'date'],
        ];

        if ($this->user()?->role?->isElevated()) {
            $rules['assignee_ids'] = ['nullable', 'array'];
            $rules['assignee_ids.*'] = ['integer', 'exists:users,id'];
        }

        return $rules;
    }
}
