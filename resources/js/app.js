import './bootstrap';
import '../css/app.css';
import 'flyonui/flyonui';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy/dist/vue.m';

import ElementPlus, { ElNotification } from 'element-plus';
import 'element-plus/dist/index.css';
import locale from 'element-plus/dist/locale/es.mjs';

const appName = window.document.getElementsByTagName('title')[0]?.innerText || 'E3D USA';

const hideSplash = () => {
    const splash = document.getElementById('app-splash');

    if (!splash) {
        return;
    }

    splash.classList.add('is-hidden');
    window.setTimeout(() => splash.remove(), 450);
};

window.setTimeout(hideSplash, 8000);

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        app.config.globalProperties.$notify = ElNotification;

        const instance = app
            .use(plugin)
            .use(ZiggyVue)
            .use(ElementPlus, { locale })
            .mount(el);

        window.setTimeout(hideSplash, 350);

        return instance;
    },
    progress: {
        color: '#D90537',
    },
});

document.addEventListener('inertia:finish', () => {
    window.requestAnimationFrame(hideSplash);
});