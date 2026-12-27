<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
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
        Http::assertSentCount(22);
    }
}
