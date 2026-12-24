import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head } from '@inertiajs/vue3';

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });

createInertiaApp({
    title: (title) => (title ? `${title} — ICRW Portal` : 'Institute of Creative and Research Writing (ICRW)'),
    resolve: (name) => {
        const path = `./Pages/${name}.vue`;
        const page = pages[path];
        if (!page) {
            throw new Error(`Inertia Vue page not found: ${path}`);
        }
        return page;
    },
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({ render: () => h(App, props) });
        vueApp.use(plugin);
        vueApp.component('Link', Link);
        vueApp.component('Head', Head);
        vueApp.mount(el);
    },
    progress: {
        delay: 80,
        color: '#c5a869',
        includeCSS: true,
        showSpinner: false,
    },
});
