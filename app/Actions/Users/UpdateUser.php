<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    /**
     * Update a staff account. Deactivating an account revokes its API tokens.
     *
     * @param  array<string, mixed>  $data  Validated by UpdateUserRequest.
     */
    public function handle(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone', 'is_active'])));

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            if (! $user->is_active) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }
}
