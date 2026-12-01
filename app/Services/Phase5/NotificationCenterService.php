<?php

declare(strict_types=1);

namespace App\Services\Phase5;

use App\Models\User;
use App\Notifications\Phase5\InAppNotification;
use App\Services\RbacService;
use App\Support\Phase5Support;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class NotificationCenterService
{
    /** @var array<string, string> */
    private const ROUTES = [
        'task' => 'phase5.tasks.show',
        'workflow_instance' => 'phase5.workflows.instances.show',
        'workflow_step' => 'phase5.workflows.instances.show',
        'document_review' => 'phase5.documents.show',
        'accountability_case' => 'phase5.accountability.show',
        'referral' => 'phase5.referrals.show',
    ];

    /** @var array<string, string> */
    private const ROUTE_PARAMETERS = [
        'task' => 'task',
        'workflow_instance' => 'instance',
        'workflow_step' => 'instance',
        'document_review' => 'review',
        'accountability_case' => 'case',
        'referral' => 'referral',
    ];

    public function __construct(
        private readonly Phase5Authorization $authorization,
        private readonly RbacService $rbac,
    ) {}

    /**
     * @param  list<int>  $userIds
     * @param  array<string, mixed>  $message
     */
    public function notifyUsers(array $userIds, array $message, ?string $dedupeKey = null): int
    {
        $ids = Phase5Support::uniqueStrings(array_map('strval', $userIds));
        if (count($ids) > 50) {
            $ids = array_slice($ids, 0, 50);
        }

        $message['category'] = $this->category($message['category'] ?? null);
        $message['priority'] = $this->priority($message['priority'] ?? null);

        $users = User::query()->whereIn('id', $ids)->orderBy('id')->get();
        $notified = 0;
        $resourceType = isset($message['resource_type']) ? (string) $message['resource_type'] : null;
        $resourceId = isset($message['resource_id']) ? (int) $message['resource_id'] : null;
        $isPhase5Resource = $resourceType !== null && isset(self::ROUTES[$resourceType]);

        foreach ($users as $user) {
            if ($isPhase5Resource && $resourceId !== null
                && ! $this->authorization->canViewResource($user, $resourceType, $resourceId)) {
                continue;
            }

            $key = $dedupeKey ?? hash('sha256', implode('|', [
                $message['category'],
                $message['title_key'] ?? '',
                $message['resource_type'] ?? '',
                (string) ($message['resource_id'] ?? ''),
                (string) $user->id,
            ]));

            if ($this->notifyUser($user, $message, $key)) {
                $notified++;
            }
        }

        return $notified;
    }

    /** @param array<string, mixed> $message */
    public function notifyUser(User $user, array $message, ?string $dedupeKey = null): bool
    {
        $notification = new InAppNotification(
            $this->category($message['category'] ?? null),
            $this->priority($message['priority'] ?? null),
            (string) ($message['title_key'] ?? ''),
            (string) ($message['preview_key'] ?? ''),
            isset($message['resource_type']) ? (string) $message['resource_type'] : null,
            isset($message['resource_id']) && $message['resource_id'] !== null
                ? (int) $message['resource_id']
                : null,
            $this->messageUrl($message),
            $dedupeKey,
        );

        try {
            if (DB::table('notifications')
                ->where('type', $notification->databaseType($user))
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $user->id)
                ->exists()) {
                return false;
            }

            $user->notify($notification);

            return true;
        } catch (Throwable $exception) {
            Log::warning('phase5.notification.store_failed', [
                'user_id' => $user->id,
                'category' => $notification->category,
                'error_code' => Phase5Support::errorCode($exception),
            ]);

            return false;
        }
    }

    /** @param array<string, mixed> $filters @return LengthAwarePaginator<int, mixed> */
    public function inbox(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id);

        if (! empty($filters['category'])) {
            $query->where('data->category', (string) $filters['category']);
        }

        if (! empty($filters['priority'])) {
            $query->where('data->priority', (string) $filters['priority']);
        }

        if (! empty($filters['unread'])) {
            $query->whereNull('read_at');
        }

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', (string) $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', (string) $filters['to']);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 50);

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1)))
            ->withQueryString();

        $paginator->setCollection($paginator->getCollection()->map(
            fn (object $row): array => $this->presentNotification($user, $row),
        ));

        return $paginator;
    }

    /** @return array{unread_count: int, notifications: list<array<string, mixed>>} */
    public function summary(User $user, int $limit = 6): array
    {
        $notifications = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(min(max($limit, 1), 50))
            ->get()
            ->map(fn (object $row): array => $this->presentNotification($user, $row))
            ->all();

        return [
            'unread_count' => $this->unreadCount($user),
            'notifications' => array_values($notifications),
        ];
    }

    public function unreadCount(User $user): int
    {
        return (int) DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(User $user, string $id): bool
    {
        $updated = DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->update(['read_at' => now()]);

        return $updated > 0;
    }

    public function markAllRead(User $user): int
    {
        return DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /** @return array<string, mixed> */
    private function presentNotification(User $user, object $row): array
    {
        $data = Phase5Support::decode($row->data !== null ? (string) $row->data : null);
        $titleKey = (string) ($data['title_key'] ?? '');
        $previewKey = (string) ($data['preview_key'] ?? '');
        $url = (string) ($data['url'] ?? '');
        $internalUrl = str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null;

        if ($internalUrl !== null && ! $this->mayViewDestination($user, (string) ($data['resource_type'] ?? ''))) {
            $internalUrl = null;
        }

        return [
            'id' => (string) $row->id,
            'category' => $this->category($data['category'] ?? null),
            'priority' => $this->priority($data['priority'] ?? null),
            'title_key' => $this->safeKey($titleKey),
            'preview_key' => $this->safeKey($previewKey),
            'resource_type' => $this->safeKey((string) ($data['resource_type'] ?? '')),
            'resource_id' => isset($data['resource_id']) ? (int) $data['resource_id'] : null,
            'url' => $internalUrl,
            'sensitive' => false,
            'read_at' => $row->read_at,
            'created_at' => $row->created_at,
        ];
    }

    private function safeKey(string $key): string
    {
        return preg_match('/^[a-z0-9][a-z0-9_.-]{0,119}$/i', $key) ? $key : '';
    }

    private function category(mixed $category): string
    {
        $value = is_string($category) ? $category : '';

        return in_array($value, (array) config('phase5.notification.categories', []), true)
            ? $value
            : 'system';
    }

    private function priority(mixed $priority): string
    {
        $value = is_string($priority) ? $priority : '';

        return in_array($value, (array) config('phase5.notification.priorities', []), true)
            ? $value
            : 'normal';
    }

    /** @param array<string, mixed> $message */
    private function messageUrl(array $message): ?string
    {
        $url = $message['url'] ?? null;

        if (is_string($url) && $url !== '') {
            return str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null;
        }

        $type = isset($message['resource_type']) ? (string) $message['resource_type'] : null;
        $id = isset($message['resource_id']) ? (int) $message['resource_id'] : null;

        return $this->urlFor($type, $id);
    }

    private function mayViewDestination(User $user, string $resourceType): bool
    {
        $permission = config("phase5.notification.destination_permissions.{$resourceType}");

        return is_string($permission) && $permission !== '' && $this->rbac->has($user, $permission);
    }

    private function urlFor(?string $type, ?int $id): ?string
    {
        if ($type === null || $id === null || ! isset(self::ROUTES[$type])) {
            return null;
        }

        try {
            return route(self::ROUTES[$type], [
                'locale' => app()->getLocale(),
                self::ROUTE_PARAMETERS[$type] => $id,
            ], false);
        } catch (Throwable) {
            return null;
        }
    }
}
