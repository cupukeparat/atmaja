import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './Layouts/AppLayout.vue';

createInertiaApp({
    title: (title) => (title ? `${title} — Atmaja Global Edu` : 'Atmaja Global Edu'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];
        if (!page) throw new Error(`Halaman ${name} tidak ditemukan`);
        // Halaman memakai AppLayout kecuali menetapkan `layout: null` (login, form publik, kwitansi)
        if (page.default.layout === undefined) page.default.layout = AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
    progress: { color: '#EA580C' },
});
