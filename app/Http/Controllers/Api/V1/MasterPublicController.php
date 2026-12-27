<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MasterProfile;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Booking\Domain\Service\SlotAvailabilityService;
use Src\Identity\Domain\Enum\UserRole;

class MasterPublicController extends Controller
{
    public function index(): JsonResponse
    {
        $profiles = MasterProfile::query()
            ->whereHas('user', fn ($q) => $q->where('role', UserRole::Master))
            ->with([
                'user.workSchedule',
                'user.services' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            ])
            ->orderBy('id')
            ->get();

        return response()->json([
            'masters' => $profiles->map(fn (MasterProfile $profile) => [
                'slug' => $profile->slug,
                'business_name' => $profile->business_name,
                'first_name' => $profile->user->first_name,
                'last_name' => $profile->user->last_name,
                'timezone' => $profile->timezone,
                'schedule_mode' => $profile->user->workSchedule?->mode?->value ?? 'weekly',
                'services' => $profile->user->services
                    ->map(fn (Service $service) => $this->servicePayload($service))
                    ->values(),
            ])->values(),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $profile = $this->profile($slug);
        $master = $profile->user;
        $services = Service::query()
            ->where('master_id', $master->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Service $service) => $this->servicePayload($service));

        return response()->json([
            'slug' => $profile->slug,
            'business_name' => $profile->business_name,
            'first_name' => $master->first_name,
            'last_name' => $master->last_name,
            'timezone' => $profile->timezone,
            'services' => $services,
        ]);
    }

    public function calendar(Request $request, string $slug, SlotAvailabilityService $slots): JsonResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);
        $master = $this->profile($slug)->user;

        return response()->json([
            'dates' => $slots->availableDates($master, $data['month']),
        ]);
    }

    public function slots(Request $request, string $slug, SlotAvailabilityService $slots): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $master = $this->profile($slug)->user;
        $service = Service::query()
            ->where('master_id', $master->id)
            ->where('id', $data['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json([
            'slots' => $slots->slotsFor($master, $service, $data['date']),
        ]);
    }

    private function profile(string $slug): MasterProfile
    {
        $profile = MasterProfile::query()->where('slug', $slug)->with('user')->firstOrFail();
        abort_unless($profile->user?->role === UserRole::Master, 404);

        return $profile;
    }

    private function servicePayload(Service $service): array
    {
        return [
            'id' => $service->id,
            'uuid' => $service->uuid,
            'name' => $service->name,
            'duration_minutes' => $service->duration_minutes,
            'format' => $service->format->value,
            'max_participants' => $service->max_participants,
        ];
    }
}
