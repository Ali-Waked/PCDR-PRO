<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BoardMember;
use App\Models\User;
use App\Services\RbacService;

final class BoardMemberPolicy
{
    public function __construct(private readonly RbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->rbac->has($user, 'board.view');
    }

    public function view(User $user, BoardMember $member): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->rbac->has($user, 'board.create');
    }

    public function update(User $user, BoardMember $member): bool
    {
        return $this->rbac->has($user, 'board.update');
    }

    public function delete(User $user, BoardMember $member): bool
    {
        return $this->rbac->has($user, 'board.delete');
    }

    public function restore(User $user, BoardMember $member): bool
    {
        return $this->rbac->has($user, 'board.restore');
    }

    public function publish(User $user, BoardMember $member): bool
    {
        return $this->rbac->has($user, 'board.publish');
    }

    public function reorder(User $user, BoardMember $member): bool
    {
        return $this->rbac->has($user, 'board.reorder');
    }

    public function archive(User $user, BoardMember $member): bool
    {
        return $this->update($user, $member);
    }
}
