<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiStage1DatasetTest extends TestCase
{
    private function dataset(): array
    {
        return json_decode(
            (string) file_get_contents(base_path('tests/Fixtures/gemini_stage1_160.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function test_160_examples_can_be_validated_without_calling_gemini(): void
    {
        Http::fake();
        $status = Artisan::call('admix:evaluate-gemini', [
            '--dry-run' => true,
            '--limit' => 160,
            '--delay-ms' => 0,
        ]);

        $this->assertSame(0, $status);
        $dataset = $this->dataset();
        $this->assertCount(160, $dataset);
        $this->assertCount(160, array_unique(array_column($dataset, 'id')));

        foreach (range(1, 8) as $step) {
            $items = array_values(array_filter($dataset, fn ($item) => $item['step'] === $step));
            $this->assertCount(20, $items);
            foreach (['passed' => 8, 'incomplete' => 8, 'failed' => 4] as $label => $expected) {
                $this->assertCount($expected, array_filter($items, fn ($item) => $item['expected'] === $label));
            }
        }
        Http::assertNothingSent();
    }

    public function test_invalid_options_fail_without_calling_gemini(): void
    {
        Http::fake();
        $status = Artisan::call('admix:evaluate-gemini', [
            '--limit' => 161,
            '--dry-run' => true,
        ]);

        $this->assertSame(1, $status);
        Http::assertNothingSent();
    }

    public function test_can_preview_one_competency_only(): void
    {
        Http::fake();
        $status = Artisan::call('admix:evaluate-gemini', [
            '--dry-run' => true,
            '--step' => 4,
            '--limit' => 20,
        ]);

        $this->assertSame(0, $status);
        $selected = array_values(array_filter($this->dataset(), fn ($item) => $item['step'] === 4));
        $this->assertCount(20, $selected);
        $this->assertContains('S4-P-01', array_column($selected, 'id'));
        Http::assertNothingSent();
    }
}
