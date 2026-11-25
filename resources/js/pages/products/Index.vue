<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import Filters from '@/components/Catalog/Filters.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

type Option = { name: string; slug: string };
type Filters = { search?: string; category?: string; brand?: string; color?: number; size?: string; min_price?: number; max_price?: number; in_stock?: boolean | string; sale?: boolean | string; best_sellers?: boolean | string; new_arrivals?: boolean | string; sort?: string };
const props = defineProps<{ products: { data: StorefrontProduct[]; total: number; links: { url: string | null; label: string; active: boolean }[] }; filters: Filters; categories: Option[]; brands: Option[]; colors: { id: number; name: string }[] }>();
const selectedCategory = computed(() => props.categories.find((category) => category.slug === props.filters.category));
const pageTitle = computed(() => selectedCategory.value?.name ?? (Number(props.filters.new_arrivals) ? 'New Releases & Drops' : Number(props.filters.best_sellers) ? 'Best Sellers' : 'All Footwear'));
function updateFilter(key: 'category' | 'sort', value: string) {
    const values = { ...props.filters, [key]: value };
    router.get('/products', Object.fromEntries(Object.entries(values).filter(([, item]) => item !== '' && item != null)), { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="pageTitle" />
    <Layout>
        <section class="catalog storefront-container">
            <p class="catalog__crumb"><Link href="/">HOME</Link> / CATALOG<span v-if="selectedCategory"> / {{ selectedCategory.name }}</span></p>
            <h1>{{ pageTitle }}</h1>
            <p class="catalog__intro">{{ selectedCategory ? `Explore our ${selectedCategory.name} collection.` : Number(filters.new_arrivals) ? 'The newest arrivals, seasonal colorways, and tech innovations.' : 'Explore our collection of footwear and accessories.' }}</p>
            <nav class="catalog__tabs" aria-label="Product categories">
                <button type="button" :aria-pressed="!filters.category" @click="updateFilter('category', '')">All</button>
                <button v-for="category in categories" :key="category.slug" type="button" :aria-pressed="filters.category === category.slug" @click="updateFilter('category', category.slug)">{{ category.name }}</button>
            </nav>
            <div class="catalog__toolbar">
                <p>Showing {{ products.total }} products</p>
                <label>Sort: <select :value="filters.sort || 'newest'" @change="updateFilter('sort', ($event.target as HTMLSelectElement).value)"><option value="newest">Newest</option><option value="price_low">Price: low to high</option><option value="price_high">Price: high to low</option></select></label>
            </div>
            <div class="catalog__content">
                <Filters :filters="filters" :categories="categories" :brands="brands" :colors="colors" />
                <div class="catalog__results">
                    <div v-if="products.data.length" class="catalog__grid"><ProductCard v-for="product in products.data" :key="product.id" :product="product" /></div>
                    <p v-else class="store-muted">No products match your filters.</p>
                    <nav v-if="products.links.length > 3" class="catalog__pagination" aria-label="Product pages"><template v-for="link in products.links" :key="link.label"><Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" v-html="link.label" /><span v-else v-html="link.label" /></template></nav>
                </div>
            </div>
        </section>
    </Layout>
</template>

<style scoped>
.catalog { padding-block: 36px 80px; }
.catalog__crumb { color: var(--sf-muted); font-size: 11px; }
.catalog h1 { margin: 20px 0 6px; font-family: var(--store-font-heading); font-size: 36px; font-weight: 700; }
.catalog__intro { color: var(--sf-muted); font-size: 14px; }
.catalog__tabs { display: flex; gap: 8px; overflow-x: auto; padding: 28px 0; border-bottom: 1px solid var(--sf-line); }
.catalog__tabs button { flex: 0 0 auto; padding: 9px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
.catalog__tabs button[aria-pressed='true'] { background: var(--sf-ink); color: white; }
.catalog__toolbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 24px; font-size: 12px; }
.catalog__toolbar select { padding: 8px; border: 1px solid var(--sf-line); background: white; }
.catalog__content { display: grid; grid-template-columns: 230px minmax(0, 1fr); gap: 32px; margin-top: 24px; }
.catalog__results > p { margin-bottom: 20px; }
.catalog__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
.catalog__pagination { display: flex; gap: 16px; margin-top: 32px; }
.catalog__pagination [aria-current='page'] { font-weight: 700; text-decoration: underline; }
@media (max-width: 800px) { .catalog__content { grid-template-columns: 1fr; } .catalog__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
</style>
