import { createApp } from 'vue';
import { createPinia } from 'pinia';
import axios from 'axios';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';
import './bootstrap';

const app = createApp(App);
const pinia = createPinia();
app.use(pinia);
app.use(router);

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            const auth = useAuthStore(pinia);
            const headers = error.config?.headers;
            const sentAuth =
                typeof headers?.get === 'function'
                    ? headers.get('Authorization')
                    : headers?.Authorization || headers?.authorization;

            if (auth.token && sentAuth === `Bearer ${auth.token}`) {
                auth.logout();
                if (router.currentRoute.value.meta.requiresAuth) {
                    router.push('/login');
                }
            }
        }
        return Promise.reject(error);
    },
);

app.mount('#app');
