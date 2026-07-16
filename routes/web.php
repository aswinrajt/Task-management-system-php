<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Task Management System API',
    'docs' => url('/api'),
]));
