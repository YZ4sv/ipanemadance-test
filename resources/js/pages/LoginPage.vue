<template>
    <div class="mx-auto max-w-md py-4 sm:py-8">
        <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 ring-1 ring-teal-100">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"
                    />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-stone-900">Вход для клиента</h1>
            <p class="mt-1.5 text-sm leading-relaxed text-stone-500">
                Введите номер телефона — мы отправим одноразовый SMS-код для доступа к вашим записям.
            </p>

            <!-- Шаг 1: Ввод телефона -->
            <form v-if="!sent" class="mt-6 space-y-4" @submit.prevent="send">
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-stone-600">Номер телефона</label>
                    <input
                        :value="phone"
                        type="tel"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-base text-stone-900 placeholder:text-stone-400 transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                        placeholder="+79993333333"
                        inputmode="tel"
                        maxlength="12"
                        autofocus
                        required
                        @input="onPhoneInput"
                    >
                    <p v-if="phone && !phoneValid" class="mt-1.5 text-xs text-rose-600">
                        {{ PHONE_HINT }}
                    </p>
                </div>

                <div
                    v-if="error"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700"
                >
                    {{ error }}
                </div>

                <button
                    type="submit"
                    class="flex w-full items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-45"
                    :disabled="!phoneValid || sending || retryAfter > 0"
                >
                    <span v-if="sending">Отправляем код…</span>
                    <span v-else-if="retryAfter > 0">Повторная отправка через {{ retryAfter }} с</span>
                    <span v-else>Получить SMS-код</span>
                </button>
            </form>

            <!-- Шаг 2: Ввод кода -->
            <form v-else class="mt-6 space-y-4" @submit.prevent="verify">
                <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    <div>
                        <span class="block text-xs text-stone-400">Код отправлен на</span>
                        <span class="font-semibold text-stone-900">{{ phone }}</span>
                    </div>
                    <button
                        type="button"
                        class="text-xs font-semibold text-teal-700 hover:text-teal-800"
                        @click="changePhone"
                    >
                        Изменить
                    </button>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-stone-600">Код из SMS</label>
                    <input
                        v-model="code"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-center text-lg font-bold tracking-[0.35em] text-stone-900 placeholder:font-normal placeholder:tracking-normal placeholder:text-stone-400 transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/15"
                        placeholder="0000"
                        autofocus
                        required
                    >
                    <p class="mt-1.5 text-xs text-stone-500">
                        В демо-режиме введите код <strong class="font-mono text-stone-700">0000</strong>.
                    </p>
                </div>

                <div
                    v-if="error"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700"
                >
                    {{ error }}
                </div>

                <button
                    type="submit"
                    class="flex w-full items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800 disabled:opacity-45"
                    :disabled="!code.trim() || verifying"
                >
                    {{ verifying ? 'Проверяем код…' : 'Войти в кабинет' }}
                </button>

                <button
                    type="button"
                    class="w-full rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-medium text-stone-600 transition hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-45"
                    :disabled="sending || retryAfter > 0"
                    @click="send"
                >
                    <span v-if="sending">Отправляем…</span>
                    <span v-else-if="retryAfter > 0">Отправить код повторно через {{ retryAfter }} с</span>
                    <span v-else>Отправить код повторно</span>
                </button>
            </form>

            <div class="mt-6 border-t border-stone-100 pt-5 text-center text-xs text-stone-500">
                Вы мастер?
                <a href="/master/login" class="font-semibold text-teal-700 hover:text-teal-800">
                    Перейти в кабинет мастера →
                </a>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import { isValidPhone, normalizePhoneInput, PHONE_HINT } from '../phone';

const phone = ref('');
const code = ref('0000');
const sent = ref(false);
const sending = ref(false);
const verifying = ref(false);
const retryAfter = ref(0);
const error = ref('');

const auth = useAuthStore();
const router = useRouter();
const phoneValid = computed(() => isValidPhone(phone.value));

let retryTimer = null;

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

const onPhoneInput = (event) => {
    phone.value = normalizePhoneInput(event.target.value);
};

const changePhone = () => {
    sent.value = false;
    error.value = '';
};

const send = async () => {
    error.value = '';
    if (!phoneValid.value) {
        error.value = PHONE_HINT;
        return;
    }
    sending.value = true;
    try {
        await axios.post('/api/v1/auth/otp/send', { phone: phone.value, purpose: 'client_login' });
        sent.value = true;
        startRetryTimer(60);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось отправить код';
        if (e.response?.data?.retry_after) {
            startRetryTimer(e.response.data.retry_after);
        }
    } finally {
        sending.value = false;
    }
};

const verify = async () => {
    error.value = '';
    verifying.value = true;
    try {
        const { data } = await axios.post('/api/v1/auth/otp/verify', {
            phone: phone.value,
            code: code.value.trim(),
            purpose: 'client_login',
        });
        auth.setSession(data.token, data.user);
        router.push('/my');
    } catch (e) {
        error.value = e.response?.data?.message || 'Неверный код';
    } finally {
        verifying.value = false;
    }
};

onUnmounted(() => {
    if (retryTimer) clearInterval(retryTimer);
});
</script>
