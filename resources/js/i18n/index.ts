import { createI18n } from 'vue-i18n';
import ar from './locales/ar';
import en from './locales/en';

export const i18n = createI18n({
    legacy: false,
    locale: typeof document !== 'undefined' && document.documentElement.lang === 'ar' ? 'ar' : 'en',
    fallbackLocale: 'en',
    messages: { ar, en },
});
