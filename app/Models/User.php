<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Src\Identity\Domain\Enum\UserRole;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'uuid',
        'role',
        'first_name',
        'last_name',
        'phone',
        'email',
        'password',
        'telegram_id',
        'telegram_username',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'password' => 'hashed',
            'telegram_id' => 'integer',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->role === UserRole::Admin,
            'master' => $this->role === UserRole::Master,
            default => false,
        };
    }

    public function getFilamentName(): string
    {
        return trim($this->first_name.' '.$this->last_name) ?: $this->phone;
    }

    public function getNameAttribute(): string
    {
        return $this->getFilamentName();
    }

    public function masterProfile(): HasOne
    {
        return $this->hasOne(MasterProfile::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'master_id');
    }

    public function workSchedule(): HasOne
    {
        return $this->hasOne(WorkSchedule::class, 'master_id');
    }

    public function scheduleOverrides(): HasMany
    {
        return $this->hasMany(ScheduleOverride::class, 'master_id');
    }

    public function masterBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'master_id');
    }

    public function clientBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    public function webhookEndpoint(): HasOne
    {
        return $this->hasOne(WebhookEndpoint::class, 'master_id');
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
