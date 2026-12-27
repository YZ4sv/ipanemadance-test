<?php

namespace App\Filament\Master\Pages;

use App\Models\WebhookEndpoint;
use App\Models\WorkSchedule;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Src\Schedule\Domain\Enum\ScheduleMode;
use Src\Telemetry\Application\AuditLogger;

class ScheduleSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Расписание';

    protected static ?string $title = 'Настройки расписания';

    protected string $view = 'filament.master.schedule-settings';

    public ?array $data = [];

    private const DAY_NAMES = [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
    ];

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
            Section::make('График работы')
                ->description('Выберите удобный режим расписания: фиксированные дни недели или сменный цикл.')
                ->schema([
                    Select::make('mode')
                        ->label('Режим работы')
                        ->options([
                            'weekly' => 'По дням недели (Пн–Вс)',
                            'shift' => 'Сменный график (например, 2 через 2)',
                        ])
                        ->required()
                        ->live()
                        ->columnSpanFull(),

                    Repeater::make('weekly_rules')
                        ->label('Рабочие часы по дням недели')
                        ->schema([
                            Hidden::make('day'),
                            Toggle::make('is_working')
                                ->label('Рабочий день')
                                ->inline(false)
                                ->live(),
                            TimePicker::make('start')
                                ->label('Начало работы')
                                ->seconds(false)
                                ->disabled(fn ($get) => ! $get('is_working')),
                            TimePicker::make('end')
                                ->label('Окончание работы')
                                ->seconds(false)
                                ->disabled(fn ($get) => ! $get('is_working')),
                            TimePicker::make('break_start')
                                ->label('Перерыв с')
                                ->seconds(false)
                                ->disabled(fn ($get) => ! $get('is_working')),
                            TimePicker::make('break_end')
                                ->label('Перерыв до')
                                ->seconds(false)
                                ->disabled(fn ($get) => ! $get('is_working')),
                        ])
                        ->itemLabel(fn (array $state): string => (self::DAY_NAMES[(int) ($state['day'] ?? 0)] ?? 'День')
                            .' · '
                            .(! empty($state['is_working'])
                                ? (($state['start'] ?? '10:00').'–'.($state['end'] ?? '19:00'))
                                : 'Выходной'))
                        ->reorderable(false)
                        ->addable(false)
                        ->deletable(false)
                        ->columns(5)
                        ->columnSpanFull()
                        ->visible(fn ($get) => $get('mode') === 'weekly'),

                    TextInput::make('work_days')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(31)
                        ->label('Рабочих дней подряд')
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    TextInput::make('off_days')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(31)
                        ->label('Выходных дней подряд')
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    DatePicker::make('cycle_start_date')
                        ->label('Дата начала первого рабочего цикла')
                        ->displayFormat('d.m.Y')
                        ->format('Y-m-d')
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    TimePicker::make('shift_start')
                        ->label('Начало смены')
                        ->seconds(false)
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    TimePicker::make('shift_end')
                        ->label('Окончание смены')
                        ->seconds(false)
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    TimePicker::make('shift_break_start')
                        ->label('Перерыв с')
                        ->seconds(false)
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                    TimePicker::make('shift_break_end')
                        ->label('Перерыв до')
                        ->seconds(false)
                        ->visible(fn ($get) => $get('mode') === 'shift'),
                ])
                ->columns(2),

            Section::make('Параметры онлайн-записи')
                ->description('Влияют на то, какие слоты видят клиенты в календаре.')
                ->schema([
                    Select::make('timezone')
                        ->label('Часовой пояс')
                        ->options([
                            'Europe/Kaliningrad' => 'Калининград (UTC+2)',
                            'Europe/Moscow' => 'Москва (UTC+3)',
                            'Europe/Samara' => 'Самара (UTC+4)',
                            'Asia/Yekaterinburg' => 'Екатеринбург (UTC+5)',
                            'Asia/Omsk' => 'Омск (UTC+6)',
                            'Asia/Novosibirsk' => 'Новосибирск / Красноярск (UTC+7)',
                            'Asia/Irkutsk' => 'Иркутск (UTC+8)',
                            'Asia/Yakutsk' => 'Якутск (UTC+9)',
                            'Asia/Vladivostok' => 'Владивосток (UTC+10)',
                            'UTC' => 'UTC',
                        ])
                        ->searchable()
                        ->required(),
                    Select::make('slot_step_minutes')
                        ->label('Шаг сетки слотов')
                        ->options([
                            15 => 'Каждые 15 минут',
                            30 => 'Каждые 30 минут',
                            45 => 'Каждые 45 минут',
                            60 => 'Каждый час (60 минут)',
                        ])
                        ->required(),
                ])
                ->columns(2),

            Section::make('Интеграция Webhook')
                ->description('Опционально: отправляем подписанные HTTP-уведомления при создании, подтверждении или отмене записей.')
                ->collapsed()
                ->schema([
                    TextInput::make('webhook_url')
                        ->label('Webhook URL')
                        ->placeholder('https://example.com/webhooks/booking')
                        ->url(),
                    TextInput::make('webhook_secret')
                        ->label('Секретный ключ (HMAC)')
                        ->helperText('Если оставить пустым при указанном URL, ключ сгенерируется автоматически.'),
                ])
                ->columns(2),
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
