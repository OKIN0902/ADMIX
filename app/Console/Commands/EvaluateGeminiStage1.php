<?php

namespace App\Console\Commands;

use App\Services\GeminiService;
use App\Services\SimulationService;
use Illuminate\Console\Command;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class EvaluateGeminiStage1 extends Command
{
    protected $signature = 'admix:evaluate-ai
        {--limit=10 : Maximum examples to send (1-160)}
        {--offset=0 : Skip examples after filtering}
        {--step=0 : Only competency number 1-8; 0 for all}
        {--delay-ms=1500 : Delay between real API requests}
        {--dry-run : Validate and preview selected examples without API requests}';

    protected $aliases = ['admix:evaluate-gemini'];

    protected $description = 'Evaluate the configured AI provider against 160 labeled Stage 1 fixtures.';

    public function handle(GeminiService $gemini): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $offset = filter_var($this->option('offset'), FILTER_VALIDATE_INT);
        $step = filter_var($this->option('step'), FILTER_VALIDATE_INT);
        $delayMs = filter_var($this->option('delay-ms'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 160
            || $offset === false || $offset < 0 || $offset > 159
            || $step === false || $step < 0 || $step > 8
            || $delayMs === false || $delayMs < 0 || $delayMs > 60000) {
            $this->error('Options invalid: limit 1-160, offset 0-159, step 0-8, delay-ms 0-60000.');

            return self::FAILURE;
        }

        $path = base_path('tests/Fixtures/gemini_stage1_160.json');
        if (! is_file($path)) {
            $this->error('Evaluation dataset is missing.');

            return self::FAILURE;
        }

        try {
            $dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $steps = (new ReflectionClass(SimulationService::class))
                ->getReflectionConstant('STEPS')->getValue();
        } catch (Throwable $e) {
            $this->error('Could not load evaluation fixtures or Stage 1 rubrics: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! is_array($dataset) || count($dataset) !== 160 || count($steps) !== 8) {
            $this->error('Expected exactly 160 examples and eight Stage 1 competencies.');

            return self::FAILURE;
        }

        $ids = [];
        $counts = [];
        foreach ($dataset as $item) {
            if (! is_array($item) || ! is_string($item['id'] ?? null)
                || ! is_int($item['step'] ?? null) || $item['step'] < 1 || $item['step'] > 8
                || ! is_string($item['message'] ?? null) || trim($item['message']) === ''
                || ! in_array($item['expected'] ?? null, ['passed', 'incomplete', 'failed'], true)
                || ! is_array($item['history'] ?? null)
                || isset($ids[$item['id']])) {
                $this->error('Invalid or duplicated fixture row.');

                return self::FAILURE;
            }
            $ids[$item['id']] = true;
            $counts[$item['step']][$item['expected']] = ($counts[$item['step']][$item['expected']] ?? 0) + 1;
        }

        for ($i = 1; $i <= 8; $i++) {
            if (($counts[$i]['passed'] ?? 0) !== 8
                || ($counts[$i]['incomplete'] ?? 0) !== 8
                || ($counts[$i]['failed'] ?? 0) !== 4) {
                $this->error('Fixture balance mismatch for competency '.$i.'.');

                return self::FAILURE;
            }
        }

        $selected = array_values(array_filter($dataset, fn ($item) => $step === 0 || $item['step'] === $step));
        $selected = array_slice($selected, $offset, $limit);
        if ($selected === []) {
            $this->error('No examples match the requested selection.');

            return self::FAILURE;
        }

        $this->info('Selected '.count($selected).' / 160 examples, model='.(config('ai.provider') === 'claude' ? config('claude.model') : config('gemini.model'))
            .', step='.($step ?: 'all').', offset='.$offset.'.');
        if ($this->option('dry-run')) {
            foreach ($selected as $item) {
                $this->line($item['id'].' | '.$item['expected'].' | '.$item['message']);
            }
            $this->info('Dry run passed: no API requests and no files written.');

            return self::SUCCESS;
        }

        $directory = storage_path('app/ai-evaluations');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('Could not create evaluation report directory.');

            return self::FAILURE;
        }
        $filename = 'stage1-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.csv';
        $report = $directory.DIRECTORY_SEPARATOR.$filename;
        $file = fopen($report, 'wb');
        if ($file === false) {
            $this->error('Could not write evaluation report.');

            return self::FAILURE;
        }

        fputcsv($file, ['id', 'step', 'expected', 'actual', 'result', 'variant', 'duration_ms', 'error', 'message', 'customer_reply'], ',', '"', '');
        $correct = 0;
        $valid = 0;
        $errors = 0;
        $falsePasses = 0;
        $attempted = 0;
        $stopForQuota = false;
        $case = SimulationService::legacyCase();

        try {
            foreach ($selected as $item) {
                if ($attempted > 0 && $delayMs > 0) {
                    usleep($delayMs * 1000);
                }

                $start = microtime(true);
                $actual = '';
                $variant = '';
                $reply = '';
                $error = '';
                $result = 'ERROR';
                try {
                    $answer = $gemini->evaluate($steps[$item['step'] - 1][1],
                        $item['message'], $item['history'], $case, $item['step'] >= 5);
                    $actual = $answer['evaluation'];
                    $variant = $answer['variant'];
                    $reply = $answer['customer_reply'];
                    $valid++;
                    $result = $actual === $item['expected'] ? 'MATCH' : 'MISMATCH';
                    $correct += (int) ($result === 'MATCH');
                    $falsePasses += (int) ($actual === 'passed' && $item['expected'] !== 'passed');
                } catch (HttpException $e) {
                    $errors++;
                    $error = 'HTTP '.$e->getStatusCode();
                    $stopForQuota = $e->getStatusCode() === 429;
                } catch (Throwable $e) {
                    $errors++;
                    $error = $e instanceof \RuntimeException ? $e->getMessage() : get_class($e);
                    $error = mb_substr(preg_replace('/[\r\n]+/', ' ', $error) ?? '', 0, 160);
                }

                $attempted++;
                $elapsed = (int) round((microtime(true) - $start) * 1000);
                fputcsv($file, [$item['id'], $item['step'], $item['expected'], $actual,
                    $result, $variant, $elapsed, $error, $item['message'], $reply], ',', '"', '');
                fflush($file);
                $this->line($item['id'].' '.$result.' expected='.$item['expected']
                    .' actual='.($actual ?: '-').' duration='.$elapsed.'ms'
                    .($error ? ' error='.$error : ''));

                if ($stopForQuota) {
                    $this->warn('HTTP 429: stopping remaining requests to avoid quota exhaustion.');
                    break;
                }
            }
        } finally {
            fclose($file);
        }

        $this->newLine();
        $this->info("Summary: attempted={$attempted}, valid={$valid}, correct={$correct}, errors={$errors}, false_passes={$falsePasses}.");
        $this->line('Accuracy (valid only): '.($valid ? number_format(100 * $correct / $valid, 2).'%' : 'N/A'));
        $this->line('Report: '.$report);

        return ($errors === 0 && $correct === $valid) ? self::SUCCESS : self::FAILURE;
    }
}
