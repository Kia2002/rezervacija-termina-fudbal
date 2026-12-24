<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(User::orderBy('name')->get());
    }

    public function updateRole(UserRoleRequest $request, User $user): JsonResponse|UserResource
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'Ne možeš da promeniš sopstvenu ulogu.'], 409);
        }

        $user->role = $request->enum('role', UserRole::class);
        $user->save();

        return new UserResource($user);
    }
}
