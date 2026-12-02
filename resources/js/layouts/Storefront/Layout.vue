<script setup lang="ts">
import Header from '@/components/Storefront/Header.vue';
import ThemeCountdown from '@/components/Storefront/ThemeCountdown.vue';
import Footer from '@/components/Storefront/Footer.vue';
import CartDrawer from '@/components/Cart/Drawer.vue';
import ContactMenu from '@/components/Storefront/ContactMenu.vue';
import { Head, usePage } from '@inertiajs/vue3';
import type { StoreSettings } from '@/types/storeSettings';
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const page = usePage<{ locale: 'ar' | 'en'; storeSettings: StoreSettings }>();
const { locale } = useI18n({ useScope: 'global' });
const sticky = ref<HTMLElement | null>(null);
let stickyObserver: ResizeObserver | undefined;
watch(() => page.props.locale, (value) => {
    locale.value = value;
}, { immediate: true });

onMounted(() => {
    const updateDocumentLocale = (value: 'ar' | 'en') => {
        document.documentElement.lang = value;
        document.documentElement.dir = value === 'ar' ? 'rtl' : 'ltr';
    };
    updateDocumentLocale(page.props.locale);
    watch(() => page.props.locale, updateDocumentLocale);
    if (sticky.value) {
        stickyObserver = new ResizeObserver(([entry]) => {
            document.documentElement.style.setProperty('--storefront-sticky-height', `${entry.target.getBoundingClientRect().height}px`);
        });
        stickyObserver.observe(sticky.value);
    }
});
onUnmounted(() => { stickyObserver?.disconnect(); document.documentElement.style.removeProperty('--storefront-sticky-height'); });

</script>

<template>
    <div class="storefront">
        <Head v-if="page.props.storeSettings.favicon_url"><link rel="icon" :href="page.props.storeSettings.favicon_url" /></Head>
        <div ref="sticky" class="storefront-sticky"><Header /><ThemeCountdown /></div>
        <main>
            <slot />
        </main>
        <Footer />
        <CartDrawer />
        <ContactMenu />
    </div>
</template>
