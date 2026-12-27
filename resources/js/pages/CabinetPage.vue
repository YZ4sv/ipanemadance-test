<template>
    <section class="space-y-4">
        <h1 class="text-2xl font-semibold">Мои записи</h1>
        <p v-if="!auth.user">Сначала <router-link class="underline" to="/login">войдите</router-link>.</p>
        <div v-for="booking in bookings" :key="booking.uuid" class="rounded border bg-white p-4">
            <p class="font-medium">{{ booking.master.business_name || booking.master.name }}</p>
            <p>{{ booking.service.name }} · {{ format(booking.starts_at) }}</p>
            <p class="text-sm text-stone-500">Статус: {{ booking.status }}</p>
            <div class="mt-2 flex gap-2">
                <button v-if="booking.status === 'pending'" class="rounded bg-teal-700 px-3 py-1 text-white" @click="confirm(booking.uuid)">Подтвердить</button>
                <button v-if="booking.status !== 'cancelled'" class="rounded bg-red-600 px-3 py-1 text-white" @click="cancel(booking.uuid)">Отменить</button>
            </div>
        </div>
    </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const bookings = ref([]);

const load = async () => {
    if (!auth.token) return;
    const { data } = await axios.get('/api/v1/client/bookings');
    bookings.value = data.bookings;
};

const confirm = async (uuid) => {
    await axios.post(`/api/v1/client/bookings/${uuid}/confirm`);
    await load();
};

const cancel = async (uuid) => {
    await axios.post(`/api/v1/client/bookings/${uuid}/cancel`);
    await load();
};

const format = (value) => new Date(value).toLocaleString('ru-RU');

onMounted(load);
</script>
