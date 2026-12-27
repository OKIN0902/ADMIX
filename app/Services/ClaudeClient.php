<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ClaudeClient implements AssessmentClient
{
    public function evaluate(string $system, string $userJson, array $schema): array
    {
        $key = config('claude.api_key');
        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('DATABYTE_API_KEY is not configured.');
        }

        $schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        // DataByte accepts Anthropic Messages. Keep the schema in the trusted
        // system prompt and let the existing assessment services validate it.
        // No automatic retries: a disconnected paid request may still be billed.
        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout((int) config('claude.timeout'))
            ->post('https://ai.databyte.co.id/gateway/v1/messages', [
                'model' => config('claude.model'),
                'max_tokens' => (int) config('claude.max_tokens'),
                'temperature' => 0,
                'system' => $system."\nKembalikan hanya objek JSON yang memenuhi skema berikut, tanpa teks tambahan: ".$schemaJson,
                'messages' => [['role' => 'user', 'content' => $userJson]],
            ]);

        if ($response->status() === 429) {
            $retryAfter = $response->header('Retry-After');
            $seconds = is_string($retryAfter) && ctype_digit($retryAfter)
                ? min(max((int) $retryAfter, 1), 3600) : 60;
            throw new HttpException(429, 'Kuota AI sedang penuh. Silakan coba lagi.', null, ['Retry-After' => (string) $seconds]);
        }

        if ($response->status() === 402) {
            throw new HttpException(503, 'Saldo AI tidak mencukupi. Hubungi administrator.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Claude API returned HTTP '.$response->status().'.');
        }

        $body = $response->json();
        if (! is_array($body) || ($body['stop_reason'] ?? null) !== 'end_turn' || ! is_array($body['content'] ?? null)) {
            $reason = is_string($body['stop_reason'] ?? null) && preg_match('/\A[a-z_]{1,40}\z/', $body['stop_reason']) === 1
                ? $body['stop_reason'] : 'missing_or_invalid';
            $input = is_int($body['usage']['input_tokens'] ?? null) ? max(0, $body['usage']['input_tokens']) : 0;
            $output = is_int($body['usage']['output_tokens'] ?? null) ? max(0, $body['usage']['output_tokens']) : 0;
            $blocks = is_array($body['content'] ?? null) ? count($body['content']) : 0;
            throw new RuntimeException('Incomplete Claude response. stop_reason='.$reason
                .'; input_tokens='.$input.'; output_tokens='.$output.'; content_blocks='.$blocks);

        }

        $parts = array_filter(array_map(
            fn ($block) => is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null) ? $block['text'] : '',
            $body['content']
        ), fn ($text) => $text !== '');
        $text = trim(implode('', $parts));
        if (preg_match('/\A```(?:json)?\s*(.*?)\s*```\z/is', $text, $matches) === 1) {
            $text = $matches[1];
        }

        $result = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($result) || ! str_starts_with(ltrim($text), '{')) {
            throw new RuntimeException('Claude response is not a JSON object.');
        }

        return $result;
    }
}
