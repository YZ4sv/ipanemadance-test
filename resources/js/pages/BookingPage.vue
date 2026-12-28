<template>
    <div class="space-y-6">
        <!-- Навигация назад -->
        <div>
            <router-link
                to="/"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 transition hover:text-teal-700"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Все мастера</span>
            </router-link>
        </div>

        <!-- Состояние загрузки -->
        <div v-if="loadingMaster" class="animate-pulse space-y-6">
            <div class="rounded-2xl border border-stone-200 bg-white p-6">
                <div class="flex items-center gap-4">
                    <div class="h-14 w-14 rounded-2xl bg-stone-200"></div>
                    <div class="space-y-2">
                        <div class="h-6 w-48 rounded bg-stone-200"></div>
                        <div class="h-4 w-32 rounded bg-stone-100"></div>
                    </div>
                </div>
            </div>
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="h-72 rounded-2xl border border-stone-200 bg-white p-6 lg:col-span-2"></div>
                <div class="h-52 rounded-2xl border border-stone-200 bg-white p-6"></div>
            </div>
        </div>

        <!-- Мастер не найден -->
        <div
            v-else-if="notFound"
            class="mx-auto max-w-lg rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-xs"
        >
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <h1 class="mt-4 text-xl font-bold text-stone-900">Мастер не найден</h1>
            <p class="mt-2 text-sm text-stone-500">
                Страница <span class="font-mono text-stone-700">/b/{{ slug }}</span> не существует или мастер временно не принимает записи.
            </p>
            <router-link
                to="/"
                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800"
            >
                Вернуться к списку мастеров
            </router-link>
        </div>

        <!-- Экран успешной записи -->
        <section
            v-else-if="success"
            class="mx-auto max-w-xl rounded-3xl border border-teal-200 bg-white p-7 shadow-sm sm:p-9"
        >
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 ring-1 ring-teal-200">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </div>

            <h1 class="mt-5 text-2xl font-bold tracking-tight text-stone-900">Вы успешно записаны!</h1>
            <p class="mt-1.5 text-sm text-stone-600">
                Заявка отправлена мастеру. Вы можете подтвердить или отменить визит в личном кабинете.
            </p>

            <div class="mt-6 space-y-3 rounded-2xl border border-stone-200/80 bg-stone-50 p-5 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Мастер</span>
                    <span class="font-semibold text-stone-900">{{ masterTitle }}</span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Услуга</span>
                    <span class="font-medium text-stone-900">
                        {{ success.service?.name || selectedService?.name }}
                        <span class="text-stone-500">· {{ success.service?.duration_minutes || selectedService?.duration_minutes }} мин</span>
                    </span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-stone-500">Дата и время</span>
                    <span class="font-semibold text-stone-900">{{ formatDateTime(success.starts_at) }}</span>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-stone-200/70 pt-3">
                    <span class="text-stone-500">Статус</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        {{ statusLabel(success.status) }}
                    </span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <router-link
                    :to="auth.user ? '/my' : '/login'"
                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800"
                >
                    {{ auth.user ? 'Перейти в мои записи' : 'Войти в личный кабинет' }}
                </router-link>
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-50"
                    @click="resetBooking"
                >
                    Записаться ещё раз
                </button>
            </div>
        </section>

        <!-- Основной поток записи -->
        <template v-else-if="master">
            <!-- Шапка мастера -->
            <section class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-teal-700 text-lg font-bold text-white shadow-sm">
                            {{ masterInitials }}
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ masterTitle }}</h1>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-stone-500">
                                <span v-if="master.business_name">{{ master.first_name }} {{ master.last_name }}</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-4 w-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ timezoneLabel }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Индикатор шагов -->
                    <ol class="flex items-center gap-1.5 text-xs font-medium sm:gap-2">
                        <li
                            v-for="step in steps"
                            :key="step.num"
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 transition"
                            :class="
                                step.done
                                    ? 'bg-teal-50 text-teal-800 ring-1 ring-teal-200'
                                    : step.active
                                        ? 'bg-stone-900 text-white'
                                        : 'bg-stone-100 text-stone-400'
                            "
                        >
                            <span class="font-bold">{{ step.done ? '✓' : step.num }}</span>
                            <span class="hidden sm:inline">{{ step.label }}</span>
                        </li>
                    </ol>
                </div>
            </section>

            <div class="grid items-start gap-6 lg:grid-cols-3">
                <!-- Левая колонка: шаги выбора -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Шаг 1: Услуга -->
                    <section class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 text-xs font-bold text-teal-700 ring-1 ring-teal-100">
                                1
                            </span>
                            <h2 class="text-lg font-semibold text-stone-900">Выберите услугу</h2>
                        </div>

                        <div v-if="!master.services.length" class="mt-4 rounded-xl bg-stone-50 p-4 text-sm text-stone-500">
                            У мастера пока нет активных услуг для онлайн-записи.
                        </div>

                        <div v-else class="mt-4 grid gap-3 sm:grid-cols-2">
                            <button
                                v-for="service in master.services"
                                :key="service.id"
                                type="button"
                                class="flex items-start justify-between gap-3 rounded-2xl border p-4 text-left transition"
                                :class="
                                    selectedService?.id === service.id
                                        ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-600/15'
                                        : 'border-stone-200 bg-white hover:border-stone-300 hover:bg-stone-50/70'
                                "
                                @click="selectService(service)"
                            >
                                <div class="space-y-1.5">
                                    <p class="font-semibold text-stone-900">{{ service.name }}</p>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            {{ service.duration_minutes }} мин
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 font-medium"
                                            :class="
                                                service.format === 'group'
                                                    ? 'bg-sky-50 text-sky-700'
                                                    : 'bg-stone-100 text-stone-600'
                                            "
                                        >
                                            {{
                                                service.format === 'group'
                                                    ? `Групповая · до ${service.max_participants} чел.`
                                                    : 'Индивидуальная'
                                            }}
                                        </span>
                                    </div>
                                </div>

                                <span
                                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition"
                                    :class="
                                        selectedService?.id === service.id
                                            ? 'border-teal-700 bg-teal-700 text-white'
                                            : 'border-stone-300 bg-white'
                                    "
                                >
                                    <span v-if="selectedService?.id === service.id" class="h-2 w-2 rounded-full bg-white"></span>
                                </span>
                            </button>
                        </div>
                    </section>

                    <!-- Шаг 2: Визуальный календарь -->
                    <section class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 text-xs font-bold text-teal-700 ring-1 ring-teal-100">
                                    2
                                </span>
                                <h2 class="text-lg font-semibold text-stone-900">Выберите дату</h2>
                            </div>

                            <div class="flex items-center gap-1 rounded-xl border border-stone-200 bg-stone-50 p-1">
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-stone-600 transition hover:bg-white hover:text-stone-900 disabled:opacity-35"
                                    :disabled="!canGoPrevMonth || loadingCalendar"
                                    aria-label="Предыдущий месяц"
                                    @click="shiftMonth(-1)"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                    </svg>
                                </button>
                                <span class="min-w-[136px] text-center text-sm font-semibold text-stone-800">
                                    {{ monthTitle }}
                                </span>
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-stone-600 transition hover:bg-white hover:text-stone-900 disabled:opacity-35"
                                    :disabled="loadingCalendar"
                                    aria-label="Следующий месяц"
                                    @click="shiftMonth(1)"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Сетка календаря -->
                        <div class="mt-4">
                            <div class="grid grid-cols-7 gap-1 text-center text-xs font-medium text-stone-400">
                                <div v-for="wd in WEEKDAYS" :key="wd" class="py-1.5">{{ wd }}</div>
                            </div>

                            <div
                                class="mt-1 grid grid-cols-7 gap-1.5 transition-opacity"
                                :class="loadingCalendar ? 'opacity-50' : ''"
                            >
                                <div
                                    v-for="cell in calendarCells"
                                    :key="cell.key"
                                    class="aspect-square sm:aspect-auto sm:h-11"
                                >
                                    <button
                                        v-if="cell.date"
                                        type="button"
                                        class="relative flex h-full w-full flex-col items-center justify-center rounded-xl text-sm font-medium transition"
                                        :class="calendarCellClass(cell)"
                                        :disabled="!cell.selectable"
                                        @click="selectDate(cell.date)"
                                    >
                                        <span>{{ cell.day }}</span>
                                        <span
                                            v-if="cell.isToday"
                                            class="absolute bottom-1 h-1 w-1 rounded-full"
                                            :class="selectedDate === cell.date ? 'bg-white' : 'bg-teal-600'"
                                        ></span>
                                    </button>
                                </div>
                            </div>

                            <!-- Легенда и подсказка если в месяце нет будущих дней -->
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3 text-xs text-stone-500">
                                <div class="flex items-center gap-4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-3 w-3 rounded border border-teal-200 bg-teal-50"></span>
                                        Есть запись
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-3 w-3 rounded bg-teal-700"></span>
                                        Выбрано
                                    </span>
                                </div>
                                <button
                                    v-if="!hasSelectableDatesInMonth && !loadingCalendar"
                                    type="button"
                                    class="font-semibold text-teal-700 hover:text-teal-800"
                                    @click="shiftMonth(1)"
                                >
                                    Нет свободных дней в этом месяце · Открыть следующий →
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- Шаг 3: Выбор времени -->
                    <section
                        v-if="selectedDate"
                        ref="slotsSection"
                        class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 text-xs font-bold text-teal-700 ring-1 ring-teal-100">
                                    3
                                </span>
                                <h2 class="text-lg font-semibold text-stone-900">Выберите время</h2>
                            </div>
                            <span class="text-sm text-stone-500">{{ formatDateLong(selectedDate) }}</span>
                        </div>

                        <div v-if="loadingSlots" class="mt-4 grid grid-cols-3 gap-2.5 sm:grid-cols-4 md:grid-cols-5">
                            <div v-for="n in 8" :key="n" class="h-11 animate-pulse rounded-xl bg-stone-100"></div>
                        </div>

                        <div v-else-if="slots.length" class="mt-4 grid grid-cols-3 gap-2.5 sm:grid-cols-4 md:grid-cols-5">
                            <button
                                v-for="slot in slots"
                                :key="slot.starts_at"
                                type="button"
                                class="flex flex-col items-center justify-center rounded-xl border px-2 py-2.5 text-sm font-semibold transition"
                                :class="
                                    selectedSlot?.starts_at === slot.starts_at
                                        ? 'border-teal-700 bg-teal-700 text-white shadow-sm'
                                        : 'border-stone-200 bg-white text-stone-800 hover:border-teal-400 hover:bg-teal-50/50'
                                "
                                @click="selectSlot(slot)"
                            >
                                <span>{{ time(slot.starts_at) }}</span>
                                <span
                                    v-if="selectedService?.format === 'group'"
                                    class="mt-0.5 text-[11px] font-normal"
                                    :class="selectedSlot?.starts_at === slot.starts_at ? 'text-teal-100' : 'text-stone-500'"
                                >
                                    {{ slot.spots_left }}/{{ slot.max_participants }} мест
                                </span>
                            </button>
                        </div>

                        <div v-else class="mt-4 rounded-2xl bg-stone-50 p-5 text-center text-sm text-stone-600">
                            <p class="font-medium text-stone-800">На эту дату свободных окон нет</p>
                            <p class="mt-1 text-stone-500">Выберите другой доступный день в календаре выше.</p>
                        </div>
                    </section>

                    <!-- Шаг 4: Контакты и подтверждение -->
                    <section
                        v-if="selectedSlot"
                        ref="formSection"
                        class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 text-xs font-bold text-teal-700 ring-1 ring-teal-100">
                                4
                            </span>
                            <h2 class="text-lg font-semibold text-stone-900">Ваши контакты и подтверждение</h2>
                        </div>

                        <div
                            v-if="isAuthenticatedClient"
                            class="mt-4 flex items-center gap-3 rounded-2xl border border-teal-200 bg-teal-50/70 px-4 py-3 text-sm text-teal-900"
                        >
                            <svg class="h-5 w-5 shrink-0 text-teal-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>
                                Вы вошли как <strong>{{ auth.user.first_name }} {{ auth.user.last_name }}</strong>
                                ({{ auth.user.phone }}) — повторное подтверждение по SMS не требуется.
                            </span>
                        </div>

                        <form class="mt-5 space-y-4" @submit.prevent="book">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-stone-600">Имя *</label>
                                    <input
                                        v-model="form.first_name"
                                        type="text"
                                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                                        placeholder="Иван"
                                        required
                                    >
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-stone-600">Фамилия *</label>
                                    <input
                                        v-model="form.last_name"
                                        type="text"
                                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                                        placeholder="Петров"
                                        required
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-stone-600">Номер телефона *</label>
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <input
                                        :value="form.phone"
                                        type="tel"
                                        class="flex-1 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15 disabled:bg-stone-50 disabled:text-stone-500"
                                        placeholder="+79991234567"
                                        inputmode="tel"
                                        maxlength="12"
                                        :readonly="isAuthenticatedClient"
                                        required
                                        @input="onPhoneInput"
                                    >
                                    <button
                                        v-if="!isAuthenticatedClient"
                                        type="button"
                                        class="shrink-0 rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-45"
                                        :disabled="!phoneValid || sendingCode || retryAfter > 0"
                                        @click="sendCode"
                                    >
                                        <span v-if="sendingCode">Отправляем…</span>
                                        <span v-else-if="retryAfter > 0">Повтор через {{ retryAfter }} с</span>
                                        <span v-else>{{ codeSent ? 'Отправить снова' : 'Получить SMS-код' }}</span>
                                    </button>
                                </div>
                                <p v-if="form.phone && !phoneValid" class="mt-1.5 text-xs text-rose-600">
                                    {{ PHONE_HINT }}
                                </p>
                            </div>

                            <div v-if="!isAuthenticatedClient && codeSent" class="rounded-2xl border border-teal-100 bg-teal-50/50 p-4">
                                <label class="mb-1.5 block text-xs font-medium text-teal-900">Код из SMS *</label>
                                <input
                                    v-model="form.code"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="6"
                                    class="w-full rounded-xl border border-teal-200 bg-white px-3.5 py-2.5 text-base font-semibold tracking-widest text-stone-900 placeholder:font-normal placeholder:tracking-normal placeholder:text-stone-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                                    placeholder="0000"
                                    required
                                >
                                <p class="mt-1.5 text-xs text-teal-800/80">
                                    Код отправлен на {{ form.phone }}. В демо-режиме используйте код <strong class="font-mono">0000</strong>.
                                </p>
                            </div>

                            <div
                                v-if="error"
                                class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700"
                            >
                                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                                <span>{{ error }}</span>
                            </div>

                            <button
                                type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-45"
                                :disabled="!canSubmit || submitting"
                            >
                                <span>{{ submitting ? 'Оформляем запись…' : 'Подтвердить запись' }}</span>
                                <svg v-if="!submitting" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </button>

                            <p v-if="!isAuthenticatedClient && !codeSent" class="text-center text-xs text-stone-500">
                                Сначала введите телефон и нажмите «Получить SMS-код», чтобы подтвердить запись.
                            </p>
                        </form>
                    </section>
                </div>

                <!-- Правая колонка: Sticky сводка записи -->
                <aside class="lg:sticky lg:top-24">
                    <div class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:p-6">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-stone-400">Ваша запись</h3>

                        <dl class="mt-4 space-y-3.5 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-stone-500">Мастер</dt>
                                <dd class="text-right font-semibold text-stone-900">{{ masterTitle }}</dd>
                            </div>

                            <div class="flex items-start justify-between gap-3 border-t border-stone-100 pt-3">
                                <dt class="text-stone-500">Услуга</dt>
                                <dd class="text-right">
                                    <span v-if="selectedService" class="font-medium text-stone-900">
                                        {{ selectedService.name }}
                                        <span class="block text-xs text-stone-500">{{ selectedService.duration_minutes }} мин</span>
                                    </span>
                                    <span v-else class="text-stone-400">Не выбрана</span>
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-3 border-t border-stone-100 pt-3">
                                <dt class="text-stone-500">Дата</dt>
                                <dd class="text-right">
                                    <span v-if="selectedDate" class="font-medium text-stone-900">
                                        {{ formatDateShort(selectedDate) }}
                                    </span>
                                    <span v-else class="text-stone-400">Выберите день</span>
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-3 border-t border-stone-100 pt-3">
                                <dt class="text-stone-500">Время</dt>
                                <dd class="text-right">
                                    <span v-if="selectedSlot" class="font-semibold text-teal-800">
                                        {{ time(selectedSlot.starts_at) }} – {{ time(selectedSlot.ends_at) }}
                                    </span>
                                    <span v-else class="text-stone-400">Выберите слот</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-5 rounded-2xl bg-stone-50 p-3.5 text-xs leading-relaxed text-stone-500">
                            <template v-if="!selectedService">
                                Выберите услугу, чтобы перейти к подбору даты.
                            </template>
                            <template v-else-if="!selectedDate">
                                Выберите подсвеченный день в календаре, чтобы увидеть свободные окна.
                            </template>
                            <template v-else-if="!selectedSlot">
                                Нажмите на удобное время, чтобы заполнить контакты и завершить запись.
                            </template>
                            <template v-else>
                                Всё готово! Проверьте данные и нажмите «Подтвердить запись».
                            </template>
                        </div>
                    </div>
                </aside>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import axios from 'axios';
