<?php

namespace Modules\AppTeams\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\AdminUser\Models\Team;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class SwitchWorkspaceController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 403);

        $teamId = (int) $request->integer('team');
        $team = Team::query()->find($teamId);
        abort_unless($team && TeamWorkspaceAccess::canAccessTeam($user, $team), 403);

        session(['portal_team_id' => $team->id]);

        $redirect = $request->query('redirect', '');
        $redirect = is_string($redirect) && strlen($redirect) <= 2048 ? $redirect : '';
        $appBaseUrl = rtrim(url('/'), '/');

        if ($redirect !== '' && ($redirect === $appBaseUrl || preg_match('#^'.preg_quote($appBaseUrl, '#').'[/?\#]#', $redirect) === 1)) {
            return redirect()->to($this->normalizeRedirectUrl($redirect, $team->id, $appBaseUrl));
        }

        return redirect()->route('portal.teams', ['team' => $team->id]);
    }

    protected function normalizeRedirectUrl(string $redirect, int $teamId, string $appBaseUrl): string
    {
        if (! str_starts_with($redirect, $appBaseUrl)) {
            return $redirect;
        }

        $relativePath = '/'.ltrim(Str::after($redirect, $appBaseUrl), '/');
        $parts = parse_url($relativePath);
        $path = '/'.ltrim((string) ($parts['path'] ?? '/'), '/');

        parse_str((string) ($parts['query'] ?? ''), $query);

        if ($path === '/portal/teams' || $path === '/v12/stackposts/portal/teams') {
            $query['team'] = $teamId;
            unset($query['conversation']);
        }

        $normalized = $appBaseUrl.$path;
        $queryString = http_build_query($query);

        if ($queryString !== '') {
            $normalized .= '?'.$queryString;
        }

        if (! empty($parts['fragment'])) {
            $normalized .= '#'.$parts['fragment'];
        }

        return $normalized;
    }
}
