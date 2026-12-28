import { createRouter, createWebHistory } from 'vue-router';
import HomePage from './pages/HomePage.vue';
import BookingPage from './pages/BookingPage.vue';
import CabinetPage from './pages/CabinetPage.vue';
import LoginPage from './pages/LoginPage.vue';
import { useAuthStore } from './stores/auth';

const router = createRouter({
    history: createWebHistory(),
    scrollBehavior() {
        return { top: 0 };
    },
    routes: [
        { path: '/', component: HomePage, meta: { title: 'Онлайн-запись — выбор мастера' } },
        { path: '/b/:slug', component: BookingPage, props: true, meta: { title: 'Запись к мастеру — Онлайн-запись' } },
        { path: '/my', component: CabinetPage, meta: { requiresAuth: true, title: 'Мои записи — Онлайн-запись' } },
        { path: '/login', component: LoginPage, meta: { title: 'Вход клиента — Онлайн-запись' } },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
});

router.beforeEach(async (to) => {
    if (to.meta.title) {
        document.title = to.meta.title;
    }

    if (!to.meta.requiresAuth) {
        return true;
    }

    const auth = useAuthStore();
    if (!auth.token) {
        return '/login';
    }

    if (!auth.verified) {
        const ok = await auth.verifySession();
        if (!ok) {
            return '/login';
        }
    }

    return true;
});

export default router;