import { isValidPhone, normalizePhoneInput, PHONE_HINT } from '../phone';
import { useAuthStore } from '../stores/auth';

const WEEKDAYS = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

const props = defineProps({ slug: String });
const auth = useAuthStore();

const loadingMaster = ref(true);
const notFound = ref(false);
const master = ref(null);

const selectedService = ref(null);
const currentMonthStr = () => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
};
const todayStr = () => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
};

const month = ref(currentMonthStr());
const dates = ref([]);
const loadingCalendar = ref(false);
const selectedDate = ref('');

const slots = ref([]);
const loadingSlots = ref(false);
const selectedSlot = ref(null);

const codeSent = ref(false);
const sendingCode = ref(false);
const submitting = ref(false);
const retryAfter = ref(0);
const error = ref('');
const success = ref(null);

const slotsSection = ref(null);
const formSection = ref(null);

let retryTimer = null;

const form = reactive({
    first_name: auth.user?.first_name || '',
    last_name: auth.user?.last_name || '',
    phone: auth.user?.phone || '',
    code: '0000',
});

const isAuthenticatedClient = computed(() => Boolean(auth.token && auth.user && auth.user.role === 'client'));
const phoneValid = computed(() => isValidPhone(form.phone));

const masterTitle = computed(() => {
    if (!master.value) return '';
    return master.value.business_name || `${master.value.first_name} ${master.value.last_name}`;
});

