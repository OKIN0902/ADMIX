<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GeminiClient
{
    public function evaluate(string $system, string $userJson, array $schema): array
    {
        $key = config('gemini.api_key');
        if (!is_string($key) || trim($key) === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $model = (string) config('gemini.model');
        $response = Http::withHeaders(['x-goog-api-key' => $key])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout((int) config('gemini.timeout'))
            ->post(rtrim((string) config('gemini.base_url'), '/').'/models/'.rawurlencode($model).':generateContent', [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $userJson]]]],
                'generationConfig' => [
                    'temperature' => 0,
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => $schema,
                ],
            ]);

        if ($response->status() === 429) {
            $retryAfter = $response->header('Retry-After');
            $seconds = is_string($retryAfter) && ctype_digit($retryAfter)
                ? min(max((int) $retryAfter, 1), 3600) : 60;
            throw new HttpException(429, 'Kuota AI sedang penuh. Silakan coba lagi.', null, ['Retry-After' => (string) $seconds]);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Gemini API returned HTTP '.$response->status().'.');
        }

        $body = $response->json();
        $candidate = $body['candidates'][0] ?? null;
        if (!is_array($candidate) || ($candidate['finishReason'] ?? null) !== 'STOP'
            || !is_array($candidate['content']['parts'] ?? null)) {
            throw new RuntimeException('Incomplete Gemini response.');
        }

        $parts = array_filter(array_map(
            fn ($part) => is_array($part) && is_string($part['text'] ?? null) ? $part['text'] : '',
            $candidate['content']['parts']
        ), fn ($text) => $text !== '');
        if ($parts === []) {
            throw new RuntimeException('Gemini response has no text.');
        }

        $result = json_decode(implode('', $parts), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($result)) {
            throw new RuntimeException('Gemini response is not a JSON object.');
        }

        return $result;
    }
}
