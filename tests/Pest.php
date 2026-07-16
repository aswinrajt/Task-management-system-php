<?php

use App\Enums\Responsibility;
use App\Enums\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function createUser(Role $role = Role::User): User
{
    return User::factory()->create([
        'role' => $role,
    ]);
}

function actingAsApi(User $user): void
{
    Sanctum::actingAs($user);
}

function createTaskFor(User $owner, array $attributes = []): Task
{
    $task = Task::factory()->create(array_merge([
        'owner_id' => $owner->id,
    ], $attributes));

    $task->attachOwner($owner);

    return $task;
}

function assignContributor(Task $task, User $user): void
{
    $task->users()->syncWithoutDetaching([
        $user->id => ['responsibility' => Responsibility::Contributor->value],
    ]);
}