const masterInitials = computed(() => {
    if (!master.value) return 'М';
    const f = (master.value.first_name || '').trim().charAt(0);
    const l = (master.value.last_name || '').trim().charAt(0);
    return (f + l).toUpperCase() || 'М';
});

const timezoneLabel = computed(() => {
    const tz = master.value?.timezone || 'Europe/Moscow';
    const map = {
        'Europe/Moscow': 'Москва (UTC+3)',
        'Europe/Samara': 'Самара (UTC+4)',
        'Asia/Yekaterinburg': 'Екатеринбург (UTC+5)',
        'Asia/Novosibirsk': 'Новосибирск (UTC+7)',
        'Asia/Vladivostok': 'Владивосток (UTC+10)',
    };
    return map[tz] || tz;
});

const steps = computed(() => [
    { num: 1, label: 'Услуга', done: Boolean(selectedService.value), active: !selectedService.value },
    { num: 2, label: 'Дата', done: Boolean(selectedDate.value), active: Boolean(selectedService.value) && !selectedDate.value },
    { num: 3, label: 'Время', done: Boolean(selectedSlot.value), active: Boolean(selectedDate.value) && !selectedSlot.value },
    { num: 4, label: 'Запись', done: Boolean(success.value), active: Boolean(selectedSlot.value) && !success.value },
]);

