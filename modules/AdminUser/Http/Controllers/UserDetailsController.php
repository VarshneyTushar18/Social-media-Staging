<?php

namespace Modules\AdminUser\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\AdminUser\Models\User;
use Modules\AdminUser\Support\AdminUserDetailResolver;

class UserDetailsController extends Controller
{
    public function show(User $user, AdminUserDetailResolver $resolver): JsonResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        return response()->json($resolver->resolve($user));
    }
}