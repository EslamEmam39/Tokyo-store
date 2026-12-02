import { createInertiaApp, router } from '@inertiajs/vue3';
import { i18n } from '@/i18n';
import PrimeVue from 'primevue/config';

if (typeof document !== 'undefined') {
    router.on('navigate', (event) => {
        const theme = event.detail.page.props.storeTheme as { active_theme?: string } | undefined;
        document.documentElement.dataset.theme = theme?.active_theme ?? 'default';
    });
}

void createInertiaApp({
    title: (title, page) => {
        const settings = page.props.storeSettings as { name?: string } | undefined;
        const name = settings?.name || 'TOKYO';
        return title ? `${title} - ${name}` : name;
    },
    withApp: (app) => {
        app.use(i18n);
        app.use(PrimeVue, { unstyled: true });
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: 'var(--color-progress)',
    },
});
