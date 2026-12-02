<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck } from 'lucide-vue-next';
import Layout from '@/layouts/Storefront/Layout.vue';

defineProps<{ order: { number: string; total_piasters: number } }>();
const price = (value: number) => new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP' }).format(value / 100);
</script>

<template>
    <Head :title="$t('orderConfirmation.success')" />
    <Layout>
        <main class="order-success storefront-container">
            <section class="order-success__card">
                <CircleCheck :size="42" aria-hidden="true" />
                <h1>{{ $t('orderConfirmation.success') }}</h1>
                <p>{{ $t('orderConfirmation.message') }}</p>
                <dl><div><dt>{{ $t('orderConfirmation.number') }}</dt><dd>{{ order.number }}</dd></div><div><dt>{{ $t('orderConfirmation.total') }}</dt><dd>{{ price(order.total_piasters) }}</dd></div></dl>
                <p>{{ $t('orderConfirmation.session') }}</p>
                <Link href="/products" class="sf-btn sf-btn--dark">{{ $t('orderConfirmation.continue') }}</Link>
            </section>
        </main>
    </Layout>
</template>

<style scoped>
.order-success { min-height: 60vh; display: grid; place-items: start center; padding-block: 64px 80px; }
.order-success__card { width: min(100%, 520px); padding: 36px; border: 1px solid var(--color-control-border); background: var(--color-card); text-align: center; }
.order-success__card > svg { color: var(--color-success); }
.order-success__card h1 { margin: 16px 0; font-size: 25px; text-transform: uppercase; }
.order-success__card p { color: var(--color-secondary-text); font-size: 14px; }
.order-success__card dl { margin: 24px 0; padding-block: 12px; border-block: 1px solid var(--color-divider); text-align: start; }
.order-success__card dl div { display: flex; justify-content: space-between; gap: 20px; padding: 7px 0; }
.order-success__card dd { margin: 0; font-weight: 700; }
.order-success__card a { display: inline-flex; margin-top: 12px; }
</style>
