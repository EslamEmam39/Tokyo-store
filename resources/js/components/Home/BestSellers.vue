<script setup lang="ts">
import ProductCard from '@/components/Catalog/ProductCard.vue';
import { Link } from '@inertiajs/vue3';
import type { StorefrontProduct } from '@/types/catalog';
import { computed } from 'vue';

const props = defineProps<{ products: StorefrontProduct[] }>();
const hasDiscounts = computed(() => props.products.some((product) => product.original_price_piasters !== null && product.original_price_piasters > product.price_piasters));
</script>

<template>
    <section id="best-sellers" class="best">
        <div class="storefront-container">
        <header class="best__head">
            <div>
                <p class="sf-eyebrow">
                    {{ $t('home.wanted') }}
                    <span v-if="hasDiscounts" class="best__tag">{{ $t('home.discounts') }}</span>
                </p>
                <h2 class="sf-title">{{ $t('home.best') }}</h2>
            </div>
            <Link href="/products?best_sellers=1" class="best__all">{{ $t('home.viewAll') }} <span aria-hidden="true">{{ $i18n.locale === 'ar' ? '←' : '→' }}</span></Link>
        </header>

        <div v-if="products.length" class="product-grid">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
        <p v-else class="store-muted">{{ $t('home.bestEmpty') }}</p>
        </div>
    </section>
</template>

<style scoped>
.best {
    padding-block: 80px;
    background: var(--color-review-surface);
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
    color: var(--color-button-text);
    font-size: 9px;
    font-weight: 700;
    white-space: nowrap;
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
        padding-block: 48px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 12px;
    }
}
</style>
