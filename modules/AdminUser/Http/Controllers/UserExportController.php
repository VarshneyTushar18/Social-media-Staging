<?php

namespace Modules\AdminUser\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;
use Modules\AdminUser\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isSuperAdmin() || $request->user()?->hasPermission('admin-users.view'), 403);

        $users = $this->filteredUsers($request);

        $filename = 'admin-users-'.now()->format('Y-m-d-His').'.csv';

        return Response::streamDownload(function () use ($users): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Name',
                'Username',
                'Email',
                'Role',
                'Plan',
                'Plan expires',
                'Locale',
                'Review status',
                'Created',
            ]);

            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->name,
                    $user->username,
                    $user->email ?? '',
                    $user->role?->name ?? '',
                    $user->plan?->name ?? '',
                    $user->plan_expires_at?->format('Y-m-d') ?? '',
                    $user->locale ?? '',
                    $user->needsAdminReview() ? 'Needs review' : 'Ready',
                    $user->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    protected function filteredUsers(Request $request): Collection
    {
        $q = trim($request->string('q')->toString());
        $status = $request->string('status', 'all')->toString();
        $sort = $request->string('sort', 'created')->toString();
        $direction = $request->string('direction', 'desc')->toString();

        $sortMap = [
            'user' => 'name',
            'access' => 'role_id',
            'plan' => 'plan_id',
            'contact' => 'email',
            'created' => 'created_at',
        ];

        $sortColumn = $sortMap[$sort] ?? $sortMap['created'];
        $sortDirection = $direction === 'asc' ? 'asc' : 'desc';

        $query = User::query()
            ->with(['role', 'plan']);

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q): void {
                $builder
                    ->where('name', 'like', '%'.$q.'%')
                    ->orWhere('username', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        if ($status === 'ready') {
            $query->adminUserReady();
        } elseif ($status === 'review') {
            $query->adminUserNeedsReview();
        }

        return $query
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc')
            ->get([
                'id',
                'name',
                'username',
                'email',
                'locale',
                'role_id',
                'is_super_admin',
                'plan_id',
                'plan_expires_at',
                'created_at',
            ]);
    }
}