<script setup lang="ts">
import Header from '@/components/Storefront/Header.vue';
</script>

<template>
    <div class="storefront">
        <Header />
        <main><slot /></main>
        <footer class="store-footer"><strong>GANO STORE</strong><span>Find your next pair.</span></footer>
    </div>
</template>
