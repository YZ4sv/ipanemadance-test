<template>
    <section class="space-y-4">
        <h1 class="text-2xl font-semibold">Вход клиента</h1>
        <input v-model="phone" class="w-full rounded border px-3 py-2" placeholder="Телефон">
        <button class="rounded bg-stone-800 px-4 py-2 text-white" @click="send">Отправить код</button>
        <p v-if="retryAfter" class="text-sm text-red-600">Повтор через {{ retryAfter }} сек.</p>
        <div v-if="sent" class="space-y-2">
            <input v-model="code" class="w-full rounded border px-3 py-2" placeholder="Код 0000">
            <button class="rounded bg-teal-700 px-4 py-2 text-white" @click="verify">Войти</button>
        </div>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    </section>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';

const phone = ref('');
const code = ref('0000');
const sent = ref(false);
const retryAfter = ref(0);
const error = ref('');
const auth = useAuthStore();
const router = useRouter();

const send = async () => {
    error.value = '';
    retryAfter.value = 0;
    try {
        await axios.post('/api/v1/auth/otp/send', { phone: phone.value, purpose: 'client_login' });
        sent.value = true;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось отправить код';
        retryAfter.value = e.response?.data?.retry_after || 0;
    }
};

const verify = async () => {
    error.value = '';
    try {
        const { data } = await axios.post('/api/v1/auth/otp/verify', {
            phone: phone.value,
            code: code.value,
            purpose: 'client_login',
        });
        auth.setSession(data.token, data.user);
        router.push('/my');
    } catch (e) {
        error.value = e.response?.data?.message || 'Неверный код';
    }
};
</script>
