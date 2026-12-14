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
        return response()->json($this->simulation->start((int) $request->user()->id), 201);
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
}
