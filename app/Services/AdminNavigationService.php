<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

final class AdminNavigationService
{
    public function __construct(private readonly RbacService $rbac) {}

    /**
     * Resolve every visible administrative destination on the server. The
     * frontend receives the result as presentation data only.
     *
     * Items may declare a permission fallback (for a destination that shares a
     * module), additional active paths, and search-only aliases. This keeps a
     * merged sidebar entry reachable, active and searchable without changing
     * routes or permission definitions.
     *
     * @return list<array{key: string, label: string, items: list<array{key: string, label: string, path: string, permission: ?string, active_paths: list<string>, search_aliases: list<array{label: string, path: string}>}>}>
     */
    public function visibleFor(User $user, string $locale): array
    {
        $groups = [];

        /** @var list<array{key: string, label: string, feature?: string, items: list<array<string, mixed>>}> $configured */
        $configured = config('admin_navigation.groups', []);

        foreach ($configured as $group) {
            $groupKey = (string) ($group['key'] ?? '');
            $featureKey = (string) ($group['feature'] ?? $groupKey);
            $featureState = config("dashboard_features.features.{$featureKey}.state");

            if ($featureState !== null && $featureState !== 'enabled') {
                continue;
            }

            $items = [];

            foreach ($group['items'] as $item) {
                $resolved = $this->resolveItem($user, $item, $locale);

                if ($resolved === null) {
                    continue;
                }

                $items[] = $resolved;
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'key' => $group['key'],
                'label' => $this->label($group['label'], $locale),
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * Resolve the primary destination or its permission fallback.
     *
     * @param  array<string, mixed>  $item
     * @return array{key: string, label: string, path: string, permission: ?string, active_paths: list<string>, search_aliases: list<array{label: string, path: string}>}|null
     */
    private function resolveItem(User $user, array $item, string $locale): ?array
    {
        $permission = isset($item['permission']) ? (string) $item['permission'] : null;

        // Items without a permission (for example the dashboard overview) are
        // available to every authenticated user.
        if ($permission === null || $this->rbac->has($user, $permission)) {
            return $this->itemPayload($item, $locale, $permission);
        }

        $fallback = $item['fallback'] ?? null;

        if (! is_array($fallback)) {
            return null;
        }

        $fallbackPermission = isset($fallback['permission']) ? (string) $fallback['permission'] : null;

        if ($fallbackPermission !== null && ! $this->rbac->has($user, $fallbackPermission)) {
            return null;
        }

        return $this->itemPayload(
            array_merge($item, $fallback),
            $locale,
            $fallbackPermission,
        );
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{key: string, label: string, path: string, permission: ?string, active_paths: list<string>, search_aliases: list<array{label: string, path: string}>}
     */
    private function itemPayload(array $item, string $locale, ?string $permission): array
    {
        $activePaths = array_values(array_filter(
            array_map('strval', (array) ($item['active_paths'] ?? [])),
            static fn (string $path): bool => $path !== '',
        ));

        $aliases = [];

        foreach ((array) ($item['search_aliases'] ?? []) as $alias) {
            if (! is_array($alias) || ! isset($alias['label'], $alias['path'])) {
                continue;
            }

            $aliases[] = [
                'label' => $this->label((string) $alias['label'], $locale),
                'path' => (string) $alias['path'],
            ];
        }

        return [
            'key' => (string) $item['key'],
            'label' => $this->label((string) $item['label'], $locale),
            'path' => (string) $item['path'],
            'permission' => $permission,
            'active_paths' => $activePaths,
            'search_aliases' => $aliases,
        ];
    }

    private function label(string $key, string $locale): string
    {
        $translation = __("ui.admin_nav.{$key}", [], $locale);

        if ($translation !== "ui.admin_nav.{$key}") {
            return (string) $translation;
        }

        return Str::headline(str_replace('_', ' ', $key));
    }
}
