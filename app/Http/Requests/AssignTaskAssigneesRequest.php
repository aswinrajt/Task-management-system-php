<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignTaskAssigneesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignUsers', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
