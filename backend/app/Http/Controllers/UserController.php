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

        $role = $request->enum('role', UserRole::class);

        if ($role === UserRole::Player && $user->sportsCenters()->exists()) {
            return response()->json(['message' => 'Korisnik ima sportske centre i ne može da postane igrač.'], 409);
        }

        $user->role = $role;
        $user->save();

        return new UserResource($user);
    }
}
