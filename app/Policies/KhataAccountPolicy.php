<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\KhataAccount;
use App\Models\User;

class KhataAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageKhata->value);
    }

    public function view(User $user, KhataAccount $account): bool
    {
        return $user->can(Permission::ManageKhata->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageKhata->value);
    }

    public function update(User $user, KhataAccount $account): bool
    {
        return $user->can(Permission::ManageKhata->value);
    }

    /**
     * Only administrators, and only for accounts with no entries.
     */
    public function delete(User $user, KhataAccount $account): bool
    {
        return $user->can(Permission::DeleteRecords->value);
    }
}
