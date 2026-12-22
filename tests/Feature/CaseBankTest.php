<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\SimulationSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CaseBankTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // This test intentionally starts 20 sessions and repeats requests to
        // verify idempotency. The rate limiter is not what this test measures.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_twenty_unique_cases_and_idempotent_start(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $bank = config('simulation_cases');
        $this->assertCount(20, $bank);
        foreach ($bank as $index => $case) {
            $this->assertSame('nomor pesanan', $case['reference_label']);
            $this->assertSame(sprintf('ORD-%03d', 85 + $index), $case['order_code']);
        }

        $codes = [];
        for ($i = 0; $i < 20; $i++) {
            $uuid = (string) Str::uuid();
            $state = $this->postJson('/api/simulation/start', ['request_id' => $uuid])->assertCreated()
                ->assertJsonPath('state.order_details', null)->assertJsonPath('state.evidence', [])->json('state');
            $codes[] = $state['case_code'];
            $this->postJson('/api/simulation/start', ['request_id' => $uuid])->assertCreated()
                ->assertJsonPath('state.session_id', $state['session_id']);
            $this->getJson('/api/simulation/'.$state['session_id'].'/status')->assertOk()->assertJsonPath('state.case_code', $state['case_code']);
        }
        $this->assertCount(20, array_unique($codes));
        $this->assertDatabaseCount('simulation_sessions', 20);
        $old = SimulationSession::first();
        $old->update(['status' => 'failed']);
        $this->postJson('/api/simulation/start', ['retry_of' => $old->id, 'request_id' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('state.case_code', $old->case_code);
        $this->assertEquals($old->case_snapshot, SimulationSession::latest('id')->first()->case_snapshot);
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->postJson('/api/simulation/start', ['retry_of' => $old->id])->assertNotFound();
    }

    public function test_order_case_uses_same_snapshot_across_three_stages(): void
    {
        $case = collect(config('simulation_cases'))->firstWhere('case_code', 'ADMIX-18');
        config(['simulation_cases' => [$case]]);
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory());
        \Illuminate\Support\Facades\Http::fake(['*:generateContent' => \Illuminate\Support\Facades\Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"evaluation":"passed","variant":0}']] ]] ]])]);
        $id = $this->postJson('/api/simulation/start', ['request_id' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('state.case_code', 'ADMIX-18')->json('state.session_id');
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $this->postJson("/api/simulation/$id/order", ['code' => 'ORD-102', 'request_id' => (string) Str::uuid()])
                    ->assertOk()->assertJsonPath('state.order_details.order_code', 'ORD-102')
                    ->assertJsonCount(2, 'state.evidence');
            }
            $this->postJson("/api/simulation/$id/chat", ['message' => 'Kompetensi uji '.$i, 'request_id' => (string) Str::uuid()])->assertOk();
        }
        $this->getJson("/api/simulation/$id/status")->assertOk()->assertJsonPath('state.status', 'passed');
        $this->assertSame('ADMIX-18', SimulationSession::findOrFail($id)->case_snapshot['case_code']);
        $logId = (string) Str::uuid();
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory());
        \Illuminate\Support\Facades\Http::fake(['*:generateContent' => \Illuminate\Support\Facades\Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(array_fill_keys(
                ['complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok'], true))]] ]] ]])]);
        $this->postJson("/api/simulation/$id/logbook", [
            'request_id' => $logId, 'customer_name' => $case['customer_name'], 'phone_number' => $case['phone_number'],
            'order_code' => 'ORD-102', 'complaint' => 'Status pembayaran pesanan belum terverifikasi meskipun rekening telah terdebit.',
            'inquiry_result' => 'ORD-102 berisi 12 stapler dengan subtotal Rp384.000; gateway masih pending, tetapi mutasi rekening menunjukkan debit Rp384.000 dan rekonsiliasi belum selesai.',
            'alternative_1' => 'Koordinasi tim digital untuk memeriksa log error.',
            'alternative_2' => 'Bantu pemesanan melalui kanal resmi alternatif.',
            'comparison' => 'Perbaikan sistem mengatasi gangguan tetapi perlu waktu; kanal alternatif membantu pemenuhan tetapi perlu konfirmasi.',
            'selected_alternative' => 1, 'follow_up_completed' => false,
        ])->assertOk()->assertJsonPath('stars', 3)->assertJsonPath('can_open_stage_3', true);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) =>
            str_contains($request['contents'][0]['parts'][0]['text'] ?? '', 'ORD-102'));
        // Even a catalog edit must not alter the case already being played.
        config(['simulation_cases' => []]);
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory());
        \Illuminate\Support\Facades\Http::fake(['*:generateContent' => \Illuminate\Support\Facades\Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(array_fill_keys(
                ['opening_ok', 'problem_ok', 'closing_ok', 'implementation_present', 'implementation_relevant',
                 'implementation_consequences', 'evaluation_present', 'evaluation_monitoring', 'evaluation_follow_up'], true))]] ]] ]])]);
        $this->postJson("/api/simulation/$id/letter", [
            'request_id' => (string) Str::uuid(), 'logbook_request_id' => $logId, 'recipient' => 'Bagas Firmansyah',
            'opening' => 'Kami mohon maaf atas kendala pemesanan.',
            'problem_explanation' => 'Checkout gagal dan belum ada pembayaran atau nomor pesanan.',
            'follow_up_explanation' => 'Kami berkoordinasi dengan tim digital untuk meninjau log error.',
            'consequence' => 'Pemeriksaan membantu menemukan masalah, tetapi memerlukan waktu.',
            'evaluation' => 'Pantau keberhasilan checkout tanpa pembayaran ganda; eskalasi bila belum pulih.',
            'closing' => 'Terima kasih atas kesabaran Anda.', 'preview_opened_after_last_edit' => true,
        ])->assertOk()->assertJsonPath('completed', true);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) =>
            str_contains($request['contents'][0]['parts'][0]['text'] ?? '', 'ORD-102')
            && str_contains($request['contents'][0]['parts'][0]['text'] ?? '', 'Koordinasi tim digital'));
    }
}
