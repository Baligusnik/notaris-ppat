<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DefaultUserSeeder extends Seeder
{
    public function run(): void
    {
        if (App::environment('production') && ! env('CREATE_DEFAULT_USERS', false)) {
            return;
        }

        $users = [
            [
                'name' => env('DEFAULT_NOTARY_NAME', 'Notaris Utama'),
                'email' => env('DEFAULT_NOTARY_EMAIL', 'notaris@notarisppat.local'),
                'phone' => env('DEFAULT_NOTARY_PHONE', '080000000001'),
                'role' => 'notary',
            ],
            [
                'name' => env('DEFAULT_ADMIN_NAME', 'Admin Kantor'),
                'email' => env('DEFAULT_ADMIN_EMAIL', 'admin@notarisppat.local'),
                'phone' => env('DEFAULT_ADMIN_PHONE', '080000000002'),
                'role' => 'admin',
            ],
            [
                'name' => env('DEFAULT_STAFF_NAME', 'Staff Kantor'),
                'email' => env('DEFAULT_STAFF_EMAIL', 'staff@notarisppat.local'),
                'phone' => env('DEFAULT_STAFF_PHONE', '080000000003'),
                'role' => 'staff',
            ],
            [
                'name' => env('DEFAULT_CLIENT_NAME', 'Klien Demo'),
                'email' => env('DEFAULT_CLIENT_EMAIL', 'user@notarisppat.local'),
                'phone' => env('DEFAULT_CLIENT_PHONE', '080000000004'),
                'role' => 'client',
            ],
        ];

        $plainPassword = env('DEFAULT_USER_PASSWORD');

        if (! $plainPassword) {
            if (! App::environment(['local', 'testing'])) {
                throw new RuntimeException('Set DEFAULT_USER_PASSWORD sebelum menjalankan DefaultUserSeeder di staging.');
            }

            $plainPassword = 'local-demo-password';
        }

        $password = Hash::make($plainPassword);

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    ...$user,
                    'status' => 'active',
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
