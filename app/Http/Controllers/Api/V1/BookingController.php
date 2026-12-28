<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MasterProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Booking\Application\CancelBookingAction;
use Src\Booking\Application\ConfirmBookingAction;
use Src\Booking\Application\CreateBookingAction;
use Src\Booking\Domain\Exception\BookingException;
use Src\Identity\Domain\Enum\UserRole;
use Src\Identity\Domain\Exception\OtpException;

class BookingController extends Controller
{
    public function store(Request $request, string $slug, CreateBookingAction $action): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string'],
            'code' => ['nullable', 'string'],
        ]);

        $master = MasterProfile::query()->where('slug', $slug)->firstOrFail()->user;
        $authenticated = $request->user('sanctum');

        if ($request->bearerToken() && ! $authenticated && blank($data['code'] ?? null)) {
            return response()->json([
                'message' => 'Сессия истекла. Подтвердите запись по SMS-коду.',
                'reason' => 'session_expired',
            ], 401);
        }

        try {
            $booking = $action->execute(
                $master,
                (int) $data['service_id'],
                $data['starts_at'],
                $data['first_name'],
                $data['last_name'],
                $data['phone'],
                $data['code'] ?? null,
                $authenticated,
            );
        } catch (OtpException $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        $response = ['booking' => $this->payload($booking)];

        if (
            ! ($authenticated && $authenticated->role === UserRole::Client)
            && $booking->client?->role === UserRole::Client
        ) {
            $response['token'] = $booking->client->createToken('spa')->plainTextToken;
            $response['user'] = $this->userPayload($booking->client);
        }

        return response()->json($response, 201);
    }

    public function mine(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->with(['service', 'master.masterProfile'])
            ->where('client_id', $request->user()->id)
            ->orderByDesc('starts_at')
            ->get()
            ->map(fn (Booking $booking) => $this->payload($booking));

        return response()->json(['bookings' => $bookings]);
    }

    public function confirm(Request $request, string $uuid, ConfirmBookingAction $action): JsonResponse
    {
        $booking = Booking::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $booking = $action->execute($booking, $request->user());
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['booking' => $this->payload($booking)]);
    }

    public function cancel(Request $request, string $uuid, CancelBookingAction $action): JsonResponse
    {
        $booking = Booking::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $booking = $action->execute($booking, $request->user());
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['booking' => $this->payload($booking)]);
    }

    private function payload(Booking $booking): array
    {
        $booking->loadMissing(['service', 'master.masterProfile']);

        return [
            'uuid' => $booking->uuid,
            'status' => $booking->status->value,
            'starts_at' => $booking->starts_at?->toIso8601String(),
            'ends_at' => $booking->ends_at?->toIso8601String(),
            'client_first_name' => $booking->client_first_name,
            'client_last_name' => $booking->client_last_name,
            'service' => [
                'id' => $booking->service?->id,
                'name' => $booking->service?->name,
                'duration_minutes' => $booking->service?->duration_minutes,
                'format' => $booking->service?->format?->value,
            ],
            'master' => [
                'slug' => $booking->master?->masterProfile?->slug,
                'name' => $booking->master?->fullName(),
                'business_name' => $booking->master?->masterProfile?->business_name,
            ],
        ];
    }

    private function userPayload(User $user): array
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
