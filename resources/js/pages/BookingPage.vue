<template>
    <section v-if="master" class="space-y-5">
        <div>
            <h1 class="text-2xl font-semibold">{{ master.business_name || `${master.first_name} ${master.last_name}` }}</h1>
            <p class="text-stone-500">Выберите услугу, дату и время</p>
        </div>

        <div v-if="master.services.length > 1" class="space-y-2">
            <p class="font-medium">Услуга</p>
            <button
                v-for="service in master.services"
                :key="service.id"
                class="mr-2 rounded border px-3 py-2"
                :class="selectedService?.id === service.id ? 'border-teal-700 bg-teal-50' : ''"
                @click="selectService(service)"
            >
                {{ service.name }} · {{ service.duration_minutes }} мин
            </button>
        </div>

        <div>
            <p class="mb-2 font-medium">Дата</p>
            <input v-model="month" type="month" class="rounded border px-3 py-2" @change="loadCalendar">
            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    v-for="date in dates"
                    :key="date"
                    class="rounded border px-3 py-1"
                    :class="selectedDate === date ? 'border-teal-700 bg-teal-50' : ''"
                    @click="selectDate(date)"
                >
                    {{ date }}
                </button>
            </div>
        </div>

        <div v-if="slots.length">
            <p class="mb-2 font-medium">Время</p>
            <button
                v-for="slot in slots"
                :key="slot.starts_at"
                class="mb-2 mr-2 rounded border px-3 py-1"
                :class="selectedSlot?.starts_at === slot.starts_at ? 'border-teal-700 bg-teal-50' : ''"
                @click="selectedSlot = slot"
            >
                {{ time(slot.starts_at) }}
                <span v-if="selectedService?.format === 'group'"> · {{ slot.spots_left }}/{{ slot.max_participants }}</span>
            </button>
        </div>

        <form v-if="selectedSlot" class="space-y-2 rounded border bg-white p-4" @submit.prevent="book">
            <input v-model="form.first_name" class="w-full rounded border px-3 py-2" placeholder="Имя" required>
            <input v-model="form.last_name" class="w-full rounded border px-3 py-2" placeholder="Фамилия" required>
            <input v-model="form.phone" class="w-full rounded border px-3 py-2" placeholder="Телефон" required>
            <button type="button" class="rounded bg-stone-800 px-3 py-2 text-white" @click="sendCode">Получить код</button>
            <p v-if="retryAfter" class="text-sm text-red-600">Повтор через {{ retryAfter }} сек.</p>
            <input v-model="form.code" class="w-full rounded border px-3 py-2" placeholder="Код 0000">
            <button class="rounded bg-teal-700 px-4 py-2 text-white">Записаться</button>
        </form>

        <p v-if="success" class="rounded bg-teal-50 p-3 text-teal-800">Вы записаны. Статус: {{ success.status }}</p>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    </section>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({ slug: String });
const master = ref(null);
const selectedService = ref(null);
const month = ref(new Date().toISOString().slice(0, 7));
const dates = ref([]);
const selectedDate = ref('');
const slots = ref([]);
const selectedSlot = ref(null);
const retryAfter = ref(0);
const error = ref('');
const success = ref(null);
const form = reactive({ first_name: '', last_name: '', phone: '', code: '0000' });

const loadMaster = async () => {
    const { data } = await axios.get(`/api/v1/masters/${props.slug}`);
    master.value = data;
    if (data.services.length === 1) {
        selectedService.value = data.services[0];
    }
    await loadCalendar();
};

const loadCalendar = async () => {
    const { data } = await axios.get(`/api/v1/masters/${props.slug}/calendar`, { params: { month: month.value } });
    dates.value = data.dates;
};

const selectService = async (service) => {
    selectedService.value = service;
    selectedSlot.value = null;
    if (selectedDate.value) await loadSlots();
};

const selectDate = async (date) => {
    selectedDate.value = date;
    selectedSlot.value = null;
    await loadSlots();
};

const loadSlots = async () => {
    if (!selectedService.value) return;
    const { data } = await axios.get(`/api/v1/masters/${props.slug}/slots`, {
        params: { service_id: selectedService.value.id, date: selectedDate.value },
    });
    slots.value = data.slots;
};

const sendCode = async () => {
    error.value = '';
    retryAfter.value = 0;
    try {
        await axios.post('/api/v1/auth/otp/send', { phone: form.phone, purpose: 'booking' });
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось отправить код';
        retryAfter.value = e.response?.data?.retry_after || 0;
    }
};

const book = async () => {
    error.value = '';
    try {
        const { data } = await axios.post(`/api/v1/masters/${props.slug}/bookings`, {
            service_id: selectedService.value.id,
            starts_at: selectedSlot.value.starts_at,
            ...form,
        });
        success.value = data.booking;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось записаться';
    }
};

const time = (value) => new Date(value).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });

onMounted(loadMaster);
</script>
