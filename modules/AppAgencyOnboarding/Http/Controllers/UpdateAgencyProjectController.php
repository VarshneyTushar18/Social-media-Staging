<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;

class UpdateAgencyProjectController
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ! $user->isTeamProvisionedMember() && $onboarding->isComplete($user), 403);

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/\p{L}/u'],
        ], [
            'name.min' => __('Project name must be at least 2 characters.'),
            'name.max' => __('Project name must be 100 characters or fewer.'),
            'name.regex' => __('Project name must include letters, not only numbers or symbols.'),
        ], [
            'name' => __('project name'),
        ]);

        $project = AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereKey((int) $validated['project_id'])
            ->firstOrFail();

        $project->forceFill(['name' => $validated['name']])->save();
        $project->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'project' => [
                    'id' => (int) $project->id,
                    'name' => (string) $project->name,
                    'initial_letter' => $project->initialLetter(),
                ],
            ]);
        }

        $previous = (string) url()->previous();
        $previousPath = (string) parse_url($previous, PHP_URL_PATH);

        if ($previous !== '' && str_contains($previousPath, '/portal')) {
            return redirect()->to($previous)->with('project_renamed', $project->name);
        }

        return redirect()->to($onboarding->portalHomeRedirectPath($user->fresh()))
            ->with('project_renamed', $project->name);
    }
}