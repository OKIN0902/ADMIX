<?php

namespace Tests\Feature;

use App\Models\SimulationSession;
use App\Models\User;
use App\Services\SimulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LetterAssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // These feature tests validate simulation/assessment behavior, not production rate limits.
        // Keep route throttling covered separately; do not let shared test IP/user keys cause 429s.
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['simulation_cases' => [SimulationService::legacyCase()]]);
    }

    private function context(): array
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"evaluation":"passed","variant":0,"customer_reply":"Baik, terima kasih."}']]]]]])]);
        $id = $this->postJson('/api/simulation/start')->assertCreated()->json('state.session_id');
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $this->postJson("/api/simulation/$id/order", ['code' => 'ADM-260914', 'request_id' => (string) Str::uuid()])->assertOk();
            }
            $this->postJson("/api/simulation/$id/chat", ['message' => 'Kompetensi uji '.$i, 'request_id' => (string) Str::uuid()])->assertOk();
        }
        $logId = (string) Str::uuid();
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(array_fill_keys(
            ['complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok'], true
        ))]]]]]])]);
        $this->postJson("/api/simulation/$id/logbook", [
            'request_id' => $logId, 'customer_name' => 'Budi Santoso', 'phone_number' => '081200001234',
            'order_code' => 'ADM-260914', 'complaint' => 'Terlambat tiga hari, belum diterima.',
            'inquiry_result' => 'Tertahan sortir di Surabaya.', 'alternative_1' => 'Meminta logistik menelusuri paket.',
            'alternative_2' => 'Eskalasi ke supervisor.', 'comparison' => 'Logistik menelusuri posisi tetapi butuh waktu; eskalasi mempercepat koordinasi namun belum menjamin tiba.',
            'selected_alternative' => 1, 'follow_up_completed' => false,
        ])->assertOk()->assertJsonPath('can_open_stage_3', true);

        return [$id, $logId];
    }

    private function answer(string $logId): array
    {
        return ['request_id' => (string) Str::uuid(), 'logbook_request_id' => $logId,
            'recipient' => 'Bapak Budi Santoso', 'opening' => 'Kami mohon maaf atas ketidaknyamanan.',
            'problem_explanation' => 'Pesanan terlambat tiga hari, tertahan sortir di Surabaya.',
            'follow_up_explanation' => 'Kami meminta logistik menelusuri paket.',
            'consequence' => 'Penelusuran membantu memastikan posisi tetapi membutuhkan waktu.',
            'evaluation' => 'Pantau status pengiriman dan hubungi pelanggan; eskalasi jika belum bergerak.',
            'closing' => 'Terima kasih atas kesabaran Anda.', 'preview_opened_after_last_edit' => true];
    }

    private function ai(array $overrides = []): void
    {
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(array_replace(array_fill_keys(
            ['opening_ok', 'problem_ok', 'closing_ok', 'implementation_present', 'implementation_relevant', 'implementation_consequences', 'evaluation_present', 'evaluation_monitoring', 'evaluation_follow_up'], true
        ), $overrides))]]]]]])]);
    }

    public function test_context_score_and_idempotency(): void
    {
        [$id, $logId] = $this->context();
        $this->ai();
        $body = $this->answer($logId);
        $this->postJson("/api/simulation/$id/letter", $body)->assertOk()
            ->assertJsonPath('indicator_3', 3)->assertJsonPath('indicator_4', 3)->assertJsonPath('completed', true);
        Http::assertSent(fn ($req) => str_contains($req['contents'][0]['parts'][0]['text'] ?? '', 'Meminta logistik menelusuri paket.')
            && str_contains($req['contents'][0]['parts'][0]['text'] ?? '', 'Kompetensi uji 7'));
        $this->postJson("/api/simulation/$id/letter", $body)->assertOk();
        $this->assertSame(1, SimulationSession::findOrFail($id)->messages()->where('kind', 'letter')->count());
        $this->postJson("/api/simulation/$id/letter", array_replace($body, ['opening' => 'Lain']))->assertConflict();
    }

    public function test_partial_score_and_context_gate(): void
    {
        [$id, $logId] = $this->context();
        $this->ai(['evaluation_follow_up' => false]);
        $this->postJson("/api/simulation/$id/letter", $this->answer($logId))->assertOk()
            ->assertJsonPath('stars', 2)->assertJsonPath('completed', false);
        $this->postJson("/api/simulation/$id/letter", $this->answer((string) Str::uuid()))->assertConflict();
        $this->postJson("/api/simulation/$id/letter", array_replace($this->answer($logId), ['recipient' => 'Orang lain']))->assertOk()
            ->assertJsonPath('basic_valid', false)->assertJsonPath('stars', 0);
        $this->postJson("/api/simulation/$id/letter", array_replace($this->answer($logId), ['preview_opened_after_last_edit' => false]))->assertUnprocessable();
    }

    public function test_outage_does_not_record_and_ownership_is_enforced(): void
    {
        [$id, $logId] = $this->context();
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response([], 503)]);
        $this->postJson("/api/simulation/$id/letter", $this->answer($logId))->assertServiceUnavailable();
        $this->assertSame(0, SimulationSession::findOrFail($id)->messages()->where('kind', 'letter')->count());
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->postJson("/api/simulation/$id/letter", $this->answer($logId))->assertNotFound();
    }
}
