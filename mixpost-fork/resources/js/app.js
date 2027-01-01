import './bootstrap';
import '../css/app.css';
import 'floating-vue/dist/style.css'
import '@css/overrideTooltip.css'
import "@css/proseMirror.css";

import {createApp, h} from 'vue';
import {createInertiaApp} from '@inertiajs/vue3';
import {resolvePageComponent} from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from 'ziggy-js';
import tooltip from '@/Directives/tooltip'
import AuthenticatedLayout from '@/Layouts/Authenticated.vue';
import {router} from "@inertiajs/vue3";
import {t, setzeSprache} from '@/Kv/sprache';

const appName = window.document.getElementsByTagName('title')[0]?.innerText || 'Mixpost';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: name => {
        const page = resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue'));

        page.then((module) => {
            module.default.layout = module.default.layout || AuthenticatedLayout;
        });

        return page;
    },
    setup({el, App, props, plugin}) {
        // KV Emsland: Sprache der Person (Standard Deutsch)
        setzeSprache(props.initialPage?.props?.kv?.locale);

        const app = createApp({render: () => h(App, props)});
        app.config.globalProperties.$t = t;

        return app
            .use(plugin)
            .directive('tooltip', tooltip)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: 'var(--color-primary-500)',
    },
});

// Refresh page on history operation
let stale = false;

window.addEventListener('popstate', () => {
    stale = true;
});

// KV Emsland: Sprache nach jedem Seitenwechsel übernehmen (z. B. nach dem Umstellen)
const spracheAus = (event) => {
    const locale = event.detail.page?.props?.kv?.locale;
    if (locale) setzeSprache(locale);
};
router.on('success', spracheAus);
router.on('navigate', spracheAus);

router.on('navigate', (event) => {
    const page = event.detail.page;

    if (stale) {
        router.get(page.url, {}, {replace: true, preserveScroll: true, preserveState: false});
    }

    stale = false;
});
