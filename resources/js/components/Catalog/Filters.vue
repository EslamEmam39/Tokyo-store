<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';

type Option = { name: string; slug: string };
type Filters = { search?: string; category?: string; brand?: string; color?: number; size?: string; min_price?: number; max_price?: number; in_stock?: boolean | string; sale?: boolean | string; best_sellers?: boolean | string; new_arrivals?: boolean | string; sort?: string };
const props = withDefaults(defineProps<{ filters: Filters; categories: Option[]; brands: Option[]; colors: { id: number; name: string }[]; action?: string }>(), { action: '/products' });
const open = ref(false);
const advanced = ref(false);
const defaults = () => ({ search: props.filters.search ?? '', category: props.filters.category ?? '', brand: props.filters.brand ?? '', color: props.filters.color ?? '', size: props.filters.size ?? '', min_price: props.filters.min_price ?? '', max_price: props.filters.max_price ?? '', in_stock: !!Number(props.filters.in_stock), sale: props.filters.sale ?? '', best_sellers: props.filters.best_sellers ?? '', new_arrivals: props.filters.new_arrivals ?? '', sort: props.filters.sort ?? 'newest' });
const form = reactive(defaults());
watch(() => props.filters, () => Object.assign(form, defaults()));
function apply() {
    router.get(props.action, Object.fromEntries(Object.entries({ ...form, in_stock: form.in_stock ? 1 : '' }).filter(([, value]) => value !== '')), { preserveState: true, preserveScroll: true });
    open.value = false;
}
</script>

<template>
    <form class="filters" @submit.prevent="apply">
        <label class="filters__search">{{ $t('catalog.search') }}<input v-model="form.search" type="search" :placeholder="$t('catalog.searchProducts')"></label>
        <button class="filters__toggle" type="button" :aria-expanded="open" aria-controls="catalog-filter-options" @click="open = !open">{{ $t(open ? 'catalog.closeFilters' : 'catalog.filters') }}</button>
        <div id="catalog-filter-options" class="filters__options" :class="{ 'is-open': open }">
            <h2>{{ $t('catalog.refine') }}</h2>
            <label>{{ $t('catalog.brand') }}<select v-model="form.brand"><option value="">{{ $t('catalog.allBrands') }}</option><option v-for="item in brands" :key="item.slug" :value="item.slug">{{ item.name }}</option></select></label>
            <label class="filters__check"><input v-model="form.in_stock" type="checkbox"> {{ $t('catalog.inStock') }}</label>
            <button type="button" class="filters__advanced-toggle" :aria-expanded="advanced" aria-controls="catalog-advanced-filters" @click="advanced = !advanced">{{ $t(advanced ? 'catalog.fewer' : 'catalog.more') }}</button>
            <div id="catalog-advanced-filters" class="filters__advanced" :class="{ 'is-open': advanced }">
                <label>{{ $t('catalog.color') }}<select v-model="form.color"><option value="">{{ $t('catalog.allColors') }}</option><option v-for="item in colors" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                <label>{{ $t('catalog.size') }}<input v-model="form.size" type="text" :placeholder="$t('catalog.exampleSize')"></label>
                <label>{{ $t('catalog.min') }}<input v-model="form.min_price" type="number" min="0" step="0.01"></label>
                <label>{{ $t('catalog.max') }}<input v-model="form.max_price" type="number" min="0" step="0.01"></label>
            </div>
            <button class="sf-btn sf-btn--dark" type="submit">{{ $t('catalog.apply') }}</button>
            <Link :href="filters.new_arrivals ? `${action}?new_arrivals=1` : action" @click="open = false">{{ $t('catalog.clear') }}</Link>
        </div>
        <button class="filters__search-submit sf-btn sf-btn--dark" type="submit">{{ $t('catalog.search') }}</button>
    </form>
</template>

<style scoped>
.filters, .filters__options, .filters__advanced { display: flex; flex-direction: column; gap: 14px; }
.filters h2 { font-size: 14px; font-weight: 700; }
.filters label { display: grid; gap: 5px; font-size: 12px; font-weight: 700; }
.filters input:not([type='checkbox']), .filters select { width: 100%; padding: 8px; border: 1px solid var(--sf-line); background: var(--color-card); }
.filters .filters__check { display: flex; align-items: center; }
.filters__toggle, .filters__advanced-toggle, .filters__search-submit { display: none; }
@media (max-width: 800px) {
    .filters { display: grid; grid-template-columns: 1fr auto auto; align-items: end; gap: 10px; }
    .filters__toggle, .filters__search-submit { display: block; padding: 9px 12px; border: 1px solid var(--sf-ink); font-size: 12px; font-weight: 700; }
    .filters__options { display: none; grid-column: 1 / -1; padding: 16px; border: 1px solid var(--sf-line); }
    .filters__options.is-open { display: flex; }
    .filters__advanced-toggle { display: block; align-self: flex-start; text-decoration: underline; font-size: 12px; }
    .filters__advanced { display: none; }
    .filters__advanced.is-open { display: flex; }
}
</style>
