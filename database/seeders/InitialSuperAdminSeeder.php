<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InitialSuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('INITIAL_SUPER_ADMIN_EMAIL', 'superadmin@pawcareer.local');
        $password = env('INITIAL_SUPER_ADMIN_PASSWORD', 'SuperAdmin!123');

        DB::transaction(function () use ($email, $password) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make($password),
                    'role' => 'super_admin',
                    'division_id' => null,
                    'is_active' => true,
                ]
            );

            $this->command->info('Initial Super Admin ensured: ' . $user->email);
        });
    }
}
