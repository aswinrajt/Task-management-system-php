<?php

use App\Enums\Role;
use App\Models\User;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

test('login returns sanctum token', function () {
    $user = createUser();

    $response = postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
});

test('protected routes reject unauthenticated requests', function () {
    getJson('/api/tasks')->assertUnauthorized();
});

test('register creates user with default role', function () {
    $response = postJson('/api/register', [
        'name' => 'New User',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.role', Role::User->value);

    expect(User::where('email', 'new@example.com')->exists())->toBeTrue();
});

test('me returns authenticated user', function () {
    $user = createUser(Role::Head);

    actingAsApi($user);

    getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.role', Role::Head->value);
});
