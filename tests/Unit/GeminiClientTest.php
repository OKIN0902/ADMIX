<?php

namespace Tests\Unit;

use App\Services\GeminiClient;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GeminiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'gemini.api_key' => 'test-api-key',
            'gemini.model' => 'test-model',
            'gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'gemini.timeout' => 5,
        ]);
    }

    private function validResponse(): array
    {
        return [
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => '{"evaluation":"passed","variant":0}']]],
            ]],
        ];
    }

    private function evaluate(): array
    {
        return app(GeminiClient::class)->evaluate(
            'Menilai kompetensi aktif.',
            '{"pesan_siswa":"Boleh saya tahu nama Bapak?"}',
            ['type' => 'object']
        );
    }

    public function test_recovers_from_transient_503_without_changing_payload(): void
    {
        Http::fakeSequence()
            ->push([], 503)
            ->push([], 503)
            ->push($this->validResponse(), 200);

        $this->assertSame(['evaluation' => 'passed', 'variant' => 0], $this->evaluate());
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/models/test-model:generateContent')
            && $request['generationConfig']['temperature'] === 0);
    }

    public function test_stops_after_three_503_responses(): void
    {
        Http::fakeSequence()->push([], 503)->push([], 503)->push([], 503);

        try {
            $this->evaluate();
            $this->fail('Expected unavailable Gemini to raise an exception.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gemini API returned HTTP 503.', $exception->getMessage());
        }

        Http::assertSentCount(3);
    }

    public function test_does_not_retry_quota_error(): void
    {
        Http::fakeSequence()->push([], 429, ['Retry-After' => '45']);

        try {
            $this->evaluate();
            $this->fail('Expected a quota error.');
        } catch (HttpException $exception) {
            $this->assertSame(429, $exception->getStatusCode());
            $this->assertSame('45', $exception->getHeaders()['Retry-After']);
        }

        Http::assertSentCount(1);
    }

    public function test_does_not_retry_non_transient_client_error(): void
    {
        Http::fakeSequence()->push([], 400);

        try {
            $this->evaluate();
            $this->fail('Expected invalid request to raise an exception.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gemini API returned HTTP 400.', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }
}
