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

class LogbookAssessmentTest extends TestCase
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

    private function createPassedSession(): int
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"evaluation":"passed","variant":0,"customer_reply":"Baik, terima kasih."}']]]]]])]);
        $id = $this->postJson('/api/simulation/start')->assertCreated()->json('state.session_id');
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $this->postJson("/api/simulation/$id/order", ['code' => 'ADM-260914', 'request_id' => (string) Str::uuid()])->assertOk();
            }
            $this->postJson("/api/simulation/$id/chat", ['message' => 'Pesan uji kompetensi '.$i, 'request_id' => (string) Str::uuid()])->assertOk();
        }

        return $id;
    }

    private function answers(): array
    {
        return ['request_id' => (string) Str::uuid(), 'customer_name' => 'Budi Santoso',
            'phone_number' => '0812 0000 1234', 'order_code' => 'adm-260914',
            'complaint' => 'Paket belum sampai, terlambat 3 hari.',
            'inquiry_result' => 'Paket tertahan penyortiran di Surabaya.',
            'alternative_1' => 'Minta logistik menelusuri paket.',
            'alternative_2' => 'Eskalasi kendala ke supervisor.',
            'comparison' => 'Logistik memastikan posisi tetapi butuh waktu; eskalasi mempercepat koordinasi namun belum menjamin tiba.',
            'selected_alternative' => 1, 'follow_up_completed' => false];
    }

    private function ai(array $overrides = []): void
    {
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(array_replace(array_fill_keys(
            ['complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok'], true), $overrides))]]]]]])]);
    }

    public function test_contextual_result_and_idempotent_retry(): void
    {
        $id = $this->createPassedSession();
        $this->ai();
        $answers = $this->answers();
        $this->postJson("/api/simulation/$id/logbook", $answers)->assertOk()
            ->assertJsonPath('notes_valid', true)->assertJsonPath('stars', 3)
            ->assertJsonPath('can_open_stage_3', true);
        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'] ?? '', 'Surabaya')
            && str_contains($request['contents'][0]['parts'][0]['text'] ?? '', 'Pesan uji kompetensi 7'));
        $this->postJson("/api/simulation/$id/logbook", $answers)->assertOk()->assertJsonPath('stars', 3);
        $this->assertSame(1, SimulationSession::findOrFail($id)->messages()->where('kind', 'logbook')->count());
        $this->postJson("/api/simulation/$id/logbook", array_replace($answers, ['comparison' => 'berbeda']))->assertConflict();
    }

    public function test_no_unlock_for_invalid_notes_or_choice(): void
    {
        $id = $this->createPassedSession();
        $this->ai();
        $this->postJson("/api/simulation/$id/logbook", array_replace($this->answers(), ['selected_alternative' => 0]))
            ->assertOk()->assertJsonPath('stars', 2)->assertJsonPath('can_open_stage_3', false);
        $this->postJson("/api/simulation/$id/logbook", array_replace($this->answers(), ['customer_name' => 'Salah']))
            ->assertOk()->assertJsonPath('notes_valid', false)->assertJsonPath('stars', 0);
        $this->ai(['inquiry_ok' => false]);
        $this->postJson("/api/simulation/$id/logbook", $this->answers())
            ->assertOk()->assertJsonPath('stars', 0)->assertJsonPath('notes_valid', false);
    }

    public function test_ai_error_does_not_record_attempt_and_other_user_is_denied(): void
    {
        $id = $this->createPassedSession();
        Http::swap(new Factory);
        Http::fake(['*:generateContent' => Http::response([], 503)]);
        $this->postJson("/api/simulation/$id/logbook", $this->answers())->assertServiceUnavailable();
        $this->assertSame(0, SimulationSession::findOrFail($id)->messages()->where('kind', 'logbook')->count());
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->postJson("/api/simulation/$id/logbook", $this->answers())->assertNotFound();
        $active = $this->postJson('/api/simulation/start')->assertCreated()->json('state.session_id');
        $this->postJson("/api/simulation/$active/logbook", $this->answers())->assertConflict();
    }
}
