<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create the test user
        $user = User::firstOrCreate(
            ['email' => 'admin@digitaltolk.com'], // Using a relevant domain based on your test
            [
                'name' => 'Senior Developer',
                'password' => Hash::make('12345678'),
            ]
        );

        // 2. Clear any existing tokens for a clean slate
        $user->tokens()->delete();

        // 3. Generate a new Sanctum token
        $token = $user->createToken('api-testing-token')->plainTextToken;

        // 4. Output the credentials and token to the terminal
        $this->command->info('--- Test User Ready ---');
        $this->command->line('Email: admin@digitaltolk.com');
        $this->command->line('Password: password123');
        $this->command->newLine();
        $this->command->warn('🔑 YOUR BEARER TOKEN:');
        $this->command->info($token);
        $this->command->newLine();
        $this->command->line('Use this token in the Authorization header as a Bearer Token in Postman or cURL.');
    }
}