const canGoPrevMonth = computed(() => month.value > currentMonthStr());

const ucfirst = (str) => (str ? str.charAt(0).toUpperCase() + str.slice(1) : '');

const monthTitle = computed(() => {
    const [y, m] = month.value.split('-').map(Number);
    const formatted = new Date(y, m - 1, 1)
        .toLocaleDateString('ru-RU', { month: 'long', year: 'numeric' })
        .replace(/\s*г\.?$/i, '');
    return ucfirst(formatted);
});

const availableSet = computed(() => new Set(dates.value));

const calendarCells = computed(() => {
    const [y, m] = month.value.split('-').map(Number);
    const first = new Date(y, m - 1, 1);
    const daysInMonth = new Date(y, m, 0).getDate();
    const offset = (first.getDay() + 6) % 7; // Monday = 0
    const today = todayStr();
    const cells = [];

    for (let i = 0; i < offset; i++) {
        cells.push({ key: `empty-${i}`, date: null });
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const iso = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const isPast = iso < today;
        const isAvailable = availableSet.value.has(iso);
        cells.push({
            key: iso,
            date: iso,
            day: d,
            isToday: iso === today,
            isPast,
            isAvailable,
            selectable: !isPast && isAvailable,
        });
    }

    return cells;
});

const hasSelectableDatesInMonth = computed(() => calendarCells.value.some((c) => c.selectable));

