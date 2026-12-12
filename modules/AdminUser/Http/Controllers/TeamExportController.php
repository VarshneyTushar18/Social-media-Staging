<?php

namespace Modules\AdminUser\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use Modules\AdminUser\Support\AdminTeamListQuery;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeamExportController extends Controller
{
    public function __invoke(Request $request, AdminTeamListQuery $listQuery): StreamedResponse
    {
        abort_unless($request->user()?->isSuperAdmin() || $request->user()?->hasPermission('admin-user-teams.view'), 403);

        $filters = [
            'search' => $request->string('search')->toString(),
            'agency_id' => $request->string('agency_id')->toString(),
            'owner_id' => $request->string('owner_id')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $agenciesByOwner = $listQuery->agenciesByOwnerNames();
        $agenciesByOwnerModels = $listQuery->agenciesByOwnerModels();
        $teams = $listQuery->allFiltered($filters);

        $filename = 'teams-'.now()->format('Y-m-d-His').'.csv';

        return Response::streamDownload(function () use ($teams, $listQuery, $agenciesByOwner, $agenciesByOwnerModels): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Team',
                'Slug',
                'Agency',
                'Owner',
                'Email',
                'Members',
                'Status',
                'Created',
            ]);

            foreach ($teams as $team) {
                $ownerId = (int) $team->owner_user_id;
                $agency = $ownerId > 0 ? $agenciesByOwnerModels->get($ownerId) : null;
                $status = $listQuery->teamStatus($team, $agency);

                fputcsv($handle, [
                    $team->name,
                    $team->slug,
                    $listQuery->agencyLabelForTeam($team, $agenciesByOwner),
                    $team->owner?->name ?? '',
                    $team->owner?->email ?? '',
                    (int) ($team->members_count ?? 0),
                    $status['label'] ?? '',
                    $team->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}