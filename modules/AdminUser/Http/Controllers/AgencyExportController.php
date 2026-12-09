<?php

namespace Modules\AdminUser\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use Modules\AdminUser\Support\AdminAgencyListQuery;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgencyExportController extends Controller
{
    public function __invoke(Request $request, AdminAgencyListQuery $listQuery): StreamedResponse
    {
        abort_unless($request->user()?->isSuperAdmin() || $request->user()?->hasPermission('admin-agencies.view'), 403);

        $rows = $listQuery->allRows([
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'plan' => $request->string('plan')->toString(),
            'sort' => $request->string('sort', 'id')->toString(),
            'direction' => $request->string('direction', 'desc')->toString(),
        ]);

        $filename = 'agencies-'.now()->format('Y-m-d-His').'.csv';

        return Response::streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Agency',
                'Owner',
                'Email',
                'Status',
                'Plan',
                'Teams',
                'Members',
                'Credits remaining',
                'Last active',
                'Onboarded',
                'Internal',
            ]);

            foreach ($rows as $row) {
                /** @var \Modules\AdminUser\Models\Agency $agency */
                $agency = $row['agency'];
                $owner = $agency->owner;
                fputcsv($handle, [
                    $row['display_name'] ?? $agency->displayName(),
                    $owner?->name ?? '',
                    $owner?->email ?? '',
                    $row['status']['label'] ?? '',
                    $row['plan_details']['name'] ?? '',
                    $row['teams'] ?? 0,
                    $row['members'] ?? 0,
                    $row['credits_remaining'] ?? '',
                    optional($row['last_active'])->format('Y-m-d H:i') ?? '',
                    $agency->onboardedAt()?->format('Y-m-d') ?? '',
                    ($row['is_internal'] ?? false) ? 'yes' : 'no',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}