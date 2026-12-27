<?php

namespace Tests\Feature;

use App\Models\SimulationSession;
use App\Models\User;
use App\Services\CaseBank;
use App\Services\GeminiService;
use App\Services\SimulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfficialThirtyCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_catalog_contains_all_cases_and_exact_evidence_references(): void
    {
        $bank = CaseBank::active();
        $this->assertCount(30, $bank);
        $this->assertSame(range(1, 30), array_map(fn ($case) => (int) substr($case['case_code'], -2), $bank));
        $this->assertSame(59, array_sum(array_map(fn ($case) => count($case['evidence']), $bank)));
        foreach ($bank as $case) {
            $this->assertSame('', $case['phone_number']);
            $this->assertSame('excel-30-20261227', $case['catalog_version']);
            $this->assertNotEmpty($case['customer_context']);
            foreach ($case['evidence'] as $item) {
                $this->assertNotEmpty($item['content']);
                $this->assertStringStartsWith('res://art/case_evidence/'.$case['case_code'].'/', $item['path']);
            }
        }
        $case = $bank[17];
        $this->assertSame('CART-102', $case['order_code']);
        $this->assertStringContainsString('belum ada pembayaran atau nomor pesanan', $case['complaint']);
        $this->assertStringContainsString('Pembayaran: Belum dibayar', $case['shipping_status']);
        $this->assertStringNotContainsString('ORD-102', json_encode($case));
        $this->assertSame('CHAT-091', $bank[6]['order_code']);
        $this->assertSame('SERV-025', $bank[9]['order_code']);
        $this->assertSame('SERV-100', $bank[15]['order_code']);
    }

    public function test_old_database_override_cannot_restore_obsolete_payment_case(): void
    {
        $old = config('simulation_cases')[17];
        unset($old['catalog_version']);
        $old['order_code'] = 'ORD-102';
        DB::table('case_overrides')->insert(['case_code' => 'ADMIX-18', 'payload' => json_encode($old), 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame('CART-102', collect(CaseBank::active())->firstWhere('case_code', 'ADMIX-18')['order_code']);
    }

    public function test_cart_reference_lookup_and_eleven_check_stage_unlocks_logbook_without_invented_phone(): void
    {
        $case = config('simulation_cases')[17];
        $mock = \Mockery::mock(GeminiService::class);
        $mock->shouldReceive('evaluate')->andReturn(['evaluation' => 'passed', 'variant' => 0, 'customer_reply' => 'Baik.']);
        $mock->shouldReceive('evaluateLogbook')->once()->andReturn(array_fill_keys(['complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok'], true));
        $service = new SimulationService($mock);
        $user = User::factory()->create(['role' => 'murid']);
        $session = SimulationSession::create(['user_id' => $user->id, 'case_code' => $case['case_code'], 'case_snapshot' => $case, 'current_step' => 4, 'mistakes' => 0, 'order_found' => false, 'status' => 'active', 'stars' => 0]);
        $bad = $service->order($user->id, $session->id, (string) Str::uuid(), 'ORD-102');
        $this->assertFalse($bad['state']['order_found']);
        $good = $service->order($user->id, $session->id, (string) Str::uuid(), 'CART-102');
        $this->assertTrue($good['state']['order_found']);
        $this->assertSame('CART-102', $good['state']['order_details']['order_code']);
        $session->update(['current_step' => 11, 'status' => 'passed', 'stars' => 3]);
        $result = $service->logbook($user->id, $session->id, (string) Str::uuid(), [
            'customer_name' => $case['customer_name'], 'phone_number' => 'Tidak disebutkan dalam soal', 'order_code' => 'CART-102',
            'complaint' => 'Pemesanan stapler gagal.', 'inquiry_result' => 'Belum dibayar dan belum ada nomor pesanan.',
            'alternative_1' => 'Periksa error situs.', 'alternative_2' => 'Bantu kanal resmi alternatif.', 'comparison' => 'Perbaikan sistem perlu waktu; kanal alternatif harus diverifikasi.',
            'selected_alternative' => 1, 'follow_up_completed' => false,
        ]);
        $this->assertTrue($result['can_open_stage_3']);
    }
}
