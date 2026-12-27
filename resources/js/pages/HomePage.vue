<template>
    <section class="space-y-4">
        <h1 class="text-2xl font-semibold">Запись к мастеру</h1>
        <p class="text-stone-600">Откройте персональную ссылку мастера или войдите в личный кабинет, чтобы управлять своими записями.</p>
        <form class="flex gap-2" @submit.prevent="go">
            <input v-model="slug" class="flex-1 rounded border px-3 py-2" placeholder="slug мастера, например anna-ivanova">
            <button class="rounded bg-teal-700 px-4 py-2 text-white">Открыть</button>
        </form>
        <div class="flex gap-3 text-sm">
            <router-link class="underline" to="/login">Кабинет клиента</router-link>
            <a class="underline" href="/master">Кабинет мастера</a>
            <a class="underline" href="/admin">Администратор</a>
        </div>
    </section>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const slug = ref('');
const router = useRouter();
const go = () => {
    if (slug.value) router.push(`/b/${slug.value.trim()}`);
};
</script>
