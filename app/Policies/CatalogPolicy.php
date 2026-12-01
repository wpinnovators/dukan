<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules for catalog records (brands, bookers, suppliers, products, lookups):
 * every staff member can view, salesmen and admins can add/edit, only admins can delete.
 */
abstract class CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageCatalog->value);
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can(Permission::ManageCatalog->value);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can(Permission::DeleteRecords->value);
    }
}
