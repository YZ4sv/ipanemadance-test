<template>
    <div class="space-y-12">
        <!-- Hero -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-900 via-teal-800 to-emerald-800 px-6 py-10 text-white shadow-lg sm:px-10 sm:py-14">
            <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-teal-400/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-64 w-64 rounded-full bg-emerald-300/10 blur-3xl"></div>

            <div class="relative max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-teal-100 ring-1 ring-white/15">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Онлайн-запись · Сайт и Telegram Mini App
                </span>

                <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl sm:leading-tight">
                    Запись к мастеру за минуту — без звонков и переписок
                </h1>

                <p class="mt-4 text-base leading-relaxed text-teal-50/90 sm:text-lg">
                    Выберите специалиста, подходящую услугу и свободное время. Подтверждение по SMS-коду,
                    а управление записями — в личном кабинете или в Telegram.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a
                        href="#masters"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-teal-900 shadow-sm transition hover:bg-teal-50"
                    >
                        <span>Выбрать мастера</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                        </svg>
                    </a>
                    <a
                        href="/master"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 py-2.5 text-sm font-medium text-white backdrop-blur-xs transition hover:bg-white/20"
                    >
                        <span>Кабинет мастера</span>
                    </a>
                    <router-link
                        :to="auth.user ? '/my' : '/login'"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-medium text-teal-100 transition hover:text-white"
                    >
                        <span>{{ auth.user ? 'Мои записи' : 'Вход для клиента' }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </router-link>
                </div>
            </div>
        </section>

        <!-- Живой каталог мастеров -->
        <section id="masters" class="scroll-mt-24 space-y-5">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-stone-900">Доступные мастера</h2>
                    <p class="mt-1 text-sm text-stone-500">
                        Нажмите на карточку, чтобы увидеть актуальный календарь и свободные окна
                    </p>
                </div>

                <!-- Быстрый переход по короткой ссылке -->
                <form class="flex w-full items-center gap-2 sm:w-auto" @submit.prevent="goToSlug">
                    <div class="relative flex-1 sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-medium text-stone-400">
                            /b/
                        </span>
                        <input
                            v-model="slug"
                            type="text"
                            class="w-full rounded-xl border border-stone-200 bg-white py-2 pl-9 pr-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-xs transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                            placeholder="код мастера, напр. anna"
                        >
                    </div>
                    <button
                        type="submit"
                        class="shrink-0 rounded-xl bg-stone-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-stone-800 disabled:opacity-40"
                        :disabled="!slug.trim()"
                    >
                        Открыть
                    </button>
                </form>
            </div>

            <!-- Скелетон загрузки -->
            <div v-if="loading" class="grid gap-4 md:grid-cols-2">
                <div v-for="n in 2" :key="n" class="animate-pulse rounded-2xl border border-stone-200 bg-white p-6">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 rounded-2xl bg-stone-200"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-4 w-40 rounded bg-stone-200"></div>
                            <div class="h-3 w-28 rounded bg-stone-100"></div>
                        </div>
                    </div>
                    <div class="mt-5 flex gap-2">
                        <div class="h-6 w-28 rounded-full bg-stone-100"></div>
                        <div class="h-6 w-32 rounded-full bg-stone-100"></div>
                    </div>
                </div>
            </div>

            <!-- Карточки мастеров -->
            <div v-else-if="masters.length" class="grid gap-4 md:grid-cols-2">
                <router-link
                    v-for="master in masters"
                    :key="master.slug"
                    :to="`/b/${master.slug}`"
                    class="group flex flex-col justify-between rounded-2xl border border-stone-200/90 bg-white p-6 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-base font-bold text-teal-800 ring-1 ring-teal-100 transition group-hover:bg-teal-700 group-hover:text-white"
                                >
                                    {{ initials(master) }}
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-stone-900 transition group-hover:text-teal-800">
                                        {{ master.business_name || `${master.first_name} ${master.last_name}` }}
                                    </h3>
                                    <p class="text-sm text-stone-500">
                                        {{ master.first_name }} {{ master.last_name }}
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-600">
                                {{ master.schedule_mode === 'shift' ? 'Сменный график' : 'По дням недели' }}
                            </span>
                        </div>

                        <div v-if="master.services?.length" class="mt-4 flex flex-wrap gap-2">
                            <span
                                v-for="service in master.services"
                                :key="service.id"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200/80 bg-stone-50 px-2.5 py-1 text-xs font-medium text-stone-700"
                            >
                                <span>{{ service.name }}</span>
                                <span class="text-stone-400">·</span>
                                <span class="text-stone-500">{{ service.duration_minutes }} мин</span>
                                <span
                                    v-if="service.format === 'group'"
                                    class="rounded bg-teal-100 px-1.5 py-0.5 text-[10px] font-semibold text-teal-800"
                                >
                                    группа
                                </span>
                            </span>
                        </div>
                        <p v-else class="mt-4 text-xs text-stone-400">
                            Список услуг уточняется у мастера
                        </p>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-stone-100 pt-4 text-sm">
                        <span class="font-mono text-xs text-stone-400">/b/{{ master.slug }}</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-teal-700 transition group-hover:translate-x-0.5">
                            <span>Записаться</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </router-link>
            </div>

            <div v-else class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center">
                <p class="font-medium text-stone-700">Мастера пока не добавлены</p>
                <p class="mt-1 text-sm text-stone-500">Зарегистрируйтесь как мастер, чтобы принимать онлайн-записи.</p>
                <a
                    href="/master/register"
                    class="mt-4 inline-flex items-center rounded-xl bg-teal-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-teal-800"
                >
                    Стать мастером
                </a>
            </div>
        </section>

        <!-- Как это работает -->
        <section class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Как проходит запись</h2>
            <p class="mt-1 text-sm text-stone-500">Всего 3 простых шага — без регистрации пароля</p>

            <div class="mt-6 grid gap-6 md:grid-cols-3">
                <div class="flex gap-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-sm font-bold text-teal-700 ring-1 ring-teal-100">
                        1
                    </span>
                    <div>
                        <h3 class="font-semibold text-stone-900">Выберите услугу</h3>
                        <p class="mt-1 text-sm leading-relaxed text-stone-600">
                            Откройте страницу мастера и выберите индивидуальную или групповую услугу.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-sm font-bold text-teal-700 ring-1 ring-teal-100">
                        2
                    </span>
                    <div>
                        <h3 class="font-semibold text-stone-900">Подберите дату и время</h3>
                        <p class="mt-1 text-sm leading-relaxed text-stone-600">
                            В календаре показаны только реальные рабочие дни и свободные окна с учётом длительности.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-sm font-bold text-teal-700 ring-1 ring-teal-100">
                        3
                    </span>
                    <div>
                        <h3 class="font-semibold text-stone-900">Подтвердите телефоном</h3>
                        <p class="mt-1 text-sm leading-relaxed text-stone-600">
                            Введите одноразовый SMS-код — запись сразу появится в вашем личном кабинете.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Входы по ролям -->
        <section class="space-y-4">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-stone-900">Кабинеты по ролям</h2>
                <p class="mt-1 text-sm text-stone-500">Выберите нужный раздел в зависимости от вашей задачи</p>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <article class="flex flex-col justify-between rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 font-semibold text-stone-900">Клиенту</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                            Просматривайте предстоящие визиты, подтверждайте или отменяйте записи в один клик.
                        </p>
                    </div>
                    <div class="mt-4 pt-2">
                        <router-link
                            :to="auth.user ? '/my' : '/login'"
                            class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:text-teal-800"
                        >
                            <span>{{ auth.user ? 'Открыть мои записи' : 'Войти в кабинет' }}</span>
                            <span>→</span>
                        </router-link>
                    </div>
                </article>

                <article class="flex flex-col justify-between rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 font-semibold text-stone-900">Мастеру</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                            Настраивайте услуги, рабочий график, перерывы и исключения дат. Делитесь своей ссылкой.
                        </p>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-3 pt-2 text-sm">
                        <a href="/master" class="inline-flex items-center gap-1 font-semibold text-teal-700 hover:text-teal-800">
                            <span>Войти</span>
                            <span>→</span>
                        </a>
                        <a href="/master/register" class="font-medium text-stone-500 hover:text-stone-800">
                            Регистрация
                        </a>
                    </div>
                </article>

                <article class="flex flex-col justify-between rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 font-semibold text-stone-900">Администратору</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                            Обзор всех мастеров, клиентов, записей, журнала действий, SMS, HTTP и webhook-логов.
                        </p>
                    </div>
                    <div class="mt-4 pt-2">
                        <a href="/admin" class="inline-flex items-center gap-1 text-sm font-semibold text-amber-700 hover:text-amber-800">
                            <span>Открыть админ-панель</span>
                            <span>→</span>
                        </a>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const slug = ref('');
const masters = ref([]);
const loading = ref(true);

const initials = (master) => {
    const f = (master.first_name || '').trim().charAt(0);
    const l = (master.last_name || '').trim().charAt(0);
    return (f + l).toUpperCase() || 'М';
};

const goToSlug = () => {
    const cleaned = slug.value.trim().replace(/^\/?b\//, '');
    if (cleaned) {
        router.push(`/b/${cleaned}`);
    }
};

onMounted(async () => {
    try {
        const { data } = await axios.get('/api/v1/masters');
        masters.value = data.masters || [];
    } catch {
        masters.value = [];
    } finally {
        loading.value = false;
    }
});
</script>
