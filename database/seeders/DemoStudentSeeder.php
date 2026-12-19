<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\SimulationSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoStudentSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data is restricted to local/testing.');
        }
        $names = ['Aditya', 'Aulia', 'Bagas', 'Citra', 'Dimas', 'Farah', 'Galih', 'Intan', 'Raka', 'Salsa'];
        $scores = [[3,3,3],[3,3,3],[3,3,3],[3,3,2],[3,3,null],[3,2,null],[3,null,null],[2,null,null],[null,null,null],[null,null,null]];
        DB::transaction(function () use ($names, $scores) {
            foreach ($names as $i => $name) {
                $email = sprintf('demo.student%02d@admix.test', $i + 1);
                if (User::where('email', $email)->exists()) {
                    continue;
                }
                $user = User::create([
                    'name' => 'DEMO - '.$name,
                    'email' => $email,
                    'role' => 'murid',
                    'password' => Hash::make(Str::random(64)),
                ]);
                [$s1, $s2, $s3] = $scores[$i];
                if ($s1 === null) {
                    continue;
                }
                $session = SimulationSession::create([
                    'user_id' => $user->id,
                    'current_step' => 5,
                    'mistakes' => 3 - $s1,
                    'order_found' => true,
                    'status' => $s1 === 3 ? 'passed' : 'failed',
                    'stars' => $s1,
                    'case_code' => 'DEMO',
                    'case_snapshot' => ['demo' => true],
                    'start_request_id' => (string) Str::uuid(),
                ]);
                foreach (['logbook' => $s2, 'letter' => $s3] as $kind => $stars) {
                    if ($stars === null) {
                        continue;
                    }
                    $session->messages()->create([
                        'request_id' => (string) Str::uuid(),
                        'kind' => $kind,
                        'input' => 'Synthetic dashboard demonstration',
                        'result' => ['stars' => $stars, 'feedback' => 'Data sintetis untuk demonstrasi.', 'demo' => true],
                    ]);
                }
            }
        });
        $this->command->info('Ten demo student slots seeded; existing accounts left unchanged.');
    }
}
