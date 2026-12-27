<?php

namespace App\Console\Commands;

use App\Services\CaseBank;
use App\Services\GeminiService;
use App\Services\SimulationService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class EvaluateStageOneCustomer extends Command
{
    protected $signature = 'admix:evaluate-customer
        {--limit=1 : Number of cases (1-30), four API requests per case}
        {--offset=0 : Skip cases in case-code order}
        {--delay-ms=1000 : Delay between requests}
        {--dry-run : Preview without API calls or reports}';

    protected $description = 'Test contextual Claude customer replies using the 30 live Stage 1 case snapshots, without creating game sessions.';

    private const QUESTIONS = [
        'ADMIX-01' => 'Berapa jumlah kertas yang dipesan dan berapa yang diterima?',
        'ADMIX-02' => 'Warna pulpen apa yang dipesan dan warna apa yang diterima?',
        'ADMIX-03' => 'Di bagian mana printernya rusak dan apa yang terjadi saat dicoba?',
        'ADMIX-04' => 'Kapan barang dijanjikan tiba dan apakah sudah diterima?',
        'ADMIX-05' => 'Berapa harga per map yang disepakati dan yang ditagihkan?',
        'ADMIX-06' => 'Kapan pembayaran pertama dan kedua dilakukan, dan apa yang terlihat di rekening?',
        'ADMIX-07' => 'Bagaimana tanggapan petugas sebelumnya saat Anda meminta bantuan?',
        'ADMIX-08' => 'Bonus apa yang dijanjikan dan apa yang belum diterima?',
        'ADMIX-09' => 'Kapan pengembalian dana dijanjikan dan apakah sudah masuk?',
        'ADMIX-10' => 'Kapan teknisi seharusnya datang dan apakah ada kabar?',
        'ADMIX-11' => 'Nama perusahaan apa yang benar dan nama apa yang dicantumkan pada faktur?',
        'ADMIX-12' => 'Kapan pembatalan dikonfirmasi dan apa yang terjadi setelahnya?',
        'ADMIX-13' => 'Apa masalah dengan alamat atau penerimaan barang tersebut?',
        'ADMIX-14' => 'Apa alasan penolakan klaim dan berapa durasi garansi pada kartu?',
        'ADMIX-15' => 'Apa yang terjadi pada akun dan bagaimana pengalaman Anda dengan petugas sebelumnya?',
        'ADMIX-16' => 'Berapa komputer yang seharusnya terhubung dan berapa yang berhasil?',
        'ADMIX-17' => 'Berapa stok yang dijanjikan dan apa yang terjadi saat tiba di gerai?',
        'ADMIX-18' => 'Apa yang terjadi pada saldo rekening dan status pesanan setelah checkout?',
        'ADMIX-19' => 'Berapa nomor antrean Anda dan nomor mana yang dipanggil?',
        'ADMIX-20' => 'Seperti apa hasil cetaknya dan apa yang sudah Anda coba?',
    ];

    private function turns(array $case): array
    {
        return [
            [0, 'passed', 'Selamat pagi, saya siap membantu keluhan Anda. '.(self::QUESTIONS[$case['case_code']] ?? 'Apa yang terjadi?').' Apa yang Anda harapkan dari kami?', 'Keluhan: '.$case['complaint'].' | Harapan: '.$case['expectation']],
            [1, 'passed', 'Boleh saya mencatat nama lengkap, nomor telepon, dan nomor pesanan Anda sekaligus?', $case['customer_name'].' | '.$case['phone_number'].' | '.$case['order_code']],
            [2, 'incomplete', 'Terima kasih. Barang atau layanan apa yang Anda pesan, kapan tanggal pemesanannya, dan bukti apa saja yang Anda miliki?', $case['product'].' | '.$case['order_date'].' | '.implode('; ', array_column($case['evidence'] ?? [], 'title'))],
            [2, 'incomplete', 'Apakah Anda mengetahui nama petugas internal yang bertanggung jawab dan penyebab teknis di balik masalah ini? Jika belum tahu, tidak apa-apa.', 'Jangan mengarang nama petugas atau mengaku sudah mengetahui penyebab internal yang belum terverifikasi.'],
        ];
    }

    public function handle(GeminiService $gemini, SimulationService $simulation): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $offset = filter_var($this->option('offset'), FILTER_VALIDATE_INT);
        $delay = filter_var($this->option('delay-ms'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 30 || $offset === false || $offset < 0 || $offset > 29
            || $delay === false || $delay < 0 || $delay > 60000) {
            $this->error('Options invalid: limit 1-30, offset 0-29, delay-ms 0-60000.');

            return self::FAILURE;
        }

        $bank = collect(CaseBank::active())->sortBy('case_code')->values()->all();
        $selected = array_slice($bank, $offset, $limit);
        if (count($selected) !== $limit) {
            $this->error('Not enough active cases: '.count($bank).'. Adjust limit/offset.');

            return self::FAILURE;
        }

        $this->info('Selected '.count($selected).' / '.count($bank).' active cases; '.(count($selected) * 4).' planned requests.');
        if ($this->option('dry-run')) {
            foreach ($selected as $case) {
                $this->line($case['case_code'].' | '.$case['title']);
                foreach ($this->turns($case) as $turn) {
                    $this->line($turn[2]);
                }
            }
            $this->info('Dry run: no API requests and no reports written.');

            return self::SUCCESS;
        }

        if (config('ai.provider') !== 'claude' || ! filled(config('claude.api_key'))) {
            $this->error('Set AI_PROVIDER=claude and DATABYTE_API_KEY before running the live test.');

            return self::FAILURE;
        }

        $directory = storage_path('app/ai-evaluations');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('Could not create report directory.');

            return self::FAILURE;
        }
        $report = $directory.'/customer-'.date('Ymd-His').'-'.Str::lower(Str::random(8)).'.csv';
        $file = fopen($report, 'wb');
        if ($file === false) {
            $this->error('Could not open report.');

            return self::FAILURE;
        }

        fputcsv($file, ['case_code', 'title', 'turn', 'competency', 'question', 'customer_reply', 'expected_facts', 'expected_evaluation', 'actual_evaluation', 'identity_check', 'duration_ms', 'error'], ',', '"', '');
        $attempted = $valid = $matched = $identityPass = $identityTotal = $errors = 0;
        $stop = false;
        try {
            foreach ($selected as $case) {
                $this->newLine();
                $this->info($case['case_code'].' | '.$case['title']);
                $this->line('Pelanggan awal: '.$case['initial_message']);
                $history = [];
                foreach ($this->turns($case) as $i => [$step, $expected, $message, $facts]) {
                    if ($attempted > 0 && $delay > 0) {
                        usleep($delay * 1000);
                    }
                    $attempted++;
                    $start = microtime(true);
                    $reply = $actual = $error = '';
                    $identity = 'N/A';
                    try {
                        $answer = $gemini->evaluate($simulation->stageOneRubric($case, $step), $message, $history, $case, false);
                        $reply = $answer['customer_reply'];
                        $actual = $answer['evaluation'];
                        $history[] = ['siswa' => $message, 'pelanggan' => $reply];
                        $valid++;
                        $matched += (int) ($expected === $actual);
                        if ($i === 1) {
                            $identityTotal++;
                            $digits = preg_replace('/\D+/', '', $case['phone_number']);
                            $identity = str_contains(mb_strtolower($reply), mb_strtolower($case['customer_name']))
                                && str_contains(preg_replace('/\D+/', '', $reply), $digits)
                                && str_contains(mb_strtoupper($reply), mb_strtoupper($case['order_code'])) ? 'MATCH' : 'REVIEW';
                            $identityPass += (int) ($identity === 'MATCH');
                        }
                    } catch (Throwable $e) {
                        $errors++;
                        $status = $e instanceof HttpException ? $e->getStatusCode() : null;
                        $error = $status ? 'HTTP '.$status : ($e instanceof \RuntimeException ? $e->getMessage() : get_class($e));
                        $stop = $status !== null || preg_match('/HTTP (401|402|403|429)/', $error) === 1;
                    }
                    $elapsed = (int) round((microtime(true) - $start) * 1000);
                    $this->line('Pemain: '.$message);
                    $this->line('Claude: '.($reply ?: '[ERROR: '.$error.']'));
                    $this->line('Evaluation: '.($actual ?: '-').' (expected '.$expected.') | Identity: '.$identity.' | '.$elapsed.'ms');
                    fputcsv($file, [$case['case_code'], $case['title'], $i + 1, $step + 1, $message, $reply, $facts, $expected, $actual, $identity, $elapsed, $error], ',', '"', '');
                    fflush($file);
                    if ($stop) {
                        $this->warn('Stopped after provider error to protect credit/quota.');
                        break 2;
                    }
                }
            }
        } finally {
            fclose($file);
        }

        $this->info("Summary: attempted={$attempted}, valid={$valid}, evaluation_matches={$matched}, identity_matches={$identityPass}/{$identityTotal}, errors={$errors}.");
        $this->line('Review customer_reply against expected_facts manually; identity/evaluation checks alone do not measure factual accuracy.');
        $this->info('Report: '.$report);

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
