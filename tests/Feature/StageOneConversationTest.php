<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GeminiService;
use App\Services\SimulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class StageOneConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_conversation_uses_real_game_rules_and_rolls_back_test_data(): void
    {
        config(['ai.provider' => 'claude', 'claude.api_key' => 'test-only']);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $data = json_decode($request['messages'][0]['content'], true);
            $question = $data['pesan_siswa'];
            if (isset($data['fakta_pelanggan'])) {
                $this->assertSame(str_starts_with($question, 'Kami akan menghubungi'), $data['penutupan_diterima']);
                $purpose = match (true) {
                    str_starts_with($question, 'Hasil pemeriksaan') => 'explanation',
                    str_starts_with($question, 'Kami mohon maaf') => 'empathy',
                    str_starts_with($question, 'Kami akan melakukan') => 'follow_up',
                    default => 'conversation',
                };
                $this->assertSame($purpose, $data['tanggapan_diterima']);
                $this->assertArrayNotHasKey('follow_up', $data['fakta_pelanggan']);
                $this->assertArrayNotHasKey('cause', $data['fakta_pelanggan']);
                $this->assertArrayNotHasKey('shipping_status', $data['fakta_pelanggan']);
                $reply = 'Baik, terima kasih.';
                if (str_contains($question, 'nama lengkap')) {
                    $reply = 'Nama saya Rina Pratiwi.';
                } elseif (str_contains($question, 'nomor telepon') || str_contains($question, 'nomor HP')) {
                    $reply = '0800-0000-0001';
                } elseif (str_contains($question, 'referensi kasus')) {
                    $reply = 'ORD-085';
                }
                $result = ['customer_reply' => $reply];
            } else {
                $label = str_contains($question, 'Barang atau layanan') || str_contains($question, 'penyebab teknis') || str_contains($question, 'ulangi nomor') ? 'incomplete' : 'passed';
                $result = ['evaluation' => $label, 'variant' => 0, 'customer_reply' => 'Unused assessment reply'];
            }

            return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($result)]]]);
        });
        $this->assertSame(0, Artisan::call('admix:evaluate-conversation', ['--limit' => 1, '--delay-ms' => 0]));
        $output = Artisan::output();
        $this->assertStringContainsString('completed=1', $output);
        preg_match('/Report: (.+\.csv)/', $output, $match);
        try {
            $this->assertFileExists($match[1]);
            $this->assertStringContainsString('passed', file_get_contents($match[1]));
        } finally {
            unlink($match[1]);
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('simulation_sessions', 0);
        $this->assertDatabaseCount('simulation_messages', 0);
        Http::assertSentCount(28);
    }

    public function test_legacy_promotion_dates_are_not_sent_as_delivery_estimates(): void
    {
        config(['ai.provider' => 'claude', 'claude.api_key' => 'test-only']);
        $case = collect(config('simulation_cases'))->firstWhere('case_code', 'ADMIX-08');
        $this->assertSame('10–15 Desember 2026', $case['promotion_period']);
        $this->assertSame('Belum tersedia dalam soal.', $case['delivery_estimate']);
        $case['delivery_estimate'] = 'Promo 10–15 Desember 2026';
        unset($case['promotion_period']);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $data = json_decode($request['messages'][0]['content'], true);
            if (isset($data['fakta_pelanggan'])) {
                $this->assertSame('Belum tersedia', $data['fakta_pelanggan']['delivery_estimate']);
                $this->assertSame('Promo 10–15 Desember 2026', $data['fakta_pelanggan']['promotion_period']);
                $this->assertFalse($data['penutupan_diterima']);
                $result = ['customer_reply' => 'Promo berlaku 10–15 Desember. Saya belum mengetahui estimasi pengiriman bonusnya.'];
            } else {
                $result = ['evaluation' => 'incomplete', 'variant' => 0, 'customer_reply' => 'Unused'];
            }

            return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($result)]]]);
        });
        $answer = app(GeminiService::class)->evaluate('Meminta identitas pelanggan', 'Kapan periode promo dan kapan bonus akan dikirim?', [], $case);
        $this->assertStringContainsString('belum mengetahui estimasi', $answer['customer_reply']);
        Http::assertSentCount(2);
    }

    public function test_order_reference_in_evidence_is_hidden_until_requested(): void
    {
        config(['ai.provider' => 'claude', 'claude.api_key' => 'test-only']);
        $case = collect(config('simulation_cases'))->firstWhere('case_code', 'ADMIX-18');
        $case['evidence'][0]['title'] = 'Keranjang pembelian CART-102';
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $data = json_decode($request['messages'][0]['content'], true);
            if (isset($data['fakta_pelanggan'])) {
                $requested = str_contains(mb_strtolower($data['pesan_siswa']), 'referensi keranjang');
                if ($requested) {
                    $this->assertSame('CART-102', $data['fakta_pelanggan']['order_code']);
                    $this->assertContains('Keranjang pembelian CART-102', $data['bukti_pelanggan']);
                    $result = ['customer_reply' => 'Referensi keranjang saya CART-102.'];
                } else {
                    $this->assertStringNotContainsString('CART-102', $request['messages'][0]['content']);
                    $this->assertContains('Keranjang pembelian', $data['bukti_pelanggan']);
                    $result = ['customer_reply' => 'Saya memiliki rincian pesanan dan status pembayaran pada situs.'];
                }
            } else {
                $result = ['evaluation' => 'incomplete', 'variant' => 0, 'customer_reply' => 'Unused'];
            }

            return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($result)]]]);
        });
        $service = app(GeminiService::class);
        $answer = $service->evaluate('Meminta nomor kontak', 'Apa bukti yang Anda miliki?', [], $case);
        $this->assertStringNotContainsString('CART-102', $answer['customer_reply']);
        $answer = $service->evaluate('Meminta referensi kasus', 'Boleh tahu referensi keranjang Anda?', [], $case);
        $this->assertStringContainsString('CART-102', $answer['customer_reply']);
        Http::assertSentCount(4);
    }

    public function test_new_identification_flow_requires_all_three_new_checks_and_data_lookup(): void
    {
        $case = config('simulation_cases')[0];
        config(['simulation_cases' => [$case]]);
        $label = 'passed';
        $mock = \Mockery::mock(GeminiService::class);
        $mock->shouldReceive('evaluate')->andReturnUsing(function () use (&$label) {
            return ['evaluation' => $label, 'variant' => 0, 'customer_reply' => 'Balasan pelanggan uji.'];
        });
        $service = new SimulationService($mock);
        $user = User::factory()->create(['role' => 'murid']);
        $state = $service->start($user->id)['state'];
        $id = $state['session_id'];
        $this->assertSame(11, $state['total_steps']);
        $this->assertSame(2, $state['identification_version']);
        $send = fn () => $service->chat($user->id, $id, (string) Str::uuid(), 'Pesan penilaian uji');
        for ($i = 0; $i < 4; $i++) {
            $state = $send()['state'];
        }
        foreach ([4 => 2, 5 => 3, 6 => 4] as $step => $progress) {
            $this->assertSame($step, $state['current_step']);
            $this->assertSame($progress, $state['progress']);
            $this->assertFalse($state['can_open_stage_2']);
            $label = 'incomplete';
            $state = $send()['state'];
            $this->assertSame($step, $state['current_step']);
            $this->assertSame(0, $state['mistakes']);
            $label = 'passed';
            $state = $send()['state'];
        }
        $this->assertSame(5, $state['progress']);
        $this->assertSame(7, $send()['state']['current_step']);
        $service->order($user->id, $id, (string) Str::uuid(), $case['order_code']);
        for ($i = 0; $i < 4; $i++) {
            $state = $send()['state'];
        }
        $this->assertSame('passed', $state['status']);
        $this->assertSame(11, $state['current_step']);
        $this->assertSame(3, $state['stars']);
        $this->assertTrue($state['can_open_stage_2']);
    }

    public function test_case_specific_reference_labels_are_disclosed_when_requested(): void
    {
        config(['ai.provider' => 'claude', 'claude.api_key' => 'test-only']);
        $prompts = [
            ['ADMIX-07', 'Boleh saya mengetahui nomor sesi chat Anda?', 'CHAT-091'],
            ['ADMIX-10', 'Boleh saya mengetahui nomor layanan servis Anda?', 'SERV-025'],
            ['ADMIX-14', 'Boleh saya mengetahui nomor kartu garansi Anda?', 'GAR-098'],
            ['ADMIX-15', 'Boleh saya mengetahui nomor tiket bantuan Anda?', 'TIK-099C'],
            ['ADMIX-17', 'Boleh saya mengetahui nomor reservasi Anda?', 'RSV-101'],
            ['ADMIX-19', 'Boleh saya mengetahui nomor antrean Anda?', 'A-017'],
            ['ADMIX-29', 'Boleh saya mengetahui nomor sewa Anda?', 'SEWA-113'],
        ];

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $data = json_decode($request['messages'][0]['content'], true);
            if (isset($data['fakta_pelanggan'])) {
                $reference = $data['fakta_pelanggan']['order_code'] ?? '';
                $result = ['customer_reply' => $reference !== '' ? 'Referensi saya '.$reference.'.' : 'Saya belum mengetahui referensinya.'];
            } else {
                $result = ['evaluation' => 'incomplete', 'variant' => 0, 'customer_reply' => 'Unused'];
            }

            return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($result)]]]);
        });

        foreach ($prompts as [$caseCode, $question, $expected]) {
            $case = collect(config('simulation_cases'))->firstWhere('case_code', $caseCode);
            $answer = app(GeminiService::class)->evaluate('Meminta referensi kasus', $question, [], $case);
            $this->assertStringContainsString($expected, $answer['customer_reply'], $caseCode);
        }

        Http::assertSentCount(count($prompts) * 2);
    }

}
