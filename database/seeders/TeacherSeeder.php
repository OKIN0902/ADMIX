<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'guru@admix.test';
        $existing = User::where('email', $email)->first();
        if ($existing) {
            if ($existing->role !== 'teacher') {
                throw new \RuntimeException('Email already belongs to a non-teacher account.');
            }
            $this->command->info('Teacher account already exists; password unchanged.');
            return;
        }
        $password = $this->command->secret('Set teacher password (minimum 12 characters)');
        if (!is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Password must contain at least 12 characters.');
        }
        User::create([
            'name' => 'Guru ADMIX',
            'email' => $email,
            'role' => 'teacher',
            'password' => Hash::make($password),
        ]);
        $this->command->info('Teacher account created: '.$email);
    }
}
