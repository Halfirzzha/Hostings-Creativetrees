<?php

namespace App\Http\Controllers;

use App\Services\MidtransWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransWebhookProcessor $processor): JsonResponse
    {
        $result = $processor->process($request->all(), $request->headers->all());

        return response()->json(['message' => $result['message']], $result['code']);
    }
}