const calendarCellClass = (cell) => {
    if (selectedDate.value === cell.date) {
        return 'bg-teal-700 text-white shadow-sm ring-2 ring-teal-700/20';
    }
    if (cell.selectable) {
        return 'border border-teal-200 bg-teal-50/70 text-teal-900 hover:border-teal-500 hover:bg-teal-100/80';
    }
    if (cell.isPast) {
        return 'cursor-not-allowed text-stone-300';
    }
    return 'cursor-not-allowed bg-stone-50 text-stone-400';
};

const canSubmit = computed(() => {
    if (!selectedService.value || !selectedSlot.value) return false;
    if (!form.first_name.trim() || !form.last_name.trim() || !phoneValid.value) return false;
    if (isAuthenticatedClient.value) return true;
    return codeSent.value && form.code.trim().length > 0;
});

const onPhoneInput = (event) => {
    if (isAuthenticatedClient.value) return;
    const next = normalizePhoneInput(event.target.value);
    if (next !== form.phone) {
        codeSent.value = false;
        startRetryTimer(0);
    }
    form.phone = next;
};

const startRetryTimer = (seconds) => {
    retryAfter.value = seconds;
    if (retryTimer) clearInterval(retryTimer);
    if (seconds <= 0) return;
    retryTimer = setInterval(() => {
        if (retryAfter.value <= 1) {
            retryAfter.value = 0;
            clearInterval(retryTimer);
            retryTimer = null;
        } else {
            retryAfter.value -= 1;
        }
    }, 1000);
};

