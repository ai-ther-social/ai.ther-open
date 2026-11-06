import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { i18nVue } from 'laravel-vue-i18n';
import { ConfigProvider } from 'reka-ui';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';

import Toast from './components/Toast.vue';
import { initializeDataLayer } from './datalayer';
import { bootLocale, syncLocale } from './language';
import { syncContentTypeMediaRules } from './lib/contentTypeMediaRules';
import {
    capturePageview,
    initializePostHog,
    syncPostHogContext,
} from './posthog';
import { syncPreferences } from './preferences';
import type { Auth } from './types';

const appName = import.meta.env.VITE_APP_NAME || 'ai.ther';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        let currentPage = props.initialPage;

        const locale = bootLocale(
            props.initialPage.props as { locale?: string },
        );
        // Timezone, clock and week start live in shared props; without this the
        // client falls back to UTC/12h/Monday for every account.
        syncPreferences(props.initialPage.props);

        const auth = props.initialPage.props.auth as Auth | undefined;
        const flash = props.initialPage.props.flash as
            | { conversion_event?: string; [key: string]: unknown }
            | undefined;

        initializeDataLayer(
            auth,
            flash,
            props.initialPage.props.applicationUrl as string,
            props.initialPage.props.env as string,
        );

        // Initial PostHog identify + dual-group context + first pageview.
        // The same hooks fire on every Inertia navigation below so the
        // account group counts stay reactive and workspace switches
        // re-attach the right workspace group.
        initializePostHog();
        syncPostHogContext(props.initialPage);
        syncContentTypeMediaRules(props.initialPage);
        capturePageview();

        window.addEventListener('analytics-consent-granted', () => {
            initializePostHog();
            syncPostHogContext(currentPage);
            capturePageview();
        });

        // `success`, not `navigate`: switching language answers with `back()`,
        // which keeps the URL, so Inertia updates the props without reporting a
        // navigation.
        router.on('success', (event) => {
            syncLocale(event.detail.page.props);
            syncPreferences(event.detail.page.props);
        });

        router.on('navigate', (event) => {
            currentPage = event.detail.page;
            syncPostHogContext(event.detail.page);
            syncContentTypeMediaRules(event.detail.page);

            // Blade renders `<html lang>` on the full page load; a soft visit
            // that changes the locale (marketing language links) has to keep
            // it in step with the shared prop.
            const nextLocale = (event.detail.page.props as { locale?: string })
                .locale;

            if (nextLocale && typeof document !== 'undefined') {
                document.documentElement.lang = nextLocale;
            }

            capturePageview();
        });

        const vueApp = createApp({
            render: () =>
                h('div', { class: 'contents' }, [h(App, props), h(Toast)]),
        });

        if (import.meta.env.DEV) {
            vueApp.config.performance = true;
        }

        // `$t()` falls back to the raw key until the `php_<locale>` chunk
        // resolves, and a page that sets `document.title` from `$t()` renders
        // once before that — leaking keys like `accounts.page_title` into the
        // title bar. Wait for the active language so the first render is
        // already translated; `onLoad` fires even when a chunk resolves empty,
        // so a failed load degrades to raw keys instead of blocking the mount.
        let translationsLoaded = (): void => {};
        const translationsReady = new Promise<void>((resolve) => {
            translationsLoaded = resolve;
        });

        // A hung chunk request must not leave the app unmounted forever; past
        // this the app renders with whatever loaded, as it did before.
        const translationsDeadline = window.setTimeout(
            translationsLoaded,
            4000,
        );

        vueApp.use(i18nVue, {
            lang: locale,
            // Match Laravel's `fallback_locale`: a key the active locale is
            // missing reads in English instead of leaking the raw key.
            fallbackMissingTranslations: true,
            resolve: async (lang: string) => {
                const langs = import.meta.glob('../../lang/*.json');
                return await langs[`../../lang/php_${lang}.json`]();
            },
            onLoad: () => {
                window.clearTimeout(translationsDeadline);
                translationsLoaded();
            },
        });

        void translationsReady.then(() => {
            vueApp.use(plugin).mount(el);
        });
    },
    progress: {
        color: '#4B5563',
    },
});
