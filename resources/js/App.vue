<template>
    <div class="min-h-screen">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
                <router-link to="/" class="font-semibold">Онлайн-запись</router-link>
                <nav class="flex gap-3 text-sm">
                    <router-link to="/my">Мои записи</router-link>
                    <router-link v-if="!auth.user" to="/login">Войти</router-link>
                    <button v-else class="text-stone-500" @click="auth.logout()">Выйти</button>
                    <a href="/master">Мастеру</a>
                </nav>
            </div>
        </header>
        <main class="mx-auto max-w-3xl px-4 py-6">
            <router-view />
        </main>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';

const auth = useAuthStore();
const router = useRouter();

onMounted(async () => {
    const start = await auth.bootstrapTelegram();
    if (start) {
        router.replace(`/b/${start}`);
    }
});
</script>
