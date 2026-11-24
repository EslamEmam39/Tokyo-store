<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import type { StorefrontProduct } from '@/types/catalog';

withDefaults(defineProps<{ products: StorefrontProduct[]; viewAllHref?: string }>(), { viewAllHref: '/products' });
</script>

<template>
    <section id="best-sellers" class="storefront-container best">
        <header class="best__head">
            <div>
                <p class="sf-eyebrow">
                    Most wanted · Top rated · This week
                    <span class="best__tag">Special discounts</span>
                </p>
                <h2 class="sf-title">Best sellers</h2>
            </div>
            <Link :href="viewAllHref" class="best__all">View all
                <ArrowRight :size="13" />
            </Link>
        </header>

        <div v-if="products.length" class="product-grid">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
        <p v-else class="store-muted">Best sellers will appear here soon.</p>
    </section>
</template>

<style scoped>
.best {
    padding-block: 64px 24px;
}

.best__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 28px;
}

.best__tag {
    margin-inline-start: 8px;
    padding: 2px 6px;
    background: var(--sf-red);
    color: #fff;
    font-size: 9px;
}

.best__all {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--sf-ink);
    text-decoration: none;
}

.best__all:hover {
    text-decoration: underline;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

@media (max-width: 700px) {
    .best {
        padding-block: 48px 16px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 12px;
    }
}
</style>
