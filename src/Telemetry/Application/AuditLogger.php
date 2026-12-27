<?php

namespace Src\Telemetry\Application;

use App\Models\AuditLog;
use App\Models\User;
use Src\Telemetry\Domain\Service\SensitiveDataMasker;

final class AuditLogger
{
    public function __construct(private SensitiveDataMasker $masker) {}

    public function log(
        string $action,
        ?User $actor = null,
        ?string $subjectType = null,
        string|int|null $subjectId = null,
        array $metadata = [],
        ?string $ip = null,
    ): void {
        AuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'actor_role' => $actor?->role?->value,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId !== null ? (string) $subjectId : null,
            'metadata' => $this->masker->mask($metadata),
            'ip_address' => $ip ?? request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
