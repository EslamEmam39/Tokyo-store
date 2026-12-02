<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Layout from '@/layouts/Storefront/Layout.vue';

type Item = { id: number; name: string; slug: string; color: string; size: string; quantity: number; stock: number; price_piasters: number; image_url: string | null; available: boolean };
const props = defineProps<{ items: Item[] }>();
const page = usePage<{ errors: Record<string, string> }>();
const total = computed(() => props.items.reduce((sum, item) => sum + item.price_piasters * item.quantity, 0));
const price = (value: number) => new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP' }).format(value / 100);
function update(item: Item, quantity: number) {
    router.patch(`/cart/items/${item.id}`, { quantity }, { preserveScroll: true });
}
function remove(item: Item) {
    router.delete(`/cart/items/${item.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="$t('bagPage.title')" />
    <Layout>
        <section class="bag storefront-container">
            <h1>{{ $t('bagPage.title') }}</h1>
            <p v-if="!items.length">{{ $t('bagPage.empty') }} <Link href="/products">{{ $t('bagPage.explore') }}</Link></p>
            <template v-else>
                <p v-if="page.props.errors.quantity" class="bag__error" role="alert">{{ page.props.errors.quantity }}</p>
                <ul>
                    <li v-for="item in items" :key="item.id" class="bag__item">
                        <Link :href="`/products/${item.slug}`" class="bag__image"><img v-if="item.image_url" :src="item.image_url" :alt="item.name"><span v-else>{{ $t('cart.noImage') }}</span></Link>
                        <div class="bag__details">
                            <h2><Link :href="`/products/${item.slug}`">{{ item.name }}</Link></h2>
                            <p>{{ item.color }} · US {{ item.size }}</p>
                            <p>{{ price(item.price_piasters) }}</p>
                            <p v-if="!item.available" class="bag__error">{{ $t('cart.unavailable') }}</p>
                            <div class="bag__actions"><button type="button" :disabled="item.quantity <= 1" :aria-label="$t('cart.decrease', { name: item.name })" @click="update(item, item.quantity - 1)">−</button><span>{{ item.quantity }}</span><button type="button" :disabled="item.quantity >= item.stock || item.quantity >= 100" :aria-label="$t('cart.increase', { name: item.name })" @click="update(item, item.quantity + 1)">+</button><button type="button" :aria-label="$t('cart.remove', { name: item.name })" @click="remove(item)">{{ $t('bagPage.remove') }}</button></div>
                        </div>
                        <strong>{{ price(item.price_piasters * item.quantity) }}</strong>
                    </li>
                </ul>
                <div class="bag__total"><strong>{{ $t('cart.subtotal') }}</strong><strong>{{ price(total) }}</strong></div>
                <p class="bag__note">{{ $t('bagPage.note') }}</p>
                <Link href="/checkout">{{ $t('checkout.title') }}</Link>
                <Link href="/products">{{ $t('cart.continue') }}</Link>
            </template>
        </section>
    </Layout>
</template>

<style scoped>
.bag { max-width: 1000px; min-height: 400px; padding-block: 48px 80px; }
h1 { margin: 0 0 28px; font-family: var(--sf-font-display); font-size: 32px; text-transform: uppercase; }
:global(html[dir='rtl']) h1 { font-family: Arial, sans-serif; line-height: 1.4; }
ul { margin: 0; padding: 0; list-style: none; }
.bag__item { display: grid; grid-template-columns: 110px 1fr auto; gap: 20px; padding: 20px 0; border-bottom: 1px solid var(--color-border); }
.bag__image { display: grid; place-items: center; aspect-ratio: 1; background: var(--color-image-placeholder); font-size: 12px; }
.bag__image img { width: 100%; height: 100%; object-fit: cover; }
.bag__details h2 { margin: 0 0 8px; font-size: 16px; }
.bag__details p { margin: 5px 0; font-size: 13px; }
.bag__actions { display: flex; align-items: center; gap: 12px; margin-top: 14px; font-size: 13px; }
.bag__actions button { padding: 5px; border: 1px solid var(--color-control-border); }
.bag__actions button:disabled { opacity: .4; }
.bag__total { display: flex; justify-content: space-between; margin-top: 24px; }
.bag__note { color: var(--color-secondary-text); font-size: 13px; }
.bag__error { color: var(--color-error); }
@media (max-width: 600px) { .bag__item { grid-template-columns: 80px 1fr; gap: 12px; } .bag__item > strong { grid-column: 2; } }
</style>
