<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    /**
     * Create a staff account with a role. Admin-created accounts are trusted, so the email is marked verified.
     *
     * @param  array<string, mixed>  $data  Validated by StoreUserRequest.
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($data['role']);

            return $user;
        });
    }
}