const loadMaster = async () => {
    loadingMaster.value = true;
    notFound.value = false;
    success.value = null;
    error.value = '';
    selectedDate.value = '';
    selectedSlot.value = null;
    slots.value = [];

    try {
        const { data } = await axios.get(`/api/v1/masters/${props.slug}`);
        master.value = data;
        document.title = `${data.business_name || data.first_name} — Онлайн-запись`;
        if (data.services.length > 0) {
            selectedService.value = data.services[0];
        }
        month.value = currentMonthStr();
        await loadCalendar();

        // Если в текущем месяце уже нет будущих рабочих дней — сразу показываем следующий месяц
        if (!hasSelectableDatesInMonth.value) {
            await shiftMonth(1);
        }
    } catch {
        notFound.value = true;
        master.value = null;
    } finally {
        loadingMaster.value = false;
    }
};

const loadCalendar = async () => {
    loadingCalendar.value = true;
    try {
        const { data } = await axios.get(`/api/v1/masters/${props.slug}/calendar`, {
            params: { month: month.value },
        });
        dates.value = data.dates || [];
    } finally {
        loadingCalendar.value = false;
    }
};

const shiftMonth = async (delta) => {
    const [y, m] = month.value.split('-').map(Number);
    const next = new Date(y, m - 1 + delta, 1);
    const nextStr = `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}`;
    if (nextStr < currentMonthStr()) return;
    month.value = nextStr;
    selectedDate.value = '';
    selectedSlot.value = null;
    slots.value = [];
    await loadCalendar();
};

const selectService = async (service) => {
    selectedService.value = service;
    selectedSlot.value = null;
    error.value = '';
    if (selectedDate.value) {
        await loadSlots();
    }
};

