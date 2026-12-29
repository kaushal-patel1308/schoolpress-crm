import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head, usePage } from '@inertiajs/vue3';

createInertiaApp({
    title: (title) => (title ? `${title} - Intranet SAME-PARIS` : 'Intranet SAME-PARIS'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        app.use(plugin);
        app.component('Link', Link);
        app.component('Head', Head);

        app.config.globalProperties.$url = (path = '') => {
            const page = usePage();
            const base = page.props.base_url || '';
            const cleanPath = path.startsWith('/') ? path : `/${path}`;
            return `${base}${cleanPath}`;
        };

        app.config.globalProperties.$can = (permission) => {
            const page = usePage();
            const perms = page.props.auth?.user?.permissions || [];
            return perms.includes(permission);
        };

        app.mount(el);
    },
    progress: {
        color: '#1b84ff',
    },
});
