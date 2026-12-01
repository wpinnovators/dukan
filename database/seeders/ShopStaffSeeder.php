<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShopStaffSeeder extends Seeder
{
    /**
     * The shop's staff accounts.
     *
     * @var list<array{name: string, email: string, role: Role}>
     */
    private const STAFF = [
        ['name' => 'Ejaz ul Haq', 'email' => 'ejaz@dukan.test', 'role' => Role::Administrator],
        ['name' => 'Mairaj ul Haq', 'email' => 'mairaj@dukan.test', 'role' => Role::Administrator],
        ['name' => 'Siraj ul Haq', 'email' => 'siraj@dukan.test', 'role' => Role::Salesman],
        ['name' => 'Zia ul Haq', 'email' => 'zia@dukan.test', 'role' => Role::Salesman],
        ['name' => 'Ahsan ul Haq', 'email' => 'ahsan@dukan.test', 'role' => Role::Salesman],
    ];

    /**
     * Create the staff accounts with temporary passwords (printed once).
     */
    public function run(): void
    {
        $rows = [];

        foreach (self::STAFF as $member) {
            if (User::where('email', $member['email'])->exists()) {
                continue;
            }

            $password = Str::password(12, symbols: false);

            $user = User::create([
                'name' => $member['name'],
                'email' => $member['email'],
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($member['role']->value);

            $rows[] = [$member['name'], $member['email'], $member['role']->label(), $password];
        }

        if ($rows !== [] && $this->command) {
            $this->command->warn('Temporary passwords — change them after first login:');
            $this->command->table(['Name', 'Email', 'Role', 'Password'], $rows);
        }
    }
}
