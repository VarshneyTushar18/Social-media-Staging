<?php

namespace Modules\AppTeams\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AdminUser\Models\Team;
use Modules\AppTeams\Support\OwnedTeamService;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class DeleteOwnedTeamController
{
    public function __invoke(Request $request, OwnedTeamService $ownedTeams): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'team_id' => ['required', 'integer', 'min:1'],
        ]);

        $team = Team::query()->whereKey((int) $validated['team_id'])->firstOrFail();

        if ($ownedTeams->isDefaultOwnedTeam($team)) {
            return redirect()
                ->back()
                ->with('error', __('You can\'t delete this team.'));
        }

        abort_unless(TeamWorkspaceAccess::userCanDeleteTeam($user, $team), 403);

        $deletedTeamId = (int) $team->id;
        $deletedName = (string) $team->name;

        $ownedTeams->delete($team);

        if ((int) session('portal_team_id', 0) === $deletedTeamId) {
            session()->forget('portal_team_id');

            $nextTeam = Team::query()
                ->where(function ($query) use ($user): void {
                    $query->where('owner_user_id', $user->id)
                        ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
                })
                ->orderByRaw('CASE WHEN owner_user_id = ? THEN 0 ELSE 1 END', [$user->id])
                ->orderBy('name')
                ->first();

            if ($nextTeam) {
                session(['portal_team_id' => (int) $nextTeam->id]);

                return redirect()
                    ->route('portal.teams', ['team' => $nextTeam->id])
                    ->with('team_deleted', $deletedName);
            }
        }

        return redirect()
            ->route('portal.teams')
            ->with('team_deleted', $deletedName);
    }
}