<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Telegram\Application\HandleTelegramUpdateAction;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, HandleTelegramUpdateAction $action): JsonResponse
    {
        $secret = config('booking.telegram.webhook_secret');
        if ($secret && $request->header('X-Telegram-Bot-Api-Secret-Token') !== $secret) {
            return response()->json(['message' => 'Invalid secret'], 403);
        }

        $action->execute($request->all());

        return response()->json(['ok' => true]);
    }
}
