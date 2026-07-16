<?php

use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\Task;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

test('user cannot view task they are not associated with', function () {
    $owner = createUser();
    $stranger = createUser();
    $task = createTaskFor($owner);

    actingAsApi($stranger);

    getJson("/api/tasks/{$task->id}")->assertForbidden();
});

test('assigned user can view task', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner);
    assignContributor($task, $contributor);

    actingAsApi($contributor);

    getJson("/api/tasks/{$task->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $task->id);
});

test('head can assign users to own task', function () {
    $head = createUser(Role::Head);
    $contributor = createUser();
    $task = createTaskFor($head);

    actingAsApi($head);

    $response = postJson("/api/tasks/{$task->id}/assignees", [
        'user_ids' => [$contributor->id],
    ]);

    $response->assertOk();

    $assigneeIds = collect($response->json('data.assignees'))->pluck('id');

    expect($assigneeIds)->toContain($contributor->id);
});

test('regular user cannot assign users to task', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner);

    actingAsApi($owner);

    postJson("/api/tasks/{$task->id}/assignees", [
        'user_ids' => [$contributor->id],
    ])->assertForbidden();
});

test('assigned user can update status on assigned task', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner, ['due_date' => now()->subDay()->toDateString()]);
    assignContributor($task, $contributor);

    actingAsApi($contributor);

    patchJson("/api/tasks/{$task->id}", [
        'status' => TaskStatus::Completed->value,
    ])
        ->assertOk()
        ->assertJsonPath('data.status', TaskStatus::Completed->value);
});

test('contributor cannot complete task before due date', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner, ['due_date' => now()->addWeek()->toDateString()]);
    assignContributor($task, $contributor);

    actingAsApi($contributor);

    patchJson("/api/tasks/{$task->id}", [
        'status' => TaskStatus::Completed->value,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

test('owner can complete task before due date', function () {
    $owner = createUser();
    $task = createTaskFor($owner, ['due_date' => now()->addWeek()->toDateString()]);

    actingAsApi($owner);

    patchJson("/api/tasks/{$task->id}", [
        'status' => TaskStatus::Completed->value,
    ])
        ->assertOk()
        ->assertJsonPath('data.status', TaskStatus::Completed->value);
});

test('contributor cannot change due date', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner);
    assignContributor($task, $contributor);

    actingAsApi($contributor);

    patchJson("/api/tasks/{$task->id}", [
        'due_date' => now()->addMonth()->toDateString(),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['due_date']);
});

test('task cannot be deleted when multiple assignees exist', function () {
    $owner = createUser();
    $contributor = createUser();
    $task = createTaskFor($owner);
    assignContributor($task, $contributor);

    actingAsApi($owner);

    deleteJson("/api/tasks/{$task->id}")->assertForbidden();
});

test('owner can delete task with only owner assigned', function () {
    $owner = createUser();
    $task = createTaskFor($owner);

    actingAsApi($owner);

    deleteJson("/api/tasks/{$task->id}")->assertOk();

    expect(Task::withTrashed()->find($task->id))->toBeNull();
});

test('archived tasks are hidden from default listing', function () {
    $owner = createUser();
    $task = createTaskFor($owner);

    actingAsApi($owner);

    postJson("/api/tasks/{$task->id}/archive")->assertOk();

    getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('archived tasks can be listed and restored', function () {
    $owner = createUser();
    $task = createTaskFor($owner);

    actingAsApi($owner);

    postJson("/api/tasks/{$task->id}/archive")->assertOk();

    getJson('/api/tasks/archived')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    postJson("/api/tasks/{$task->id}/restore")->assertOk();

    getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('admin can list users', function () {
    createUser();
    $admin = createUser(Role::Admin);

    actingAsApi($admin);

    getJson('/api/users')->assertOk();
});

test('regular user cannot list users', function () {
    $user = createUser();

    actingAsApi($user);

    getJson('/api/users')->assertForbidden();
});
