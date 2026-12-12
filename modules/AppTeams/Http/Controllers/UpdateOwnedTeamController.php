<?php

namespace Modules\AppTeams\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AdminUser\Models\Team;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class UpdateOwnedTeamController
{
    public function __invoke(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        $request->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $request->input('name', ''))),
        ]);

        $validated = $request->validate([
            'team_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/\p{L}/u'],
        ], [
            'name.required' => __('Enter a team name.'),
            'name.min' => __('Team name must be at least 2 characters.'),
            'name.max' => __('Team name must be 255 characters or fewer.'),
            'name.regex' => __('Team name must include letters, not only numbers or symbols.'),
        ], [
            'name' => __('team name'),
        ]);

        $team = Team::query()->whereKey((int) $validated['team_id'])->firstOrFail();

        abort_unless(TeamWorkspaceAccess::userCanManageTeamSettings($user, $team), 403);

        $team->forceFill(['name' => $validated['name']])->save();
        $team->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'team' => [
                    'id' => (int) $team->id,
                    'name' => (string) $team->name,
                ],
            ]);
        }

        $previous = (string) url()->previous();

        if ($previous !== '' && str_contains((string) parse_url($previous, PHP_URL_PATH), '/portal')) {
            return redirect()->to($previous)->with('team_renamed', $team->name);
        }

        return redirect()->route('portal.teams', ['team' => $team->id])->with('team_renamed', $team->name);
    }
}