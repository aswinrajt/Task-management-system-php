<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskAssigneeController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/users', [UserController::class, 'index']);

    Route::get('/tasks/archived', [TaskController::class, 'archived']);
    Route::post('/tasks/{task}/archive', [TaskController::class, 'archive']);
    Route::post('/tasks/{taskId}/restore', [TaskController::class, 'restore']);
    Route::post('/tasks/{task}/assignees', [TaskAssigneeController::class, 'store']);
    Route::delete('/tasks/{task}/assignees/{user}', [TaskAssigneeController::class, 'destroy']);

    Route::apiResource('tasks', TaskController::class);
});
