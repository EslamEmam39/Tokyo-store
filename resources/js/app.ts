import { createInertiaApp } from '@inertiajs/vue3';
import { i18n } from '@/i18n';
import PrimeVue from 'primevue/config';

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
