<script setup lang="ts">
import Header from '@/components/Storefront/Header.vue';
import Footer from '@/components/Storefront/Footer.vue';
import CartDrawer from '@/components/Cart/Drawer.vue';
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { useI18n } from 'vue-i18n';

const page = usePage<{ locale: 'ar' | 'en' }>();
const { locale } = useI18n({ useScope: 'global' });
watch(() => page.props.locale, (value) => {
    locale.value = value;
    document.documentElement.lang = value;
    document.documentElement.dir = value === 'ar' ? 'rtl' : 'ltr';
}, { immediate: true });

</script>

<template>
    <div class="storefront">
        <Header />
        <main>
            <slot />
        </main>
        <Footer />
        <CartDrawer />
    </div>
</template>
