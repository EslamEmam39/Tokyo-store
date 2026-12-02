<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

defineProps<{ products: StorefrontProduct[] }>();
</script>

<template>
    <Head :title="$t('wishlistPage.title')" />
    <Layout>
        <section class="wishlist storefront-container">
            <header class="wishlist__head">
                <div><p class="sf-eyebrow">{{ $t('wishlistPage.eyebrow') }}</p><h1>{{ $t('wishlistPage.titleCount', { count: products.length }) }}</h1></div>
                <p>{{ $t('wishlistPage.intro') }}</p>
            </header>
            <div v-if="products.length" class="wishlist__grid"><ProductCard v-for="product in products" :key="product.id" :product="product" /></div>
            <div v-else class="wishlist__empty"><p>{{ $t('wishlistPage.empty') }}</p><Link href="/products" class="sf-btn sf-btn--dark">{{ $t('wishlistPage.explore') }}</Link></div>
        </section>
    </Layout>
</template>

<style scoped>
.wishlist { min-height: 440px; padding-block: 72px 80px; }
.wishlist__head { display: flex; align-items: end; justify-content: space-between; gap: 24px; padding-bottom: 24px; border-bottom: 1px solid var(--color-border); }
.wishlist__head h1 { margin: 0; font-family: var(--sf-font-display); font-size: clamp(28px, 3vw, 36px); text-transform: uppercase; }
:global(html[dir='rtl']) .wishlist__head h1 { font-family: Arial, sans-serif; line-height: 1.4; }
.wishlist__head > p { max-width: 380px; margin: 0; color: var(--color-subtle-text); font-size: 13px; line-height: 1.5; }
.wishlist__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 24px; margin-top: 32px; }
.wishlist__empty { padding-block: 64px; text-align: center; }
@media (max-width: 900px) { .wishlist__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 700px) { .wishlist { padding-block: 48px; } .wishlist__head { align-items: start; flex-direction: column; gap: 12px; } .wishlist__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; } }
</style>
