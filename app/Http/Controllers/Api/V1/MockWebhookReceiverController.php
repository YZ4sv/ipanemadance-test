<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MockWebhookReceipt;
use App\Models\WebhookEndpoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MockWebhookReceiverController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Webhook-Signature', '');
        $valid = false;

        foreach (WebhookEndpoint::query()->pluck('secret') as $secret) {
            if (hash_equals(hash_hmac('sha256', $raw, $secret), $signature)) {
                $valid = true;
                break;
            }
        }

        MockWebhookReceipt::query()->create([
            'headers' => $request->headers->all(),
            'payload' => $request->all(),
            'signature_valid' => $valid,
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'signature_valid' => $valid]);
    }
}
