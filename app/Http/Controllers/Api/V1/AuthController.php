<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Identity\Application\LoginWithOtpAction;
use Src\Identity\Application\RegisterMasterAction;
use Src\Identity\Application\SendOtpAction;
use Src\Identity\Domain\Enum\UserRole;
use Src\Identity\Domain\Exception\OtpException;
use Src\Identity\Domain\Exception\SmsRateLimitException;
use Src\Telegram\Application\AuthenticateTelegramAction;

class AuthController extends Controller
{
    public function sendOtp(Request $request, SendOtpAction $action): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'purpose' => ['required', 'in:login,master_register,master_login,admin_login,booking,client_login'],
        ]);

        try {
            $result = $action->execute(
                $data['phone'],
                $data['purpose'],
                (string) $request->ip(),
                $request->userAgent(),
            );
        } catch (SmsRateLimitException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'retry_after' => $e->retryAfter,
                'reason' => $e->reason,
            ], 429)->header('Retry-After', (string) $e->retryAfter);
        }

        return response()->json($result);
    }

    public function verifyOtp(Request $request, LoginWithOtpAction $login): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string'],
            'purpose' => ['nullable', 'string'],
        ]);

        try {
            $user = $login->execute($data['phone'], $data['code'], purpose: $data['purpose'] ?? 'login');
        } catch (OtpException $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        $token = $user->createToken('spa')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function registerMaster(Request $request, RegisterMasterAction $action): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string'],
            'code' => ['required', 'string'],
            'business_name' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $user = $action->execute(
                $data['first_name'],
                $data['last_name'],
                $data['phone'],
                $data['code'],
                $data['business_name'] ?? null,
            );
        } catch (OtpException $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function telegram(Request $request, AuthenticateTelegramAction $action): JsonResponse
    {
        $data = $request->validate([
            'init_data' => ['required', 'string'],
        ]);

        try {
            $result = $action->execute($data['init_data']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        $user = $result['user'];

        return response()->json([
            'token' => $user->createToken('telegram')->plainTextToken,
            'user' => $this->userPayload($user),
            'start_param' => $result['start_param'],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    private function userPayload($user): array
    {
        $user->loadMissing('masterProfile');

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'role' => $user->role instanceof UserRole ? $user->role->value : $user->role,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'phone' => $user->phone,
            'telegram_id' => $user->telegram_id,
            'master' => $user->masterProfile ? [
                'slug' => $user->masterProfile->slug,
                'business_name' => $user->masterProfile->business_name,
            ] : null,
        ];
    }
}
