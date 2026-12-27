import { defineStore } from 'pinia';
import axios from 'axios';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem('token'),
        user: JSON.parse(localStorage.getItem('user') || 'null'),
        telegram: false,
    }),
    actions: {
        setSession(token, user) {
            this.token = token;
            this.user = user;
            localStorage.setItem('token', token);
            localStorage.setItem('user', JSON.stringify(user));
            axios.defaults.headers.common.Authorization = `Bearer ${token}`;
        },
        logout() {
            this.token = null;
            this.user = null;
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            delete axios.defaults.headers.common.Authorization;
        },
        async bootstrapTelegram() {
            const webApp = window.Telegram?.WebApp;
            if (!webApp?.initData) {
                return null;
            }
            this.telegram = true;
            webApp.ready();
            webApp.expand();
            const theme = webApp.themeParams || {};
            if (theme.bg_color) {
                document.body.style.background = theme.bg_color;
            }
            if (theme.text_color) {
                document.body.style.color = theme.text_color;
            }
            const { data } = await axios.post('/api/v1/auth/telegram', { init_data: webApp.initData });
            this.setSession(data.token, data.user);
            return data.start_param;
        },
    },
});
