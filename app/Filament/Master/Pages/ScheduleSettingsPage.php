<?php

namespace App\Filament\Master\Pages;

use App\Models\WebhookEndpoint;
use App\Models\WorkSchedule;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Src\Schedule\Domain\Enum\ScheduleMode;
use Src\Telemetry\Application\AuditLogger;

class ScheduleSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = 'Расписание';

    protected static ?string $title = 'Настройки расписания';

    protected string $view = 'filament.master.schedule-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $user = auth()->user();
        $schedule = WorkSchedule::query()->firstOrCreate(
            ['master_id' => $user->id],
            ['mode' => ScheduleMode::Weekly, 'weekly_rules' => $this->defaultWeekly()],
        );
        $endpoint = WebhookEndpoint::query()->where('master_id', $user->id)->first();

        $this->form->fill([
            'mode' => $schedule->mode?->value ?? 'weekly',
            'weekly_rules' => $schedule->weekly_rules ?: $this->defaultWeekly(),
            'work_days' => $schedule->work_days ?: 2,
            'off_days' => $schedule->off_days ?: 2,
            'cycle_start_date' => optional($schedule->cycle_start_date)?->format('Y-m-d'),
            'shift_start' => $schedule->shift_start ?: '10:00',
            'shift_end' => $schedule->shift_end ?: '19:00',
            'shift_break_start' => $schedule->shift_break_start,
            'shift_break_end' => $schedule->shift_break_end,
            'timezone' => $user->masterProfile?->timezone ?: 'Europe/Moscow',
            'slot_step_minutes' => $user->masterProfile?->slot_step_minutes ?: 30,
            'webhook_url' => $endpoint?->url,
            'webhook_secret' => $endpoint?->secret,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('mode')->label('Режим')->options([
                'weekly' => 'По дням недели',
                'shift' => 'Сменный (N/M)',
            ])->required()->live(),
            Repeater::make('weekly_rules')->label('Дни недели')->schema([
                Select::make('day')->options([
                    1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс',
                ])->required(),
                Toggle::make('is_working')->label('Рабочий'),
                TimePicker::make('start')->seconds(false),
                TimePicker::make('end')->seconds(false),
                TimePicker::make('break_start')->seconds(false),
                TimePicker::make('break_end')->seconds(false),
            ])->visible(fn ($get) => $get('mode') === 'weekly')->columns(3),
            TextInput::make('work_days')->numeric()->label('Рабочих дней')->visible(fn ($get) => $get('mode') === 'shift'),
            TextInput::make('off_days')->numeric()->label('Выходных дней')->visible(fn ($get) => $get('mode') === 'shift'),
            TextInput::make('cycle_start_date')->label('Начало цикла (YYYY-MM-DD)')->visible(fn ($get) => $get('mode') === 'shift'),
            TimePicker::make('shift_start')->seconds(false)->visible(fn ($get) => $get('mode') === 'shift'),
            TimePicker::make('shift_end')->seconds(false)->visible(fn ($get) => $get('mode') === 'shift'),
            TimePicker::make('shift_break_start')->seconds(false)->visible(fn ($get) => $get('mode') === 'shift'),
            TimePicker::make('shift_break_end')->seconds(false)->visible(fn ($get) => $get('mode') === 'shift'),
            TextInput::make('timezone')->label('Часовой пояс')->required(),
            TextInput::make('slot_step_minutes')->numeric()->label('Шаг слотов, мин')->required(),
            TextInput::make('webhook_url')->label('Webhook URL')->url(),
            TextInput::make('webhook_secret')->label('Webhook secret'),
        ])->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $user = auth()->user();

        WorkSchedule::query()->updateOrCreate(
            ['master_id' => $user->id],
            [
                'mode' => $state['mode'],
                'weekly_rules' => $state['weekly_rules'] ?? $this->defaultWeekly(),
                'work_days' => $state['work_days'] ?? null,
                'off_days' => $state['off_days'] ?? null,
                'cycle_start_date' => $state['cycle_start_date'] ?? null,
                'shift_start' => $state['shift_start'] ?? null,
                'shift_end' => $state['shift_end'] ?? null,
                'shift_break_start' => $state['shift_break_start'] ?? null,
                'shift_break_end' => $state['shift_break_end'] ?? null,
            ],
        );

        $user->masterProfile?->update([
            'timezone' => $state['timezone'],
            'slot_step_minutes' => $state['slot_step_minutes'],
        ]);

        if (! empty($state['webhook_url'])) {
            WebhookEndpoint::query()->updateOrCreate(
                ['master_id' => $user->id],
                [
                    'url' => $state['webhook_url'],
                    'secret' => $state['webhook_secret'] ?: Str::random(32),
                    'is_active' => true,
                ],
            );
        }

        app(AuditLogger::class)->log('schedule.updated', $user, WorkSchedule::class, $user->id);
        Notification::make()->title('Расписание сохранено')->success()->send();
    }

    private function defaultWeekly(): array
    {
        $rules = [];
        for ($day = 1; $day <= 7; $day++) {
            $rules[] = [
                'day' => $day,
                'is_working' => $day <= 5,
                'start' => '10:00',
                'end' => '19:00',
                'break_start' => '14:00',
                'break_end' => '15:00',
            ];
        }

        return $rules;
    }
}
