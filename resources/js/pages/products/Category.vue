<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

defineProps<{ category: string; products: StorefrontProduct[] }>();
</script>

<template>
    <Head :title="category" />
    <Layout>
        <section class="category storefront-container">
            <Link href="/">{{ $t('catalog.home') }}</Link>
            <h1 class="sf-title">{{ category }}</h1>
            <div v-if="products.length" class="category__grid">
                <ProductCard v-for="product in products" :key="product.id" :product="product" />
            </div>
            <p v-else class="store-muted">{{ $t('catalog.categoryEmpty') }}</p>
        </section>
    </Layout>
</template>

<style scoped>
.category { padding-block: 48px 80px; }
.category h1 { margin: 20px 0 36px; }
.category__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
@media (max-width: 700px) { .category__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
</style>
