<script setup lang="ts">
import Header from '@/components/Storefront/Header.vue';
import Footer from '@/components/Storefront/Footer.vue';

</script>

<template>
    <div class="storefront">
        <Header />
        <main>
            <slot />
        </main>
        <Footer />
    </div>
</template>