const selectDate = async (date) => {
    selectedDate.value = date;
    selectedSlot.value = null;
    error.value = '';
    await loadSlots();
    await nextTick();
    slotsSection.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
};

const selectSlot = async (slot) => {
    selectedSlot.value = slot;
    error.value = '';
    await nextTick();
    formSection.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
};

const loadSlots = async () => {
    if (!selectedService.value || !selectedDate.value) return;
    loadingSlots.value = true;
    try {
        const { data } = await axios.get(`/api/v1/masters/${props.slug}/slots`, {
            params: { service_id: selectedService.value.id, date: selectedDate.value },
        });
        slots.value = data.slots || [];
    } finally {
        loadingSlots.value = false;
    }
};

const sendCode = async () => {
    error.value = '';
    if (!phoneValid.value) {
        error.value = PHONE_HINT;
        return;
    }
    sendingCode.value = true;
    try {
        await axios.post('/api/v1/auth/otp/send', { phone: form.phone, purpose: 'booking' });
        codeSent.value = true;
        startRetryTimer(60);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось отправить код';
        if (e.response?.data?.retry_after) {
            startRetryTimer(e.response.data.retry_after);
        }
    } finally {
        sendingCode.value = false;
    }
};

const book = async () => {
    error.value = '';
    if (!phoneValid.value) {
        error.value = PHONE_HINT;
        return;
    }
    submitting.value = true;
    try {
        const payload = {
            service_id: selectedService.value.id,
            starts_at: selectedSlot.value.starts_at,
            first_name: form.first_name.trim(),
            last_name: form.last_name.trim(),
            phone: form.phone,
            code: isAuthenticatedClient.value ? null : form.code.trim(),
        };
        const { data } = await axios.post(`/api/v1/masters/${props.slug}/bookings`, payload);
        if (data.token && data.user) {
            auth.setSession(data.token, data.user);
        }
        success.value = data.booking;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось оформить запись. Проверьте код или выберите другое время.';
        if (e.response?.status === 422 && selectedDate.value) {
            await loadSlots();
        }
    } finally {
        submitting.value = false;
    }
};

const resetBooking = async () => {
    success.value = null;
    selectedSlot.value = null;
    codeSent.value = false;
    error.value = '';
    if (selectedDate.value) {
        await loadSlots();
    }
};

const time = (value) => new Date(value).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });

const formatDateLong = (isoDate) => {
    const [y, m, d] = isoDate.split('-').map(Number);
    return ucfirst(
        new Date(y, m - 1, d).toLocaleDateString('ru-RU', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
        }),
    );
};

const formatDateShort = (isoDate) => {
    const [y, m, d] = isoDate.split('-').map(Number);
    return ucfirst(
        new Date(y, m - 1, d).toLocaleDateString('ru-RU', {
            weekday: 'short',
            day: 'numeric',
            month: 'long',
        }),
    );
};

const formatDateTime = (value) =>
    new Date(value).toLocaleString('ru-RU', {
        day: 'numeric',
        month: 'long',
        hour: '2-digit',
        minute: '2-digit',
    });

const statusLabel = (status) =>
    ({
        pending: 'Ожидает подтверждения',
        confirmed: 'Подтверждена',
        cancelled: 'Отменена',
    })[status] || status;

watch(() => props.slug, loadMaster);

watch(
    () => auth.user,
    (user, prevUser) => {
        if (user && user.role === 'client') {
            if (!form.first_name && user.first_name) form.first_name = user.first_name;
            if (!form.last_name && user.last_name) form.last_name = user.last_name;
            if (user.phone) form.phone = user.phone;
            startRetryTimer(0);
        } else if (!user) {
            if (!selectedSlot.value && prevUser) {
                if (form.first_name === (prevUser.first_name || '')) form.first_name = '';
                if (form.last_name === (prevUser.last_name || '')) form.last_name = '';
                if (form.phone === (prevUser.phone || '')) form.phone = '';
            }
            codeSent.value = false;
            startRetryTimer(0);
        }
    },
);

onMounted(loadMaster);
onUnmounted(() => {
    if (retryTimer) clearInterval(retryTimer);
});
</script>
