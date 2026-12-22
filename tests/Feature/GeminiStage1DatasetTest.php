<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class GeminiStage1DatasetTest extends TestCase
{
    public function test_160_examples_can_be_validated_without_calling_gemini(): void
    {
        $status = Artisan::call('admix:evaluate-gemini', [
            '--dry-run' => true,
            '--limit' => 160,
            '--delay-ms' => 0,
        ]);

        $this->assertSame(0, $status, Artisan::output());
        $this->assertStringContainsString('Selected 160 / 160 examples', Artisan::output());
        $this->assertStringContainsString('no API requests', Artisan::output());
    }

    public function test_invalid_options_fail_without_calling_gemini(): void
    {
        $status = Artisan::call('admix:evaluate-gemini', [
            '--limit' => 161,
            '--dry-run' => true,
        ]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('Options invalid', Artisan::output());
    }

    public function test_can_preview_one_competency_only(): void
    {
        $status = Artisan::call('admix:evaluate-gemini', [
            '--dry-run' => true,
            '--step' => 4,
            '--limit' => 20,
        ]);

        $this->assertSame(0, $status, Artisan::output());
        $this->assertStringContainsString('Selected 20 / 160 examples', Artisan::output());
        $this->assertStringContainsString('S4-P-01', Artisan::output());
    }
}
