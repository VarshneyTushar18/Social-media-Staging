<?php

namespace App\Support\Navigation;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;

class SidebarRegistry
{
    /**
     * @var array<string, array<string, array{key:string,label:?string,order:int,items:array<int, array<string,mixed>>}>>
     */
    protected array $sections = [];

    public function __construct(
        protected OptionStore $options,
    ) {}

    public function section(string $area, string $key, ?string $label = null, int $order = 100): static
    {
        $section = $this->sections[$area][$key] ?? [
            'key' => $key,
            'label' => $label,
            'order' => $order,
            'items' => [],
        ];

        if ($label !== null) {
            $section['label'] = $label;
        }

        $section['order'] = $order;

        $this->sections[$area][$key] = $section;

        return $this;
    }

    public function register(string $area, string $sectionKey, array $item): static
    {
        if (! isset($this->sections[$area][$sectionKey])) {
            $this->section($area, $sectionKey, null);
        }

        $item['order'] = (int) ($item['order'] ?? 100);

        $this->sections[$area][$sectionKey]['items'][] = $item;

        return $this;
    }

    /**
     * @return array<int, array{label:?string,items:array<int, array<string,mixed>>}>
     */
    public function sections(string $area = 'admin'): array
    {
        $sections = array_values($this->sections[$area] ?? []);

        usort($sections, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $resolvedSections = array_map(function (array $section): array {
            $items = $section['items'];
            $sectionKey = (string) ($section['key'] ?? '');
            usort($items, fn (array $a, array $b) => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));
            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => $this->isVisible($item)
                    && $this->isVisibleForAgentNavContext($item, $sectionKey),
            ));

            return [
                'key' => $section['key'],
                'label' => $section['label'],
                'order' => $section['order'],
                'items' => array_values(array_map(fn (array $item) => $this->normalizeItem($item), $items)),
            ];
        }, $sections);

        $resolvedSections = $this->applyOverrides($area, $resolvedSections);

        if ($area === 'user' && class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)) {
            $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);
            $user = auth()->user();

            $resolvedSections = array_values(array_filter(
                $resolvedSections,
                fn (array $section): bool => $onboarding->shouldShowUserSidebarSection((string) ($section['key'] ?? ''), $user),
            ));
        }

        return array_values(array_filter($resolvedSections, fn (array $section): bool => $section['items'] !== []));
    }

    /**
     * @return array<int, array{key:string,label:?string,order:int,items:array<int, array<string,mixed>>}>
     */
    public function editableSections(string $area = 'admin'): array
    {
        $sections = array_values($this->sections[$area] ?? []);

        usort($sections, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $resolvedSections = array_map(function (array $section): array {
            $items = $section['items'];
            usort($items, fn (array $a, array $b) => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));

            return [
                'key' => $section['key'],
                'label' => $section['label'],
                'order' => $section['order'],
                'items' => array_values(array_map(fn (array $item) => $this->normalizeItem($item, true), $items)),
            ];
        }, $sections);

        return $this->applyOverrides($area, $resolvedSections);
    }

    protected function normalizeItem(array $item, bool $forEditor = false): array
    {
        $item['key'] = $this->resolveItemKey($item);

        $agentKey = (string) ($item['agent_key'] ?? '');

        if (
            $agentKey !== ''
            && class_exists(\Modules\AppAgencyOnboarding\Support\AgentCatalog::class)
        ) {
            $agentMeta = \Modules\AppAgencyOnboarding\Support\AgentCatalog::get($agentKey);

            if (is_array($agentMeta)) {
                $item['agent_color'] = (string) ($agentMeta['color'] ?? '');
                $item['agent_short'] = (string) ($agentMeta['short'] ?? '');
            }
        }

        if (
            ! $forEditor
            && $agentKey !== ''
            && class_exists(\Modules\AppAgencyOnboarding\Support\AgentCatalog::class)
            && \Modules\AppAgencyOnboarding\Support\AgentCatalog::isPreview($agentKey)
        ) {
            $item['disabled'] = true;
            $item['suffix'] = $item['suffix'] ?? __('Soon');
            $item['route'] = '#';
            unset($item['route_name'], $item['route_params'], $item['children_resolver']);
            $item['children'] = [];
        }

        if (
            $agentKey !== ''
            && ! $forEditor
            && ! ($item['disabled'] ?? false)
            && class_exists(\Modules\AppAgencyOnboarding\Support\AgentCatalog::class)
        ) {
            if (
                class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)
                && auth()->user() !== null
            ) {
                $item['route_name'] = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)
                    ->agentLandingRouteName($agentKey);
            } else {
                $item['route_name'] = \Modules\AppAgencyOnboarding\Support\AgentCatalog::primaryRoute($agentKey);
            }
        }

        if (! isset($item['route']) && isset($item['route_name']) && Route::has($item['route_name'])) {
            $params = (array) ($item['route_params'] ?? []);
            $path = $params === []
                ? route((string) $item['route_name'], absolute: false)
                : route((string) $item['route_name'], $params, absolute: false);
            $item['route'] = $this->resolveRouteUrl((string) $item['route_name'], $path).(isset($item['fragment']) ? '#'.ltrim((string) $item['fragment'], '#') : '');
        }

        $children = $item['children'] ?? [];

        if (($item['children_resolver'] ?? null) instanceof \Closure) {
            $children = $item['children_resolver']();
        }

        if (! $forEditor) {
            $children = array_values(array_filter($children, fn (array $child): bool => $this->isVisible($child)));
        }

        $children = array_values(array_map(fn (array $child) => $this->normalizeItem($child, $forEditor), $children));

        if ($children !== []) {
            usort($children, fn (array $a, array $b) => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));
        }

        $item['children'] = $children;
        unset($item['children_resolver']);
        $item['active'] = $forEditor ? false : $this->resolveActive($item);

        return $item;
    }

    protected function resolveItemKey(array $item): string
    {
        $raw = (string) ($item['key'] ?? $item['route_name'] ?? '');

        if ($raw !== '') {
            return $raw;
        }

        $raw = trim((string) ($item['label'] ?? 'item'));

        return Str::slug($raw, '.') ?: 'item';
    }

    protected function resolveActive(array $item): bool
    {
        $request = request();

        if ($request instanceof Request) {
            $agentKey = (string) ($item['agent_key'] ?? '');

            $activeWhen = Arr::wrap($item['active_when'] ?? []);

            if ($agentKey !== '' && class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)) {
                $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);

                if ($onboarding->currentAgentContext() === $agentKey) {
                    if ($activeWhen !== [] && $request->routeIs(...$activeWhen)) {
                        if ($this->hasActiveChild($item)) {
                            return false;
                        }

                        return true;
                    }

                    if ($request->routeIs('portal.agents.placeholder')) {
                        return (string) $request->route('agent') === $agentKey;
                    }
                }
            }

            if ($activeWhen !== [] && $request->routeIs(...$activeWhen)) {
                if ($agentKey !== '' && $request->routeIs('portal.agents.placeholder')) {
                    return (string) $request->route('agent') === $agentKey;
                }

                if ($agentKey === '') {
                    return true;
                }

                if ($agentKey !== '' && $this->hasActiveChild($item)) {
                    return false;
                }

                if ($agentKey !== '') {
                    return true;
                }
            }
        }

        foreach ($item['children'] ?? [] as $child) {
            if ($this->resolveActive($child)) {
                $agentKey = (string) ($item['agent_key'] ?? '');

                if ($agentKey !== '') {
                    return false;
                }

                return true;
            }
        }

        return (bool) ($item['active'] ?? false);
    }

    protected function hasActiveChild(array $item): bool
    {
        foreach ($item['children'] ?? [] as $child) {
            if ($this->resolveActive($child)) {
                return true;
            }
        }

        return false;
    }

    protected function resolveRouteUrl(string $routeName, ?string $path = null): string
    {
        $request = request();
        $path ??= route($routeName, absolute: false);

        if ($request instanceof Request) {
            return rtrim($request->getBaseUrl(), '/').(str_starts_with($path, '/') ? $path : '/'.$path);
        }

        return url($path);
    }

    protected function isVisible(array $item): bool
    {
        $user = auth()->user();

        if (isset($item['permission']) && $user && method_exists($user, 'hasPermission')) {
            return (bool) $user->hasPermission((string) $item['permission']);
        }

        if (isset($item['route_name']) && $user && method_exists($user, 'permissionForRoute')) {
            $permission = $user->permissionForRoute((string) $item['route_name']);

            if ($permission) {
                return (bool) $user->hasPermission($permission);
            }
        }

        $visible = $item['visible'] ?? true;

        if ($visible instanceof \Closure) {
            return (bool) $visible($item);
        }

        if (
            $user
            && ($item['route_name'] ?? '') === 'portal.dashboard'
            && class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)
        ) {
            $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);

            if ($onboarding->isComplete($user)) {
                return false;
            }
        }

        return (bool) $visible;
    }

    protected function isVisibleForAgentNavContext(array $item, string $sectionKey): bool
    {
        if (! class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)) {
            return true;
        }

        $user = auth()->user();
        $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);

        if ($user === null || ! $onboarding->shouldFilterPortalNavigationByAgent($user)) {
            return true;
        }

        if ($sectionKey === 'agent-coming-soon') {
            return $onboarding->isMainHubRequest();
        }

        if ($sectionKey === 'agents') {
            $itemAgentKey = (string) ($item['agent_key'] ?? '');

            if (
                $itemAgentKey !== ''
                && class_exists(\Modules\AppAgencyOnboarding\Support\AgentCatalog::class)
                && \Modules\AppAgencyOnboarding\Support\AgentCatalog::isPreview($itemAgentKey)
            ) {
                return false;
            }

            if ($onboarding->shouldFilterPortalNavigationByAgent($user) && ! $onboarding->isMainHubRequest()) {
                if ($itemAgentKey === '') {
                    return true;
                }

                return $itemAgentKey === $onboarding->currentAgentContext($user);
            }

            return true;
        }

        if (! in_array($sectionKey, ['workspace', 'content-tools'], true)) {
            return true;
        }

        if (! empty($item['cross_agent'])) {
            return true;
        }

        if (isset($item['agent_contexts']) && is_array($item['agent_contexts'])) {
            foreach ($item['agent_contexts'] as $agentKey) {
                if (method_exists($onboarding, 'requestMatchesAgent')
                    && $onboarding->requestMatchesAgent((string) $agentKey)) {
                    return true;
                }

                if ($onboarding->currentAgentContext($user) === $agentKey) {
                    return true;
                }
            }

            return false;
        }

        return $onboarding->currentAgentContext($user) === 'social';
    }

    /**
     * @param  array<int, array<string,mixed>>  $sections
     * @return array<int, array<string,mixed>>
     */
    protected function applyOverrides(string $area, array $sections): array
    {
        $payload = $this->menuOverrides();
        $areaPayload = is_array($payload[$area] ?? null) ? $payload[$area] : [];
        $sectionOverrides = collect((array) ($areaPayload['sections'] ?? []))
            ->filter(fn ($section) => is_array($section) && filled($section['key'] ?? null))
            ->keyBy(fn ($section) => (string) $section['key']);
        $sectionPositions = $sectionOverrides->keys()->values()->flip();

        $sections = array_map(function (array $section) use ($sectionOverrides): array {
            $override = $sectionOverrides->get((string) $section['key'], []);

            if (is_string($override['label'] ?? null)) {
                $section['label'] = trim((string) $override['label']);
            }

            $itemOverrides = collect((array) ($override['items'] ?? []))
                ->filter(fn ($item) => is_array($item) && filled($item['key'] ?? null))
                ->keyBy(fn ($item) => (string) $item['key']);
            $itemPositions = $itemOverrides->keys()->values()->flip();

            $section['items'] = array_map(function (array $item) use ($itemOverrides): array {
                $overrideItem = $itemOverrides->get((string) $item['key'], []);

                if (is_string($overrideItem['label'] ?? null)) {
                    $item['label'] = trim((string) $overrideItem['label']);
                }

                return $item;
            }, $section['items']);

            usort($section['items'], function (array $a, array $b) use ($itemPositions): int {
                $positionA = $itemPositions[(string) ($a['key'] ?? '')] ?? null;
                $positionB = $itemPositions[(string) ($b['key'] ?? '')] ?? null;

                if ($positionA !== null && $positionB !== null) {
                    return $positionA <=> $positionB;
                }

                if ($positionA !== null) {
                    return -1;
                }

                if ($positionB !== null) {
                    return 1;
                }

                return ((int) ($a['order'] ?? 100)) <=> ((int) ($b['order'] ?? 100));
            });

            return $section;
        }, $sections);

        usort($sections, function (array $a, array $b) use ($sectionPositions): int {
            $positionA = $sectionPositions[(string) ($a['key'] ?? '')] ?? null;
            $positionB = $sectionPositions[(string) ($b['key'] ?? '')] ?? null;

            if ($positionA !== null && $positionB !== null) {
                return $positionA <=> $positionB;
            }

            if ($positionA !== null) {
                return -1;
            }

            if ($positionB !== null) {
                return 1;
            }

            return ((int) ($a['order'] ?? 100)) <=> ((int) ($b['order'] ?? 100));
        });

        return $sections;
    }

    protected function menuOverrides(): array
    {
        $stored = $this->options->get('admin_menu_sidebar_overrides', []);

        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : [];
        }

        return is_array($stored) ? $stored : [];
    }
}
