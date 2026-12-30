<?php

namespace App\Livewire\Portal;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Workspace dashboard')]
class Dashboard extends Component
{
    /**
     * @param  array<int, string>  $itemIds
     */
    public function saveLayout(array $itemIds): void
    {
        $payload = Validator::make([
            'item_ids' => $itemIds,
        ], [
            'item_ids' => ['required', 'array', 'max:100'],
            'item_ids.*' => ['string', 'max:150'],
        ])->validate();

        save_user_dashboard_layout(auth()->user(), $payload['item_ids']);
    }

    public function render(): View
    {
        $dashboardItems = $this->arrangeDashboardItems(
            user_dashboard_items(auth()->user(), 'main', 'workspace')
        );

        return view(theme_view('livewire.portal.dashboard', 'app'), [
            'welcomeItems' => user_dashboard_items(auth()->user(), 'welcome', 'workspace'),
            'dashboardItems' => $dashboardItems,
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Workspace dashboard'),
        ]);
    }

    /**
     * Keep the portal landing order focused even when a user has an older saved layout.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function arrangeDashboardItems(array $items): array
    {
        $user = auth()->user();

        if (AgencyWorkspaceDashboard::usesOwnerLayout($user)) {
            $allowed = [
                'app-files.storage-summary-compact',
                'admin-user.activity-summary-compact',
            ];

            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => in_array($item['id'] ?? '', $allowed, true)
            ));
        } elseif ($user !== null && ! AgencyWorkspaceDashboard::usesOwnerLayout($user)) {
            $allowed = [
                'app-files.storage-summary',
                'admin-user.activity-summary',
            ];

            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => in_array($item['id'] ?? '', $allowed, true)
            ));
        }

        $priority = [
            'app-files.storage-summary' => 0,
            'app-files.storage-summary-compact' => 0,
            'admin-user.activity-summary' => 1,
            'admin-user.activity-summary-compact' => 1,
        ];

        return collect($items)
            ->values()
            ->map(fn (array $item, int $index): array => array_merge($item, [
                '__dashboard_index' => $index,
            ]))
            ->sort(function (array $a, array $b) use ($priority): int {
                $rankA = $priority[$a['id'] ?? ''] ?? 100;
                $rankB = $priority[$b['id'] ?? ''] ?? 100;

                if ($rankA === $rankB) {
                    return ($a['__dashboard_index'] ?? 0) <=> ($b['__dashboard_index'] ?? 0);
                }

                return $rankA <=> $rankB;
            })
            ->map(function (array $item): array {
                unset($item['__dashboard_index']);

                return $item;
            })
            ->values()
            ->all();
    }
}
