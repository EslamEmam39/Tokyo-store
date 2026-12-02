<script setup lang="ts">
import Header from '@/components/Storefront/Header.vue';
import Footer from '@/components/Storefront/Footer.vue';
import CartDrawer from '@/components/Cart/Drawer.vue';
import ContactMenu from '@/components/Storefront/ContactMenu.vue';
import { Head, usePage } from '@inertiajs/vue3';
import type { StoreSettings } from '@/types/storeSettings';
import { watch } from 'vue';
import { useI18n } from 'vue-i18n';

const page = usePage<{ locale: 'ar' | 'en'; storeSettings: StoreSettings }>();
const { locale } = useI18n({ useScope: 'global' });
watch(() => page.props.locale, (value) => {
    locale.value = value;
    document.documentElement.lang = value;
    document.documentElement.dir = value === 'ar' ? 'rtl' : 'ltr';
}, { immediate: true });

</script>

<template>
    <div class="storefront">
        <Head v-if="page.props.storeSettings.favicon_url"><link rel="icon" :href="page.props.storeSettings.favicon_url" /></Head>
        <Header />
        <main>
            <slot />
        </main>
        <Footer />
        <CartDrawer />
        <ContactMenu />
    </div>
</template>
