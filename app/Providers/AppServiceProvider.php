<?php

namespace App\Providers;

use App\Services\AssessmentClient;
use App\Services\ClaudeClient;
use App\Services\GeminiClient;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AssessmentClient::class, function ($app): AssessmentClient {
            return match (config('ai.provider')) {
                'gemini' => $app->make(GeminiClient::class),
                'claude' => $app->make(ClaudeClient::class),
                default => throw new RuntimeException('Unsupported AI_PROVIDER.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
