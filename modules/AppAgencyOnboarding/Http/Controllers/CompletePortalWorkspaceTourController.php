<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AppAgencyOnboarding\Support\PortalWorkspaceTour;

class CompletePortalWorkspaceTourController extends Controller
{
    public function __invoke(Request $request, PortalWorkspaceTour $tour): JsonResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 401);

        $tour->markCompleted($user);

        return response()->json(['ok' => true]);
    }
}