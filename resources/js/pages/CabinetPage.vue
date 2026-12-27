<template>
    <section class="space-y-6">
        <!-- Заголовок кабинета -->
        <div class="flex flex-col justify-between gap-4 rounded-3xl border border-stone-200/90 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900">Мои записи</h1>
                <p v-if="auth.user" class="mt-1 text-sm text-stone-500">
                    {{ auth.user.first_name }} {{ auth.user.last_name }}
                    <span class="text-stone-300">·</span>
                    {{ auth.user.phone }}
                </p>
            </div>
            <router-link
                to="/"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Новая запись</span>
            </router-link>
        </div>

        <!-- Уведомление об ошибке/успехе -->
        <div
            v-if="notice"
            class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-sm"
            :class="
                notice.type === 'error'
                    ? 'border-rose-200 bg-rose-50 text-rose-800'
                    : 'border-teal-200 bg-teal-50 text-teal-900'
            "
        >
            <span>{{ notice.text }}</span>
            <button type="button" class="text-xs font-semibold opacity-70 hover:opacity-100" @click="notice = null">
                Закрыть
            </button>
        </div>

        <!-- Фильтры -->
        <div v-if="bookings.length" class="flex flex-wrap items-center gap-2">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition"
                :class="
                    activeTab === tab.id
                        ? 'bg-stone-900 text-white shadow-xs'
                        : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900'
                "
                @click="activeTab = tab.id"
            >
                <span>{{ tab.label }}</span>
                <span
                    class="rounded-full px-1.5 py-0.5 text-xs"
                    :class="activeTab === tab.id ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500'"
                >
                    {{ tab.count }}
                </span>
            </button>
        </div>

        <!-- Загрузка -->
        <div v-if="loading" class="space-y-3">
            <div v-for="n in 3" :key="n" class="h-28 animate-pulse rounded-2xl border border-stone-200 bg-white p-5"></div>
        </div>

        <!-- Список записей -->
        <div v-else-if="filteredBookings.length" class="space-y-3.5">
            <article
                v-for="booking in filteredBookings"
                :key="booking.uuid"
                class="overflow-hidden rounded-2xl border border-stone-200/90 bg-white p-5 shadow-xs transition hover:border-stone-300"
            >
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                                :class="statusBadgeClass(booking.status)"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(booking.status)"></span>
                                {{ statusLabel(booking.status) }}
                            </span>
                            <span class="text-sm font-semibold text-stone-900">
                                {{ formatDate(booking.starts_at) }}
                            </span>
                            <span class="rounded-lg bg-stone-100 px-2 py-0.5 text-xs font-semibold text-stone-700">
                                {{ formatTimeRange(booking.starts_at, booking.ends_at) }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-base font-semibold text-stone-900">
                                {{ booking.service?.name }}
                                <span v-if="booking.service?.duration_minutes" class="font-normal text-stone-500">
                                    · {{ booking.service.duration_minutes }} мин
                                </span>
                            </h2>
                            <p class="mt-0.5 text-sm text-stone-500">
                                Мастер:
                                <router-link
                                    v-if="booking.master?.slug"
                                    :to="`/b/${booking.master.slug}`"
                                    class="font-medium text-teal-700 hover:underline"
                                >
                                    {{ booking.master.business_name || booking.master.name }}
                                </router-link>
                                <span v-else class="font-medium text-stone-700">
                                    {{ booking.master?.business_name || booking.master?.name }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Действия -->
                    <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                        <button
                            v-if="booking.status === 'pending'"
                            type="button"
                            class="rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-teal-800 disabled:opacity-50"
                            :disabled="busyUuid === booking.uuid"
                            @click="confirm(booking.uuid)"
                        >
                            {{ busyUuid === booking.uuid ? 'Сохраняем…' : 'Подтвердить визит' }}
                        </button>

                        <template v-if="booking.status !== 'cancelled'">
                            <button
                                v-if="confirmCancelUuid !== booking.uuid"
                                type="button"
                                class="rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                                :disabled="busyUuid === booking.uuid"
                                @click="confirmCancelUuid = booking.uuid"
                            >
                                Отменить
                            </button>
                            <div
                                v-else
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs"
                            >
                                <span class="font-medium text-rose-800">Отменить запись?</span>
                                <button
                                    type="button"
                                    class="rounded-lg bg-rose-600 px-2.5 py-1 font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                                    :disabled="busyUuid === booking.uuid"
                                    @click="cancel(booking.uuid)"
                                >
                                    Да
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg bg-white px-2 py-1 font-medium text-stone-600 hover:bg-stone-100"
                                    @click="confirmCancelUuid = null"
                                >
                                    Нет
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </article>
        </div>

        <!-- Пустое состояние -->
        <div
            v-else
            class="rounded-3xl border border-dashed border-stone-300 bg-white p-10 text-center"
        >
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-stone-900">
                {{ bookings.length ? 'В этой категории записей нет' : 'У вас пока нет записей' }}
            </h2>
            <p class="mt-1 text-sm text-stone-500">
                {{
                    bookings.length
                        ? 'Попробуйте переключить фильтр выше.'
                        : 'Выберите мастера и удобное время — запись займёт меньше минуты.'
                }}
            </p>
            <router-link
                v-if="!bookings.length"
                to="/"
                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800"
            >
                Выбрать мастера
            </router-link>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const bookings = ref([]);
const loading = ref(true);
const activeTab = ref('active');
const busyUuid = ref(null);
const confirmCancelUuid = ref(null);
const notice = ref(null);

const activeBookings = computed(() => bookings.value.filter((b) => b.status !== 'cancelled'));
const cancelledBookings = computed(() => bookings.value.filter((b) => b.status === 'cancelled'));

const tabs = computed(() => [
    { id: 'active', label: 'Активные', count: activeBookings.value.length },
    { id: 'all', label: 'Все', count: bookings.value.length },
    { id: 'cancelled', label: 'Отменённые', count: cancelledBookings.value.length },
]);

const filteredBookings = computed(() => {
    if (activeTab.value === 'active') return activeBookings.value;
    if (activeTab.value === 'cancelled') return cancelledBookings.value;
    return bookings.value;
});

const load = async () => {
    if (!auth.token) {
        loading.value = false;
        return;
    }
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/client/bookings');
        bookings.value = data.bookings || [];
    } catch {
        notice.value = { type: 'error', text: 'Не удалось загрузить список записей.' };
    } finally {
        loading.value = false;
    }
};

const confirm = async (uuid) => {
    busyUuid.value = uuid;
    notice.value = null;
    try {
        await axios.post(`/api/v1/client/bookings/${uuid}/confirm`);
        await load();
        notice.value = { type: 'success', text: 'Запись подтверждена.' };
    } catch (e) {
        notice.value = { type: 'error', text: e.response?.data?.message || 'Не удалось подтвердить запись.' };
    } finally {
        busyUuid.value = null;
    }
};

const cancel = async (uuid) => {
    busyUuid.value = uuid;
    notice.value = null;
    try {
        await axios.post(`/api/v1/client/bookings/${uuid}/cancel`);
        confirmCancelUuid.value = null;
        await load();
        notice.value = { type: 'success', text: 'Запись отменена, время освободилось.' };
    } catch (e) {
        notice.value = { type: 'error', text: e.response?.data?.message || 'Не удалось отменить запись.' };
    } finally {
        busyUuid.value = null;
    }
};

const formatDate = (value) => {
    const str = new Date(value).toLocaleDateString('ru-RU', {
        weekday: 'short',
        day: 'numeric',
        month: 'long',
    });
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
};

const formatTimeRange = (start, end) => {
    const s = new Date(start).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    if (!end) return s;
    const e = new Date(end).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    return `${s} – ${e}`;
};

const statusLabel = (status) =>
    ({
        pending: 'Ожидает подтверждения',
        confirmed: 'Подтверждена',
        cancelled: 'Отменена',
    })[status] || status;

const statusBadgeClass = (status) =>
    ({
        pending: 'bg-amber-50 text-amber-800 ring-amber-200',
        confirmed: 'bg-teal-50 text-teal-800 ring-teal-200',
        cancelled: 'bg-stone-100 text-stone-600 ring-stone-200',
    })[status] || 'bg-stone-100 text-stone-700 ring-stone-200';

const statusDotClass = (status) =>
    ({
        pending: 'bg-amber-500',
        confirmed: 'bg-teal-600',
        cancelled: 'bg-stone-400',
    })[status] || 'bg-stone-400';

onMounted(load);
</script>
