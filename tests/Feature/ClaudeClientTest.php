<?php

namespace Tests\Feature;

use App\Models\SimulationSession;
use App\Models\User;
use App\Services\ClaudeClient;
use App\Services\SimulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClaudeClientTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://ai.databyte.co.id/gateway/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        config([
            'ai.provider' => 'claude',
            'claude.api_key' => 'sk-db-test-only',
            'claude.model' => 'anthropic/claude-haiku-5.5',
            'claude.timeout' => 5,
            'claude.max_tokens' => 256,
            'simulation_cases' => [SimulationService::legacyCase()],
        ]);
        Http::preventStrayRequests();
    }

    private function response(array $result): array
    {
        return ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($result)]]];
    }

    private function start(): int
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));

        return $this->postJson('/api/simulation/start')->assertCreated()->json('state.session_id');
    }

    private function chat(int $id, string $message = 'Kompetensi uji')
    {
        return $this->postJson("/api/simulation/{$id}/chat", ['request_id' => (string) Str::uuid(), 'message' => $message]);
    }

    public function test_claude_completes_all_three_stages_with_existing_scoring_contract(): void
    {
        $responses = Http::sequence();
        for ($i = 0; $i < 8; $i++) {
            $responses->push($this->response(['evaluation' => 'passed', 'variant' => 0, 'customer_reply' => 'Baik, terima kasih.']));
            $responses->push($this->response(['customer_reply' => 'Baik, terima kasih.']));
        }
        $responses->push($this->response(array_fill_keys([
            'complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok',
        ], true)));
        $responses->push($this->response(array_fill_keys([
            'opening_ok', 'problem_ok', 'closing_ok', 'implementation_present', 'implementation_relevant',
            'implementation_consequences', 'evaluation_present', 'evaluation_monitoring', 'evaluation_follow_up',
        ], true)));
        Http::fake([self::ENDPOINT => $responses]);
        $id = $this->start();
        Http::assertNothingSent();

        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $this->postJson("/api/simulation/{$id}/order", ['code' => 'ADM-260914', 'request_id' => (string) Str::uuid()])->assertOk();
            }
            $this->chat($id, 'Kompetensi uji '.$i)->assertOk()->assertJsonPath('state.current_step', $i + 1);
        }
        $logId = (string) Str::uuid();
        $this->postJson("/api/simulation/{$id}/logbook", [
            'request_id' => $logId, 'customer_name' => 'Budi Santoso', 'phone_number' => '081200001234',
            'order_code' => 'ADM-260914', 'complaint' => 'Terlambat tiga hari, belum diterima.',
            'inquiry_result' => 'Tertahan sortir di Surabaya.', 'alternative_1' => 'Meminta logistik menelusuri paket.',
            'alternative_2' => 'Eskalasi ke supervisor.', 'comparison' => 'Logistik menelusuri posisi tetapi butuh waktu; eskalasi mempercepat koordinasi namun belum menjamin tiba.',
            'selected_alternative' => 1, 'follow_up_completed' => false,
        ])->assertOk()->assertJsonPath('can_open_stage_3', true)->assertJsonPath('assessment_mode', 'claude_contextual');
        $this->postJson("/api/simulation/{$id}/letter", [
            'request_id' => (string) Str::uuid(), 'logbook_request_id' => $logId,
            'recipient' => 'Bapak Budi Santoso', 'opening' => 'Kami mohon maaf atas ketidaknyamanan.',
            'problem_explanation' => 'Pesanan terlambat tiga hari, tertahan sortir di Surabaya.',
            'follow_up_explanation' => 'Kami meminta logistik menelusuri paket.',
            'consequence' => 'Penelusuran memastikan posisi tetapi membutuhkan waktu.',
            'evaluation' => 'Pantau status dan hubungi pelanggan; eskalasi jika belum bergerak.',
            'closing' => 'Terima kasih atas kesabaran Anda.', 'preview_opened_after_last_edit' => true,
        ])->assertOk()->assertJsonPath('completed', true)->assertJsonPath('stars', 3)->assertJsonPath('assessment_mode', 'claude_contextual');

        $this->assertSame('passed', SimulationSession::findOrFail($id)->status);
        $this->assertDatabaseCount('simulation_messages', 11);
        Http::assertSentCount(18);
        Http::assertSent(fn ($request) => $request->url() === self::ENDPOINT
            && $request->hasHeader('x-api-key', 'sk-db-test-only')
            && $request->hasHeader('anthropic-version', '2023-06-01')
            && $request['model'] === 'anthropic/claude-haiku-5.5'
            && $request['max_tokens'] === 256
            && str_contains($request['system'], 'Kompetensi aktif')
            && str_contains($request['system'], 'additionalProperties')
            && $request['messages'][0]['role'] === 'user'
            && str_contains($request['messages'][0]['content'], 'Kompetensi uji 0'));
    }

    public function test_customer_answers_multiple_questions_without_skipping_competencies(): void
    {
        $reply = 'Nama saya Budi Santoso. Saya memesan Printer Canon PIXMA pada 14 September 2026.';
        $followup = 'Maaf, saya tidak mengetahui penyebab keterlambatannya. Mohon diperiksa.';
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push($this->response(['evaluation' => 'incomplete', 'variant' => 0, 'customer_reply' => $reply]))
            ->push($this->response(['customer_reply' => $reply]))
            ->push($this->response(['evaluation' => 'incomplete', 'variant' => 0, 'customer_reply' => $followup]))
            ->push($this->response(['customer_reply' => $followup]))]);
        $id = $this->start();

        $this->chat($id, 'Siapa nama Bapak, produk apa yang dipesan, dan kapan memesannya?')
            ->assertOk()->assertJsonPath('customer_reply', $reply)
            ->assertJsonPath('state.current_step', 0)->assertJsonPath('state.mistakes', 0);
        $this->chat($id, 'Apakah Bapak mengetahui penyebab keterlambatannya?')
            ->assertOk()->assertJsonPath('customer_reply', $followup)
            ->assertJsonPath('state.current_step', 0)->assertJsonPath('state.order_details', null);

        $this->getJson("/api/simulation/{$id}/status")->assertOk()
            ->assertJsonPath('history.0.customer_reply', $reply)
            ->assertJsonPath('history.1.customer_reply', $followup);
        Http::assertSentCount(4);
        Http::assertSent(fn ($request) => str_contains($request['system'], 'Jawab SEMUA pertanyaan relevan')
            && str_contains($request['messages'][0]['content'], $reply)
            && str_contains($request['messages'][0]['content'], 'Apakah Bapak mengetahui penyebab keterlambatannya?'));
    }

    public function test_customer_still_answers_before_data_lookup_without_advancing(): void
    {
        $reply = 'Saya memesan Printer Canon PIXMA. Sampai sekarang barangnya belum saya terima.';
        Http::fake([self::ENDPOINT => Http::response($this->response([
            'evaluation' => 'passed', 'variant' => 0, 'customer_reply' => $reply,
        ]))]);
        $id = $this->start();
        SimulationSession::findOrFail($id)->update(['current_step' => 4]);

        $this->chat($id, 'Boleh konfirmasi barang yang belum Bapak terima?')->assertOk()
            ->assertJsonPath('customer_reply', $reply)
            ->assertJsonPath('evaluation', 'incomplete')
            ->assertJsonPath('state.current_step', 4)
            ->assertJsonPath('state.order_found', false)
            ->assertJsonPath('state.mistakes', 0)
            ->assertJsonPath('feedback', 'Gunakan Cek Data sebelum menjelaskan hasil pemeriksaan.');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => (json_decode($request['messages'][0]['content'], true)['cek_data_selesai'] ?? null) === false);
    }

    #[DataProvider('failedResponses')]
    public function test_failed_ai_response_returns_503_without_advancing_or_retrying(int $status, array $body): void
    {
        Http::fake([self::ENDPOINT => Http::response($body, $status)]);
        $id = $this->start();

        $this->chat($id)->assertServiceUnavailable();

        Http::assertSentCount(1);
        $this->assertDatabaseCount('simulation_messages', 0);
        $this->assertDatabaseHas('simulation_sessions', ['id' => $id, 'current_step' => 0, 'mistakes' => 0]);
    }

    public static function failedResponses(): array
    {
        return [
            'upstream error' => [503, []],
            'insufficient balance' => [402, []],
            'truncated' => [200, ['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"evaluation":"passed","variant":0}']]]],
            'not valid JSON' => [200, ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'not JSON']]]],
            'missing customer reply' => [200, ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"evaluation":"passed","variant":0}']]]],
            'empty customer reply' => [200, ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"evaluation":"passed","variant":0,"customer_reply":"   "}']]]],
            'invalid variant' => [200, ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"evaluation":"passed","variant":7,"customer_reply":"Baik."}']]]],
        ];
    }

    public function test_rate_limit_returns_429_without_advancing_or_retrying(): void
    {
        Http::fake([self::ENDPOINT => Http::response([], 429, ['Retry-After' => '45'])]);
        $id = $this->start();

        $this->chat($id)->assertTooManyRequests()->assertHeader('Retry-After', '45');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('simulation_messages', 0);
        $this->assertDatabaseHas('simulation_sessions', ['id' => $id, 'current_step' => 0, 'mistakes' => 0]);
    }

    public function test_truncated_response_diagnostic_reports_only_safe_metadata(): void
    {
        Http::fake([self::ENDPOINT => Http::response([
            'stop_reason' => 'max_tokens',
            'usage' => ['input_tokens' => 2100, 'output_tokens' => 1024],
            'content' => [['type' => 'text', 'text' => 'PRIVATE CONTENT MUST NOT APPEAR']],
        ])]);
        try {
            app(ClaudeClient::class)->evaluate('test', '{}', []);
            $this->fail('Truncated response should fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Incomplete Claude response. stop_reason=max_tokens; input_tokens=2100; output_tokens=1024; content_blocks=1', $e->getMessage());
            $this->assertStringNotContainsString('PRIVATE', $e->getMessage());
        }
        Http::assertSentCount(1);
    }
}
