<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()->role->isElevated(),
            403,
            'Only admin and head users can list users.'
        );

        $users = User::query()
            ->orderBy('name')
            ->paginate(50);

        return UserResource::collection($users);
    }
}
