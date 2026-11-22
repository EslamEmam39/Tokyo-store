<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import HeroSection from '@/components/Home/HeroSection.vue';
import Benefits from '@/components/Home/Benefits.vue';
import BestSellers from '@/components/Home/BestSellers.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

defineProps<{ newArrivals: StorefrontProduct[]; bestSellers: StorefrontProduct[] }>();
</script>

<template>

    <Head title="Home" />
    <Layout>
        <HeroSection />
        <Benefits />
        <BestSellers :products="bestSellers" />
        <section id="new-arrivals" class="arrivals storefront-container">
            <p class="section-eyebrow">FRESH DROPS &amp; LATEST SILHOUETTES</p>
            <h2>NEW ARRIVALS</h2>
            <div v-if="newArrivals.length" class="product-grid">
                <ProductCard v-for="product in newArrivals" :key="product.id" :product="product" />
            </div>
            <p v-else class="store-muted">New arrivals are coming soon.</p>
        </section>
    </Layout>
</template>

<style scoped>
.section-eyebrow {
    font-family: monospace;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.2px;
}

.arrivals {
    padding-block: 80px 100px;
}

.section-eyebrow {
    color: #8c8c8c;
}

.arrivals h2 {
    margin: 5px 0 44px;
    font-size: 36px;
    font-weight: 900;
    letter-spacing: -1px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 38px 24px;
}

@media (max-width: 700px) {
    .arrivals {
        padding-block: 56px 70px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px 14px;
    }

    .arrivals h2 {
        font-size: 28px;
        margin-bottom: 28px;
    }
}
</style>
