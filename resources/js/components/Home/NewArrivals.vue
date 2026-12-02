<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Sparkles } from 'lucide-vue-next';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import type { StorefrontProduct } from '@/types/catalog';

type ArrivalCategory = { slug: string; name: string; products: StorefrontProduct[] };
const props = defineProps<{ products: StorefrontProduct[]; categories: ArrivalCategory[] }>();
const activeTab = ref('all');
const visibleArrivals = computed(() => activeTab.value === 'all' ? props.products : props.categories.find((category) => category.slug === activeTab.value)?.products ?? []);
</script>

<template>
        <section id="new-arrivals" class="arrivals"><div class="storefront-container">
            <header class="arrivals__head">
                <div>
                    <p class="sf-eyebrow arrivals__eyebrow"><Sparkles :size="16" aria-hidden="true" /> {{ $t('home.fresh') }}</p>
                    <h2 class="sf-title">{{ $t('home.arrivals') }}</h2>
                </div>
                <div class="arrivals__tools">
                    <div class="arrivals__tabs" role="tablist" :aria-label="$t('home.filterArrivals')">
                        <button type="button" role="tab" :aria-selected="activeTab === 'all'" :class="{ 'is-active': activeTab === 'all' }" @click="activeTab = 'all'">{{ $t('home.all') }}</button>
                        <button v-for="category in categories" :key="category.slug" type="button" role="tab" :aria-selected="category.slug === activeTab" :class="{ 'is-active': category.slug === activeTab }" @click="activeTab = category.slug">{{ category.name }}</button>
                    </div>
                    <Link href="/products?new_arrivals=1" class="arrivals__all">{{ $t('home.viewAll') }} <span aria-hidden="true">{{ $i18n.locale === 'ar' ? '←' : '→' }}</span></Link>
                </div>
            </header>

            <div v-if="visibleArrivals.length" class="product-grid">
                <ProductCard v-for="product in visibleArrivals" :key="product.id" :product="product" />
            </div>
            <p v-else class="store-muted">{{ $t('home.arrivalsEmpty') }}</p>
        </div></section>

</template>

<style scoped>
.arrivals {
    padding-block: 80px;
    background: var(--color-review-surface);
    border-top: 1px solid var(--sf-line);
}

.arrivals__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 28px;
}

.arrivals__tools {
    display: flex;
    align-items: center;
    gap: 16px;
}

.arrivals__eyebrow { display: flex; align-items: center; gap: 8px; }
.arrivals__eyebrow svg { color: var(--color-home-star); }

.arrivals__tabs {
    display: flex;
    gap: 4px;
    padding: 4px;
    border: 1px solid var(--sf-line);
    border-radius: 5px;
    background: var(--color-card);
    overflow-x: auto;
}

.arrivals__tabs button {
    flex: 0 0 auto;
    padding: 5px 9px;
    border: 0;
    background: none;
    font-family: var(--sf-font-mono);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--sf-muted);
    cursor: pointer;
}

.arrivals__tabs button.is-active {
    background: var(--sf-ink);
    color: var(--color-button-text);
}

.arrivals__tabs button:focus-visible {
    outline: 2px solid var(--sf-ink);
    outline-offset: 2px;
}

.arrivals__all {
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

.product-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 38px 24px;
}

@media (max-width: 700px) {
    .arrivals {
        padding-block: 48px 56px;
    }

    .arrivals__head {
        flex-direction: column;
        align-items: flex-start;
    }

    .arrivals__tools {
        flex-wrap: wrap;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px 12px;
    }
}
</style>
