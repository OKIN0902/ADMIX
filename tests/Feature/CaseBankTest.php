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
    public function test_twenty_unique_cases_and_idempotent_start(): void
    {
        Sanctum::actingAs(User::factory()->create());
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
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/simulation/start', ['retry_of' => $old->id])->assertNotFound();
    }
}
