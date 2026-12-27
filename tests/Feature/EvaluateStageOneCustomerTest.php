<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EvaluateStageOneCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_lists_all_thirty_cases_without_api_requests(): void
    {
        Http::preventStrayRequests();

        $this->artisan('admix:evaluate-customer', ['--limit' => 30, '--dry-run' => true])
            ->expectsOutputToContain('Selected 30 / 30 active cases; 120 planned requests.')
            ->expectsOutputToContain('ADMIX-01')
            ->expectsOutputToContain('ADMIX-30')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertDatabaseCount('simulation_sessions', 0);
    }

    public function test_live_command_records_replies_and_uses_actual_history_without_game_sessions(): void
    {
        config(['ai.provider' => 'claude', 'claude.api_key' => 'sk-db-test-only']);
        Http::preventStrayRequests();
        $sequence = Http::sequence();
        foreach ([
            ['passed', 'Saya memesan 10 rim tetapi baru menerima 7 rim. Saya ingin sisanya dikirim.'],
            ['passed', 'Nama saya Rina Pratiwi, telepon 0800-0000-0001, dan nomor pesanan ORD-085.'],
            ['incomplete', 'Saya memesan 10 rim kertas A4 pada 14 Desember 2026. Ada nota dan foto.'],
            ['incomplete', 'Saya tidak mengetahui nama petugas dan penyebab internalnya.'],
        ] as [$label, $reply]) {
            $sequence->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode([
                'evaluation' => $label, 'variant' => 0, 'customer_reply' => $reply,
            ])]]]);
            $sequence->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode(['customer_reply' => $reply])]]]);
        }
        Http::fake(['https://ai.databyte.co.id/gateway/v1/messages' => $sequence]);

        $exit = Artisan::call('admix:evaluate-customer', ['--limit' => 1, '--delay-ms' => 0]);
        $output = Artisan::output();
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('attempted=4, valid=4, evaluation_matches=4, identity_matches=1/1, errors=0', $output);
        $this->assertMatchesRegularExpression('/Report: .+\.csv/', $output);
        preg_match('/Report: (.+\.csv)/', $output, $match);
        $this->assertFileExists($match[1]);
        try {
            $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), file($match[1], FILE_IGNORE_NEW_LINES));
            $this->assertCount(5, $rows);
            $this->assertSame('customer_reply', $rows[0][5]);
            $this->assertStringContainsString('ORD-085', $rows[2][5]);
            $this->assertSame('MATCH', $rows[2][9]);
        } finally {
            unlink($match[1]);
        }

        Http::assertSentCount(8);
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'], 'Saya memesan 10 rim tetapi baru menerima 7 rim.'));
        $this->assertDatabaseCount('simulation_sessions', 0);
    }
}
