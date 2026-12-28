<template>
    <div class="flex min-h-screen flex-col bg-stone-50 text-stone-900">
        <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-white/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <router-link to="/" class="group flex items-center gap-2.5">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-700 text-white shadow-sm transition group-hover:bg-teal-800"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                            />
                        </svg>
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-semibold tracking-tight text-stone-900 sm:text-base">
                            Онлайн-запись
                        </span>
                        <span class="hidden text-[11px] text-stone-500 sm:block">
                            Без звонков и ожидания
                        </span>
                    </div>
                </router-link>

                <nav class="flex items-center gap-1.5 text-sm sm:gap-2">
                    <router-link
                        v-if="auth.user"
                        to="/my"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-medium transition"
                        :class="
                            route.path === '/my'
                                ? 'bg-teal-50 text-teal-800'
                                : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'
                        "
                    >
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-700 text-[11px] font-semibold text-white"
                        >
                            {{ userInitials }}
                        </span>
                        <span class="hidden sm:inline">{{ userShortName }}</span>
                        <span class="sm:hidden">Мои записи</span>
                    </router-link>

                    <router-link
                        v-if="!auth.user"
                        to="/login"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-medium transition"
                        :class="
                            route.path === '/login'
                                ? 'bg-teal-50 text-teal-800'
                                : 'text-stone-700 hover:bg-stone-100 hover:text-stone-900'
                        "
                    >
                        <svg class="h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                            />
                        </svg>
                        <span>Войти</span>
                    </router-link>

                    <button
                        v-else
                        type="button"
                        class="rounded-lg px-2.5 py-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800"
                        @click="handleLogout"
                    >
                        Выйти
                    </button>

                    <a
                        v-if="!auth.telegram"
                        href="/master"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-white px-3 py-1.5 font-medium text-stone-700 shadow-xs transition hover:border-teal-300 hover:bg-teal-50/50 hover:text-teal-800"
                    >
                        <span>Мастеру</span>
                        <svg class="h-3.5 w-3.5 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6 sm:px-6 sm:py-10">
            <router-view />
        </main>

        <footer v-if="!auth.telegram" class="mt-auto border-t border-stone-200/80 bg-white">
            <div class="mx-auto flex max-w-5xl flex-col items-start justify-between gap-4 px-4 py-6 text-sm text-stone-500 sm:flex-row sm:items-center sm:px-6">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                    <span class="font-medium text-stone-700">Онлайн-запись</span>
                    <span class="text-stone-400">·</span>
                    <span>Удобное расписание для мастеров и клиентов</span>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm">
                    <router-link to="/" class="transition hover:text-teal-700">Мастера</router-link>
                    <router-link :to="auth.user ? '/my' : '/login'" class="transition hover:text-teal-700">
                        Кабинет клиента
                    </router-link>
                    <a href="/master" class="transition hover:text-teal-700">Кабинет мастера</a>
                    <a href="/admin" class="transition hover:text-teal-700">Администратор</a>
                </div>
            </div>
        </footer>
    </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const userShortName = computed(() => {
    const user = auth.user;
    if (!user) return 'Мои записи';
    return user.first_name || user.phone || 'Мои записи';
});

const userInitials = computed(() => {
    const user = auth.user;
    if (!user) return 'К';
    const first = (user.first_name || '').trim().charAt(0);
    const last = (user.last_name || '').trim().charAt(0);
    return (first + last).toUpperCase() || 'К';
});

const handleLogout = () => {
    auth.logout();
    if (route.meta.requiresAuth) {
        router.push('/');
    }
};

onMounted(async () => {
    const start = await auth.bootstrapTelegram();
    if (start) {
        router.replace(`/b/${start}`);
        return;
    }
    await auth.verifySession();
});
</script>
