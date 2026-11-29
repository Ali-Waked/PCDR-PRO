<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BoardTerm;
use App\Models\User;
use App\Services\RbacService;

final class BoardTermPolicy
{
    public function __construct(private readonly RbacService $rbac) {}

    public function viewAny(User $user): bool
    {
        return $this->rbac->has($user, 'board.view');
    }

    public function view(User $user, BoardTerm $term): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->rbac->has($user, 'board.create');
    }

    public function update(User $user, BoardTerm $term): bool
    {
        return $this->rbac->has($user, 'board.update');
    }

    public function delete(User $user, BoardTerm $term): bool
    {
        return $this->rbac->has($user, 'board.delete');
    }

    public function restore(User $user, BoardTerm $term): bool
    {
        return $this->rbac->has($user, 'board.restore');
    }

    public function setCurrent(User $user, BoardTerm $term): bool
    {
        return $this->update($user, $term);
    }

    public function startFromPrevious(User $user, BoardTerm $term): bool
    {
        return $this->create($user);
    }
}
