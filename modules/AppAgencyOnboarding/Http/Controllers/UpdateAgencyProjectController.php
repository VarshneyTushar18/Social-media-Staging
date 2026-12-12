<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use App\Support\NamedEntityInput;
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
            'name' => NamedEntityInput::normalize((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
            'name' => NamedEntityInput::rules(2, 100),
        ], NamedEntityInput::messages('name', __('Project name'), 2, 100), [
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
