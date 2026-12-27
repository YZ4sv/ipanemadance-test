import { createRouter, createWebHistory } from 'vue-router';
import HomePage from './pages/HomePage.vue';
import BookingPage from './pages/BookingPage.vue';
import CabinetPage from './pages/CabinetPage.vue';
import LoginPage from './pages/LoginPage.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', component: HomePage },
        { path: '/b/:slug', component: BookingPage, props: true },
        { path: '/my', component: CabinetPage },
        { path: '/login', component: LoginPage },
    ],
});

export default router;
