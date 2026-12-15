<?php

namespace App\Http\Controllers;

use App\Services\SimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimulationController extends Controller
{
    public function __construct(private SimulationService $simulation) {}

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['request_id' => ['nullable', 'uuid'], 'retry_of' => ['nullable', 'integer', 'min:1']]);
        return response()->json($this->simulation->start((int) $request->user()->id, $data['request_id'] ?? null, isset($data['retry_of']) ? (int) $data['retry_of'] : null), 201);
    }

    public function status(Request $request, int $session): JsonResponse
    {
        return response()->json($this->simulation->status((int) $request->user()->id, $session));
    }

    public function chat(Request $request, int $session): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'message' => ['required', 'string', 'max:600'],
        ]);

        return response()->json($this->simulation->chat(
            (int) $request->user()->id, $session, $data['request_id'], $data['message']
        ));
    }

    public function order(Request $request, int $session): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'code' => ['required', 'string', 'max:64'],
        ]);

        return response()->json($this->simulation->order(
            (int) $request->user()->id, $session, $data['request_id'], $data['code']
        ));
    }

    public function logbook(Request $request, int $session): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'customer_name' => ['present', 'nullable', 'string', 'max:100'],
            'phone_number' => ['present', 'nullable', 'string', 'max:100'],
            'order_code' => ['present', 'nullable', 'string', 'max:64'],
            'complaint' => ['present', 'nullable', 'string', 'max:600'],
            'inquiry_result' => ['present', 'nullable', 'string', 'max:600'],
            'alternative_1' => ['present', 'nullable', 'string', 'max:600'],
            'alternative_2' => ['present', 'nullable', 'string', 'max:600'],
            'comparison' => ['present', 'nullable', 'string', 'max:1000'],
            'selected_alternative' => ['required', 'integer', 'in:0,1,2'],
            'follow_up_completed' => ['required', 'boolean'],
        ]);
        $requestId = $data['request_id'];
        unset($data['request_id']);

        return response()->json($this->simulation->logbook(
            (int) $request->user()->id, $session, $requestId, $data
        ));
    }

    public function letter(Request $request, int $session, \App\Services\LetterAssessmentService $assessment): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'logbook_request_id' => ['required', 'uuid'],
            'recipient' => ['present', 'nullable', 'string', 'max:100'],
            'opening' => ['present', 'nullable', 'string', 'max:400'],
            'problem_explanation' => ['present', 'nullable', 'string', 'max:400'],
            'follow_up_explanation' => ['present', 'nullable', 'string', 'max:400'],
            'consequence' => ['present', 'nullable', 'string', 'max:400'],
            'evaluation' => ['present', 'nullable', 'string', 'max:400'],
            'closing' => ['present', 'nullable', 'string', 'max:400'],
            'preview_opened_after_last_edit' => ['required', 'accepted'],
        ]);
        return response()->json($assessment->assess((int) $request->user()->id, $session, $data));
    }
}
