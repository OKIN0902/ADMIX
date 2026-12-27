<?php

namespace App\Services;

use App\Models\SimulationSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class SimulationService
{
    public const INITIAL_MESSAGE = 'Selamat pagi. Saya ingin mengeluhkan pesanan yang sudah terlambat tiga hari. Barang saya belum juga diterima.';

    private const ORDER = [
        'customer_name' => 'Budi Santoso',
        'phone_number' => '0812-0000-1234',
        'order_code' => 'ADM-260914',
        'product' => 'Printer Canon PIXMA',
        'order_date' => '14 September 2026',
        'delivery_estimate' => '20 September 2026',
        'simulation_date' => '23 September 2026',
        'shipping_status' => 'Tertahan pada proses sortir di Surabaya',
        'cause' => 'Kendala penyortiran barang',
        'complaint' => 'Paket terlambat tiga hari dan belum diterima',
        'follow_up' => 'Pemeriksaan dan koordinasi dengan bagian logistik',
    ];

    private const STEPS = [
        ['Membuka komunikasi', 'Menyapa pelanggan dan menunjukkan kesiapan membantu keluhannya dengan sopan. Tidak wajib memakai kata tertentu.',
            'Silakan sapa pelanggan dan tawarkan bantuan.'],
        ['Meminta identitas pelanggan', 'Menanyakan nama atau identitas pelanggan secara sopan.',
            'Silakan tanyakan identitas pelanggan.'],
        ['Meminta nomor telepon', 'Meminta nomor telepon atau nomor kontak yang dapat dihubungi secara sopan. Konfirmasi seperti baik Pak atau tawaran bantuan tanpa meminta kontak adalah incomplete, bukan failed.',
            'Silakan tanyakan nomor kontak pelanggan.'],
        ['Meminta kode pesanan', 'Meminta identitas transaksi secara jelas, misalnya nomor pesanan, kode order, nomor pemesanan, nomor transaksi, atau referensi pembelian. Jangan samakan nomor telepon dengan nomor pesanan. Permintaan nomor pelanggan kembali setelah nomor telepon diberikan adalah incomplete. Nomor tanpa referen transaksi yang jelas juga incomplete. Contoh: Maaf apakah boleh mengetahui nomor Bapak kembali? => incomplete, variant 1 (ulang nomor telepon). Bisa ulangi nomor HP Bapak? => incomplete, variant 1. Boleh tahu nomornya? => incomplete, variant 0 (klarifikasi). Boleh minta nomor pemesanan agar dapat kami cek? => passed. Untuk incomplete, variant 1 hanya jika siswa meminta ulang atau mengonfirmasi kontak telepon; variant 0 jika ambigu atau belum meminta identitas transaksi.',
            'Silakan tanyakan kode pesanan.'],
        ['Menjelaskan status pesanan', 'Menjelaskan secara benar bahwa pesanan tertahan pada proses sortir atau penyortiran di Surabaya. Kedua fakta harus disampaikan. Paket belum diterima.',
            'Gunakan informasi status pengiriman yang telah diperiksa.'],
        ['Memberikan empati', 'Menyampaikan permintaan maaf atau empati yang jelas atas keterlambatan atau ketidaknyamanan pelanggan, tanpa menyalahkan pelanggan.',
            'Tunjukkan empati atas kendala pelanggan.'],
        ['Menyampaikan tindak lanjut', 'Menawarkan pemeriksaan atau koordinasi dengan logistik, kurir, atau bagian pengiriman. Jangan menjanjikan waktu tiba atau kompensasi yang tidak diketahui.',
            'Sampaikan tindak lanjut yang realistis dengan pihak pengiriman.'],
        ['Menutup komunikasi', 'Menjelaskan bahwa pelanggan akan diberi kabar perkembangan dan menutup komunikasi secara sopan.',
            'Jelaskan cara tindak lanjut informasi dan tutup percakapan dengan sopan.'],
    ];

    public function __construct(private GeminiService $gemini) {}

    public static function legacyCase(): array
    {
        return self::ORDER + ['case_code' => 'LEGACY', 'title' => 'Keterlambatan pengiriman',
            'reference_label' => 'nomor pesanan', 'initial_message' => self::INITIAL_MESSAGE,
            'tone' => 'kecewa dan kooperatif', 'expectation' => 'status dan tindak lanjut', 'evidence' => []];
    }

    private function caseFor(SimulationSession $session): array
    {
        return $session->case_snapshot ?? self::legacyCase();
    }

    public function start(int $userId, ?string $requestId = null, ?int $retryOf = null): array
    {
        return DB::transaction(function () use ($userId, $requestId, $retryOf) {
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            if ($requestId) {
                $existing = SimulationSession::where('user_id', $userId)->where('start_request_id', $requestId)->first();
                if ($existing) {
                    abort_unless($existing->retry_of === $retryOf, 409, 'Request ID telah digunakan.');

                    return ['state' => $this->state($existing), 'customer_reply' => $this->caseFor($existing)['initial_message']];
                }
            }
            if ($retryOf !== null) {
                $previous = SimulationSession::where('user_id', $userId)->findOrFail($retryOf);
                abort_unless($previous->status === 'failed', 409, 'Hanya sesi gagal yang dapat diulangi.');
                $case = $this->caseFor($previous);
            } else {
                $bank = CaseBank::active();
                abort_unless(is_array($bank) && count($bank) > 0, 503, 'Bank kasus belum tersedia.');
                $counts = SimulationSession::where('user_id', $userId)->whereNull('retry_of')
                    ->whereNotNull('case_code')->select('case_code', DB::raw('COUNT(*) as uses_count'))
                    ->groupBy('case_code')->pluck('uses_count', 'case_code');
                $min = min(array_map(fn ($v) => (int) ($counts[$v['case_code']] ?? 0), $bank));
                $pool = array_values(array_filter($bank, fn ($v) => (int) ($counts[$v['case_code']] ?? 0) === $min));
                $case = $pool[random_int(0, count($pool) - 1)];
            }
            if (! isset($case['identification_version'])) {
                $case['identification_version'] = (int) config('ai.identification_version', $case['case_code'] === 'LEGACY' ? 1 : 2);
            }
            $session = SimulationSession::create([
                'user_id' => $userId, 'current_step' => 0, 'mistakes' => 0,
                'order_found' => false, 'status' => 'active', 'stars' => 0,
                'case_code' => $case['case_code'], 'case_snapshot' => $case,
                'start_request_id' => $requestId, 'retry_of' => $retryOf,
            ]);

            return ['state' => $this->state($session), 'customer_reply' => $case['initial_message']];
        });
    }

    public function stageOneRubric(array $case, int $step): string
    {
        return $this->rules($case)[$step][1];
    }

    private function rules(array $case): array
    {
        if ($case['case_code'] === 'LEGACY' && ($case['identification_version'] ?? 1) === 1) {
            return self::STEPS;
        }
        $rules = self::STEPS;
        $rules[3] = ['Meminta nomor referensi', 'Meminta referensi yang jelas untuk memeriksa kasus, sesuai jenis referensi '.$case['reference_label'].'. Jangan samakan dengan nomor telepon. Nomor ambigu incomplete variant 0; permintaan ulang nomor kontak incomplete variant 1. Terima permintaan referensi kasus yang jelas meskipun siswa belum mengetahui jenisnya; untuk kasus tanpa pesanan jangan menuntut nomor pesanan.',
            'Tanyakan nomor referensi kasus kepada pelanggan.'];
        $rules[4] = ['Menjelaskan hasil pemeriksaan', 'Jelaskan fakta inti hasil pemeriksaan secara tepat sesuai shipping_status dan cause. Jangan mengarang penyebab yang belum diketahui.',
            'Gunakan hasil Cek Data yang telah diperiksa.'];
        $rules[5][1] = 'Menyampaikan permintaan maaf atau empati yang jelas atas kendala pelanggan tanpa menyalahkannya.';
        $rules[6] = ['Menyampaikan tindak lanjut', 'Tawarkan tindakan konkret, realistis dan relevan dengan kasus. Contoh tindakan yang dapat diterima: '.$case['follow_up'].'. Tidak wajib memakai contoh tersebut; jangan menjamin hasil, biaya atau waktu yang belum terverifikasi.',
            'Sampaikan tindak lanjut yang realistis sesuai kasus.'];

        if (($case['identification_version'] ?? 1) === 2) {
            array_splice($rules, 4, 0, [
                ['Menggali inti keluhan', 'Ajukan pertanyaan relevan untuk menggali atau memperjelas fakta inti keluhan, kejadian, dampak, atau bagian yang belum jelas berdasarkan complaint kasus. Pertanyaan identitas, kontak, nomor pesanan, sapaan, pertanyaan umum ada yang bisa dibantu, dan hanya menawarkan solusi belum memenuhi tujuan ini. Pertanyaan spesifik untuk memeriksa ulang fakta yang telah disebut pelanggan boleh diterima. Jangan mewajibkan pelanggan memiliki informasi internal.', 'Gali fakta inti keluhan melalui pertanyaan yang relevan.'],
                ['Merangkum dan mengonfirmasi masalah', 'Pesan terbaru harus memuat ringkasan akurat inti keluhan sesuai complaint kasus DAN pertanyaan eksplisit untuk memastikan ringkasan itu benar kepada pelanggan. Contoh pola: Jadi kendalanya ... Apakah pemahaman saya benar? Jangan mewajibkan kata tertentu. Hanya meminta konfirmasi tanpa ringkasan, hanya menyalin hasil internal, atau ringkasan tanpa meminta konfirmasi adalah incomplete. Ringkasan bertentangan fakta penting adalah failed. Jangan menganggap masalah sudah selesai.', 'Rangkum inti masalah dengan kata-kata sendiri dan mintalah konfirmasi pelanggan.'],
                ['Mengetahui harapan pelanggan', 'Tanyakan secara eksplisit hasil penanganan atau penyelesaian yang diharapkan pelanggan, atau konfirmasikan harapan yang sudah disampaikan. Harus pertanyaan yang memberi pelanggan kesempatan menyatakan atau mengonfirmasi harapannya. Menawarkan solusi sepihak, sekadar empati atau bertanya nama tidak cukup. Nilai keterampilan menggali harapan, bukan menuntut siswa menebak jawaban persis expectation.', 'Tanyakan atau konfirmasikan penyelesaian yang diharapkan pelanggan.'],
            ]);
        }

        return $rules;
    }

    public function status(int $userId, int $id): array
    {
        $session = SimulationSession::where('user_id', $userId)->findOrFail($id);

        $history = $session->messages()->where('kind', 'chat')->orderBy('id')->get()
            ->map(fn ($turn) => [
                'message' => $turn->input,
                'customer_reply' => $turn->result['customer_reply'] ?? '',
                'evaluation' => $turn->result['evaluation'] ?? null,
                'feedback' => $turn->result['feedback'] ?? '',
            ])->all();

        return ['state' => $this->state($session), 'initial_message' => $this->caseFor($session)['initial_message'], 'history' => $history];
    }

    public function chat(int $userId, int $id, string $requestId, string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            throw ValidationException::withMessages(['message' => 'Pesan tidak boleh kosong.']);
        }

        return $this->mutate($userId, $id, $requestId, 'chat', $message, function (SimulationSession $session) use ($message) {
            $step = $session->current_step;
            $case = $this->caseFor($session);
            $rules = $this->rules($case);
            $total = count($rules);
            $explanationStep = $total - 4;
            $rule = $rules[$step];
            $history = $session->messages()->where('kind', 'chat')->latest('id')->limit(12)->get()->reverse()
                ->map(fn ($turn) => [
                    'siswa' => $turn->input, 'pelanggan' => $turn->result['customer_reply'] ?? '',
                ])->values()->all();

            try {
                $evaluation = $this->gemini->evaluate($rule[1], $message, $history, $case, $session->order_found, $step === $total - 1 && ! $this->isGenericAcknowledgment($message), match ($step) {
                    $explanationStep => 'explanation', $explanationStep + 1 => 'empathy', $explanationStep + 2 => 'follow_up', default => 'conversation',
                });
            } catch (HttpException $e) {
                throw $e;
            } catch (Throwable $e) {
                // Do not save a message, advance progress or count an AI failure.
                // Do not send exception details or student messages to the client.
                throw new HttpException(503, 'AI belum tersedia. Silakan kirim ulang pesan.', $e);
            }

            $label = $evaluation['evaluation'];
            $reply = $evaluation['customer_reply'];

            // Narrow deterministic safeguard: common standalone acknowledgments
            // are relevant but cannot complete any later competency. Match the
            // entire normalized message, never a substring with other content.
            if ($step > 0 && $this->isGenericAcknowledgment($message)) {
                $label = 'incomplete';
                $reply = 'Baik, saya menunggu bantuan Anda.';
            }

            // A standalone request to repeat the already-disclosed phone number
            // must never disclose the next fact or consume a mistake.
            if ($step === 3 && $this->isStandaloneContactRepeat($message)) {
                $label = 'incomplete';
                $reply = $case['phone_number'] !== '' ? 'Tentu, nomor telepon saya '.$case['phone_number'].'.' : 'Nomor telepon belum dicantumkan dalam data kasus ini.';
            }

            // Keep the data-lookup prerequisite, but do not silence the
            // customer when the player asks a question before checking data.
            if ($step === $explanationStep && ! $session->order_found) {
                $label = 'incomplete';
                $feedback = 'Gunakan Cek Data sebelum menjelaskan hasil pemeriksaan.';
            } elseif ($label === 'passed') {
                $session->current_step++;
                $feedback = 'Kompetensi terpenuhi: '.$rule[0].'.';
            } elseif ($label === 'incomplete') {
                $feedback = $rule[2];
            } else {
                $session->mistakes = min(3, $session->mistakes + 1);
                $feedback = 'Jawaban belum sesuai konteks atau standar komunikasi. '.$rule[2];
            }

            $this->finishIfNeeded($session);

            return ['evaluation' => $label, 'customer_reply' => $reply, 'feedback' => $feedback];
        });
    }

    private function isStandaloneContactRepeat(string $message): bool
    {
        $normalized = trim(preg_replace('/[\s,.!?]+/u', ' ', mb_strtolower($message)) ?? '');

        // Full-message patterns only. Never accept a substring of an unrelated,
        // abusive or instruction-manipulating message as a harmless repetition.
        return preg_match(
            '/^(?:(?:maaf|mohon maaf|permisi) )?(?:apakah )?(?:boleh|bisa|dapat)(?: saya| kami)? (?:mengetahui|tahu|minta|meminta|konfirmasi|mengonfirmasi) (?:nomor|nomor telepon|nomor hp|nomor kontak|nomor ponsel) (?:bapak|pak|anda|ibu|bu) (?:kembali|lagi)(?: ya)?$/u',
            $normalized
        ) === 1 || preg_match(
            '/^(?:(?:maaf|mohon maaf|permisi) )?(?:apakah )?(?:boleh|bisa|dapat)(?: saya| kami)? (?:ulangi|mengulang|mengulangi|sebutkan kembali|menyebutkan kembali) (?:nomor telepon|nomor hp|nomor kontak|nomor ponsel|nomor) (?:bapak|pak|anda|ibu|bu)(?: kembali| lagi)?(?: ya)?$/u',
            $normalized
        ) === 1;
    }

    private function isGenericAcknowledgment(string $message): bool
    {
        $normalized = preg_replace('/[\s,.!?]+/u', ' ', mb_strtolower($message));

        return in_array(trim($normalized ?? ''), [
            'baik', 'baik pak', 'baik bu', 'baik bapak', 'baik ibu',
            'baik pak saya akan membantu', 'baik bu saya akan membantu',
            'baik saya akan membantu', 'saya akan membantu',
            'baik pak akan saya bantu', 'baik bu akan saya bantu',
            'baik akan saya bantu', 'akan saya bantu',
            'terima kasih', 'terima kasih pak', 'terima kasih bu',
            'terima kasih pak budi', 'baik pak budi',
        ], true);
    }

    public function order(int $userId, int $id, string $requestId, string $code): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Nomor referensi tidak boleh kosong.']);
        }

        return $this->mutate($userId, $id, $requestId, 'order', $code, function (SimulationSession $session) use ($code) {
            if ($session->current_step < 4) {
                return ['evaluation' => 'incomplete', 'feedback' => 'Tanyakan nomor referensi kepada pelanggan dahulu.'];
            }
            if (! in_array($code, $this->caseFor($session)['accepted_references'] ?? [$this->caseFor($session)['order_code']], true)) {
                $session->mistakes = min(3, $session->mistakes + 1);
                $this->finishIfNeeded($session);

                return ['evaluation' => 'failed', 'feedback' => 'Nomor referensi tidak ditemukan.'];
            }

            $session->order_found = true;
            $this->finishIfNeeded($session);

            return ['evaluation' => 'passed', 'feedback' => 'Data kasus ditemukan.'];
        });
    }

    public function logbook(int $userId, int $id, string $requestId, array $answers): array
    {
        // Normalize the payload before hashing/storing; keep stable key order for
        // idempotent retries. Never trust client-supplied case facts or scores.
        $fields = ['customer_name', 'phone_number', 'order_code', 'complaint', 'inquiry_result',
            'alternative_1', 'alternative_2', 'comparison'];
        $input = [];
        foreach ($fields as $field) {
            $input[$field] = trim((string) ($answers[$field] ?? ''));
        }
        $input['selected_alternative'] = (int) $answers['selected_alternative'];
        $input['follow_up_completed'] = (bool) $answers['follow_up_completed'];
        $encoded = json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return DB::transaction(function () use ($userId, $id, $requestId, $input, $encoded) {
            $session = SimulationSession::where('user_id', $userId)->lockForUpdate()->findOrFail($id);
            abort_unless($session->status === 'passed' && $session->stars === 3
                && $session->current_step === count($this->rules($this->caseFor($session))) && $session->order_found, 409, 'Selesaikan Stage 1 terlebih dahulu.');
            $existing = $session->messages()->where('request_id', $requestId)->first();
            if ($existing) {
                abort_unless($existing->kind === 'logbook' && $existing->input === $encoded, 409, 'Request ID telah digunakan.');

                return $existing->result;
            }

            // Use the actual successful lookup snapshot from this session.
            $lookup = $session->messages()->where('kind', 'order')->orderByDesc('id')->get()
                ->first(fn ($turn) => ($turn->result['evaluation'] ?? '') === 'passed'
                    && is_array($turn->result['state']['order_details'] ?? null));
            abort_unless($lookup, 409, 'Riwayat pemeriksaan pesanan tidak tersedia.');
            $case = $session->case_snapshot ?? $lookup->result['state']['order_details'];
            foreach (['customer_name', 'phone_number', 'order_code', 'complaint', 'shipping_status', 'cause'] as $key) {
                abort_unless(is_string($case[$key] ?? null), 409, 'Data kasus sesi tidak lengkap.');
            }
            $normal = fn (string $v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $v) ?? ''));
            $phone = fn (string $v) => preg_replace('/[\s().-]+/u', '', $v);
            $notes = [
                'name' => $normal($input['customer_name']) === $normal($case['customer_name']),
                'phone' => $case['phone_number'] === ''
                    ? in_array($normal($input['phone_number']), ['', 'tidak tersedia', 'tidak dicantumkan', 'tidak disebutkan dalam soal'], true)
                    : $phone($input['phone_number']) === $phone($case['phone_number']),
                'code' => in_array(mb_strtoupper(trim($input['order_code'])), $case['accepted_references'] ?? [$case['order_code']], true),
                'status' => ! $input['follow_up_completed'],
            ];
            $ai = array_fill_keys(['complaint_ok', 'inquiry_ok', 'alternative_1_ok', 'alternative_2_ok', 'distinct', 'comparison_ok'], false);
            // Do not call AI until the objective fields and both notes are present.
            if (! in_array(false, $notes, true) && $input['complaint'] !== '' && $input['inquiry_result'] !== '') {
                $history = $session->messages()->where('kind', 'chat')->orderBy('id')->get()
                    ->filter(fn ($turn) => ($turn->result['evaluation'] ?? '') === 'passed')
                    ->take(11)->map(fn ($turn) => [
                        'siswa' => mb_substr($turn->input, 0, 220),
                        'pelanggan' => mb_substr((string) ($turn->result['customer_reply'] ?? ''), 0, 220),
                    ])->values()->all();
                try {
                    $ai = $this->gemini->evaluateLogbook($case, $history, array_intersect_key($input,
                        array_flip(['complaint', 'inquiry_result', 'alternative_1', 'alternative_2', 'comparison'])));
                } catch (HttpException $e) {
                    throw $e;
                } catch (Throwable $e) {
                    throw new HttpException(503, 'AI penilaian belum tersedia. Silakan coba lagi.');
                }
            }
            $notes['complaint'] = $input['complaint'] !== '' && $ai['complaint_ok'];
            $notes['result'] = $input['inquiry_result'] !== '' && $ai['inquiry_ok'];
            $notesValid = ! in_array(false, $notes, true);
            $a = $input['alternative_1'] !== '' && $ai['alternative_1_ok'];
            $b = $input['alternative_2'] !== '' && $ai['alternative_2_ok'];
            $distinct = $a && $b && $ai['distinct']
                && $normal($input['alternative_1']) !== $normal($input['alternative_2']);
            $comparison = $distinct && $input['comparison'] !== '' && $ai['comparison_ok'];
            $choice = ($input['selected_alternative'] === 1 && $a)
                || ($input['selected_alternative'] === 2 && $b);
            $stars = ! $notesValid ? 0 : (($a || $b) ? 1 : 0) + (int) $distinct + (int) ($comparison && $choice);
            $feedback = [];
            if (! $notesValid) {
                if (! $notes['name'] || ! $notes['phone'] || ! $notes['code']) {
                    $feedback[] = 'Periksa kembali identitas penelpon dan nomor referensi.';
                }
                if (! $notes['status']) {
                    $feedback[] = 'Periksa kembali status penyelesaian keluhan.';
                }
                if (! $notes['complaint'] || ! $notes['result']) {
                    $feedback[] = 'Periksa ringkasan keluhan dan hasil pemeriksaan sesuai percakapan.';
                }
            } else {
                if (! $a || ! $b) {
                    $feedback[] = 'Susun dua tindakan penanganan yang konkret dan realistis sesuai kasus.';
                } elseif (! $distinct) {
                    $feedback[] = 'Gunakan dua alternatif yang berbeda secara substansial.';
                }
                if (! $comparison) {
                    $feedback[] = 'Bandingkan manfaat dan keterbatasan masing-masing alternatif.';
                }
                if (! $choice) {
                    $feedback[] = 'Pilih alternatif yang valid sebagai tindak lanjut.';
                }
                if ($stars === 3) {
                    $feedback[] = 'Catatan akurat, dua alternatif realistis dan perbandingan tepat. Silakan lanjut ke Stage 3.';
                }
            }
            $result = [
                'session_id' => $session->id, 'notes_valid' => $notesValid,
                'notes' => $notes, 'stars' => $stars,
                'criteria' => ['alternative_1' => $a, 'alternative_2' => $b, 'distinct' => $distinct,
                    'comparison' => $comparison, 'choice' => $choice],
                'feedback' => implode("\n", $feedback),
                'can_open_stage_3' => $stars === 3,
                'selected_follow_up' => $choice ? $input['alternative_'.$input['selected_alternative']] : '',
                'assessment_mode' => config('ai.provider').'_contextual',
            ];
            $session->messages()->create([
                'request_id' => $requestId, 'kind' => 'logbook', 'input' => $encoded, 'result' => $result,
            ]);

            return $result;
        });
    }

    private function mutate(int $userId, int $id, string $requestId, string $kind, string $input, callable $action): array
    {
        // Serialize mutations per session. A duplicate request returns its original
        // result; the client should retry with the same UUID after network failure.
        return DB::transaction(function () use ($userId, $id, $requestId, $kind, $input, $action) {
            $session = SimulationSession::where('user_id', $userId)->lockForUpdate()->findOrFail($id);
            $existing = $session->messages()->where('request_id', $requestId)->first();
            if ($existing) {
                abort_unless($existing->kind === $kind && $existing->input === $input, 409, 'Request ID telah digunakan.');

                return $existing->result;
            }
            abort_unless($session->status === 'active', 409, 'Simulasi sudah berakhir.');

            $result = $action($session);
            $session->save();
            $result['state'] = $this->state($session);
            $session->messages()->create([
                'request_id' => $requestId, 'kind' => $kind, 'input' => $input, 'result' => $result,
            ]);

            return $result;
        });
    }

    private function finishIfNeeded(SimulationSession $session): void
    {
        $total = count($this->rules($this->caseFor($session)));
        $session->stars = (int) ($session->current_step >= ($total === 11 ? 7 : 4))
            + (int) ($session->order_found && $session->current_step >= $total - 3)
            + (int) ($session->current_step >= $total && $session->mistakes < 3);

        if ($session->mistakes >= 3) {
            $session->status = 'failed';
        } elseif ($session->current_step >= $total && $session->stars === 3) {
            $session->status = 'passed';
        }
    }

    private function state(SimulationSession $session): array
    {
        $rules = $this->rules($this->caseFor($session));
        $total = count($rules);
        $progress = $total === 11 ? match (true) {
            $session->current_step < 4 => 1,
            $session->current_step === 4 => 2,
            $session->current_step === 5 => 3,
            $session->current_step === 6 => 4,
            default => 5,
        } : min(5, intdiv($session->current_step, 2) + 1);

        return [
            'session_id' => $session->id,
            'current_step' => $session->current_step,
            'total_steps' => $total,
            'progress' => $progress,
            'identification_version' => $total === 11 ? 2 : 1,
            'identification_stage' => $total === 11 ? [
                'Pembukaan dan identitas', 'Menggali inti keluhan', 'Merangkum dan mengonfirmasi masalah',
                'Mengetahui harapan pelanggan', 'Verifikasi dan penutupan penanganan',
            ][$progress - 1] : null,
            'active_competency' => $rules[$session->current_step][0] ?? 'Selesai',
            'mistakes' => $session->mistakes,
            'max_mistakes' => 3,
            'order_found' => $session->order_found,
            'case_code' => $this->caseFor($session)['case_code'],
            'reference_label' => $this->caseFor($session)['reference_label'],
            'order_details' => $session->order_found ? array_diff_key($this->caseFor($session), array_flip(['initial_message', 'tone', 'expectation', 'age', 'follow_up', 'evidence', 'customer_context'])) + ['follow_up' => 'Tindak lanjut sesuai kasus'] : null,
            'evidence' => $session->current_step >= 4 ? ($this->caseFor($session)['evidence'] ?? []) : [],
            'status' => $session->status,
            'stars' => $session->stars,
            'can_open_stage_2' => $session->status === 'passed' && $session->stars === 3,
        ];
    }
}
