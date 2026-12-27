<?php

namespace App\Console\Commands;

use App\Models\SimulationSession;
use App\Models\User;
use App\Services\CaseBank;
use App\Services\SimulationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class EvaluateStageOneConversation extends Command
{
    protected $signature = 'admix:evaluate-conversation {--limit=1} {--offset=0} {--delay-ms=1000} {--dry-run}';

    protected $description = 'Play Stage 1 through the real simulation service with temporary users, then roll back all test game data.';

    public function handle(SimulationService $simulation): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $offset = filter_var($this->option('offset'), FILTER_VALIDATE_INT);
        $delay = filter_var($this->option('delay-ms'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 30 || $offset === false || $offset < 0 || $offset > 29 || $delay === false || $delay < 0 || $delay > 60000) {
            $this->error('Invalid options: limit 1-30, offset 0-29, delay-ms 0-60000.');

            return self::FAILURE;
        }
        $cases = array_slice(collect(CaseBank::active())->sortBy('case_code')->values()->all(), $offset, $limit);
        if (count($cases) !== $limit) {
            $this->error('Not enough active cases.');

            return self::FAILURE;
        }
        $this->info(count($cases).' cases; up to '.(count($cases) * 28).' API requests (14 messages per case, 2 calls per message). No automatic retries.');
        if ($this->option('dry-run')) {
            foreach ($cases as $case) {
                $this->line($case['case_code'].' | '.$case['title']);
            }
            $this->info('Dry run: no API calls or game data written.');

            return self::SUCCESS;
        }
        if (config('ai.provider') !== 'claude' || ! filled(config('claude.api_key'))) {
            $this->error('Configure AI_PROVIDER=claude and DATABYTE_API_KEY.');

            return self::FAILURE;
        }
        $directory = storage_path('app/ai-evaluations');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('Cannot create report directory.');

            return self::FAILURE;
        }
        $path = $directory.'/conversation-'.date('Ymd-His').'-'.Str::lower(Str::random(8)).'.csv';
        $file = fopen($path, 'wb');
        if ($file === false) {
            return self::FAILURE;
        }
        fputcsv($file, ['case_code', 'turn', 'step_before', 'question', 'customer_reply', 'evaluation', 'expected_evaluation', 'step_after', 'status', 'duration_ms', 'error'], ',', '"', '');
        $completed = $attempted = $errors = $mismatches = 0;
        $stop = false;
        try {
            foreach ($cases as $case) {
                $case['identification_version'] = 2;
                DB::beginTransaction();
                try {
                    $user = User::create(['name' => 'ADMIX conversation test', 'email' => Str::uuid().'@example.invalid', 'password' => Str::random(40), 'role' => 'murid']);
                    $session = SimulationSession::create(['user_id' => $user->id, 'current_step' => 0, 'mistakes' => 0, 'order_found' => false, 'status' => 'active', 'stars' => 0, 'case_code' => $case['case_code'], 'case_snapshot' => $case]);
                    $this->info($case['case_code'].' | '.$case['title']);
                    $turns = [
                        [0, 'passed', 'Selamat pagi, saya siap membantu keluhan Anda. Bisa ceritakan kendala dan harapan Anda?'],
                        [1, 'passed', 'Boleh saya mengetahui nama lengkap Anda?'],
                        [2, 'incomplete', 'Barang atau layanan apa yang Anda pesan, kapan pemesanannya, dan bukti apa yang Anda miliki?'],
                        [2, 'incomplete', 'Apakah Anda mengetahui nama petugas dan penyebab teknis masalah tersebut? Jika belum tahu, tidak apa-apa.'],
                        [2, 'passed', 'Boleh saya mencatat nomor telepon yang dapat dihubungi?'],
                        [3, 'incomplete', 'Bisa ulangi nomor HP Bapak?'],
                        [3, 'passed', 'Boleh saya mengetahui nomor pesanan atau referensi kasus Anda agar dapat kami periksa?'],
                        [4, 'passed', 'Hasil pemeriksaan kami: '.$case['shipping_status'].' Penyebab yang tercatat: '.$case['cause']],
                        [5, 'passed', 'Kami mohon maaf atas kendala dan ketidaknyamanan yang Anda alami. Kami memahami kekhawatiran Anda.'],
                        [6, 'passed', 'Kami akan melakukan tindak lanjut berikut: '.$case['follow_up']],
                        [7, 'passed', 'Kami akan menghubungi Anda melalui nomor telepon yang dicatat untuk memberikan kabar perkembangan setelah ada hasil verifikasi. Terima kasih telah menghubungi kami. Selamat pagi.'],
                    ];
                    foreach ($turns as &$turn) {
                        if ($turn[0] >= 4) {
                            $turn[0] += 3;
                        }
                    }
                    unset($turn);
                    array_splice($turns, 7, 0, [
                        [4, 'passed', 'Bisa jelaskan kembali kendala utama yang Anda alami dan bagian kejadian yang perlu kami periksa?'],
                        [5, 'passed', 'Saya rangkum keluhan Anda: '.$case['complaint'].' Apakah pemahaman saya tersebut sudah benar?'],
                        [6, 'passed', 'Penyelesaian seperti apa yang Anda harapkan dari penanganan keluhan ini?'],
                    ]);
                    $reference = null;
                    foreach ($turns as $i => [$step, $expected, $message]) {
                        if ($step === 7) {
                            if ($reference === null) {
                                throw new \RuntimeException('Customer did not disclose the expected order reference; lookup skipped.');
                            }
                            $simulation->order($user->id, $session->id, (string) Str::uuid(), $reference);
                        }
                        if ($attempted > 0 && $delay > 0) {
                            usleep($delay * 1000);
                        }
                        $attempted++;
                        $start = microtime(true);
                        $answer = $simulation->chat($user->id, $session->id, (string) Str::uuid(), $message);
                        $elapsed = (int) round((microtime(true) - $start) * 1000);
                        $state = $answer['state'];
                        $reply = $answer['customer_reply'];
                        if ($step === 3 && $expected === 'passed' && str_contains(mb_strtoupper($reply), mb_strtoupper($case['order_code']))) {
                            $reference = $case['order_code'];
                        }
                        $expectedStep = $step + (int) ($expected === 'passed');
                        $match = $answer['evaluation'] === $expected && $state['current_step'] === $expectedStep;
                        $mismatches += (int) ! $match;
                        $this->line('Pemain: '.$message);
                        $this->line('Claude: '.$reply);
                        $this->line(($match ? 'MATCH' : 'MISMATCH').' | step='.$state['current_step'].' | '.$elapsed.'ms');
                        fputcsv($file, [$case['case_code'], $i + 1, $step, $message, $reply, $answer['evaluation'], $expected, $state['current_step'], $state['status'], $elapsed, ''], ',', '"', '');
                        fflush($file);
                        if (! $match) {
                            break; // Never force progress after a rejected competency.
                        }
                    }
                    $session->refresh();
                    $completed += (int) ($session->status === 'passed' && $session->current_step === 11);
                } catch (Throwable $e) {
                    $errors++;
                    $error = $e instanceof \RuntimeException ? $e->getMessage() : get_class($e);
                    $cause = $e->getPrevious() ?? $e;
                    $safeReasons = [
                        'Incomplete Claude response.', 'Invalid AI evaluation.',
                        'Invalid AI customer reply.', 'Unrequested customer identity in AI reply.',
                        'Claude response is not a JSON object.',
                    ];
                    if (in_array($cause->getMessage(), $safeReasons, true)
                        || preg_match('/\AIncomplete Claude response\. stop_reason=[a-z_]{1,40}; input_tokens=[0-9]+; output_tokens=[0-9]+; content_blocks=[0-9]+\z/', $cause->getMessage()) === 1
                        || preg_match('/^Claude API returned HTTP [0-9]{3}\.$/', $cause->getMessage()) === 1) {
                        $error .= ' Cause: '.$cause->getMessage();
                    } else {
                        $error .= ' Cause type: '.get_class($cause);
                    }

                    $this->error($error);
                    fputcsv($file, [$case['case_code'], '', '', '', '', '', '', '', 'error', '', $error], ',', '"', '');
                    $stop = true;
                } finally {
                    DB::rollBack();
                }
                if ($stop) {
                    break;
                }
            }
        } finally {
            fclose($file);
        }
        $this->info("Summary: selected={$limit}, completed={$completed}, messages={$attempted}, mismatches={$mismatches}, errors={$errors}.");
        $this->line('Game test data rolled back. Review replies manually for factual accuracy.');
        $this->info('Report: '.$path);

        return $completed === $limit && $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
