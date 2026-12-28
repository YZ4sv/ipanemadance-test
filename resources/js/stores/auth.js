import { defineStore } from 'pinia';
import axios from 'axios';

function loadStoredUser() {
    try {
        return JSON.parse(localStorage.getItem('user') || 'null');
    } catch {
        localStorage.removeItem('user');
        return null;
    }
}

let verifyPromise = null;

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem('token'),
        user: loadStoredUser(),
        verified: false,
        telegram: false,
    }),
    actions: {
        setSession(token, user) {
            this.token = token;
            this.user = user;
            this.verified = true;
            localStorage.setItem('token', token);
            localStorage.setItem('user', JSON.stringify(user));
            axios.defaults.headers.common.Authorization = `Bearer ${token}`;
        },
        logout() {
            this.token = null;
            this.user = null;
            this.verified = false;
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            delete axios.defaults.headers.common.Authorization;
        },
        async verifySession() {
            if (!this.token) {
                if (this.user) {
                    this.logout();
                }
                this.verified = true;
                return false;
            }

            if (this.verified && this.user) {
                return true;
            }

            if (verifyPromise) {
                return verifyPromise;
            }

            const tokenAtStart = this.token;
            axios.defaults.headers.common.Authorization = `Bearer ${tokenAtStart}`;

            verifyPromise = axios
                .get('/api/v1/auth/me')
                .then(({ data }) => {
                    if (this.token !== tokenAtStart) {
                        return Boolean(this.token && this.user);
                    }
                    if (data?.user) {
                        this.user = data.user;
                        localStorage.setItem('user', JSON.stringify(data.user));
                        this.verified = true;
                        return true;
                    }
                    this.logout();
                    return false;
                })
                .catch((error) => {
                    if (this.token !== tokenAtStart) {
                        return Boolean(this.token && this.user);
                    }
                    const status = error.response?.status;
                    if (status === 401 || status === 403) {
                        this.logout();
                        return false;
                    }
                    return Boolean(this.token && this.user);
                })
                .finally(() => {
                    verifyPromise = null;
                });

            return verifyPromise;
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
