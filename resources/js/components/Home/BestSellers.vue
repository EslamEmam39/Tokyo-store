<script setup lang="ts">
import ProductCard from '@/components/Catalog/ProductCard.vue';
import type { StorefrontProduct } from '@/types/catalog';

defineProps<{ products: StorefrontProduct[] }>();
</script>

<template>
    <section class="best-sellers storefront-container" aria-labelledby="best-sellers-title">
        <p class="best-sellers__eyebrow">MOST WANTED ACROSS THE GLOBE</p>
        <h2 id="best-sellers-title">BEST SELLERS</h2>
        <div v-if="products.length" class="best-sellers__grid">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
        <p v-else class="store-muted">Best sellers are coming soon.</p>
    </section>
</template>

<style scoped>
.best-sellers { padding-block: 80px; }
.best-sellers__eyebrow { color: #a1a1a1; font-family: monospace; font-size: 12px; font-weight: 700; letter-spacing: 1.2px; }
.best-sellers h2 { margin: 4px 0 48px; font-family: var(--store-font-heading); font-size: 36px; font-weight: 700; letter-spacing: -.9px; line-height: 40px; }
.best-sellers__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; }
@media (max-width: 700px) { .best-sellers { padding-block: 56px; } .best-sellers h2 { font-size: 28px; margin-bottom: 28px; } .best-sellers__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px 14px; } }
</style>
