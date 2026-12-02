<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ShoppingBag, Trash2, X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

type CartItem = { id: number; name: string; slug: string; brand: string; color: string; size: string; quantity: number; stock: number; price_piasters: number; image_url: string | null; available: boolean };
const page = usePage<{ cartItems?: CartItem[]; errors: Record<string, string> }>();
const items = computed(() => page.props.cartItems ?? []);
const count = computed(() => items.value.reduce((sum, item) => sum + item.quantity, 0));
const subtotal = computed(() => items.value.reduce((sum, item) => sum + item.quantity * item.price_piasters, 0));
const money = (amount: number) => new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP' }).format(amount / 100);
const dialog = ref<HTMLDialogElement | null>(null);
const busy = ref(false);

function open() {
    if (dialog.value && !dialog.value.open) dialog.value.showModal();
}
function close() { dialog.value?.close(); }
function update(item: CartItem, quantity: number) {
    router.patch(`/cart/items/${item.id}`, { quantity }, { preserveScroll: true, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } });
}
function remove(item: CartItem) {
    router.delete(`/cart/items/${item.id}`, { preserveScroll: true, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } });
}
onMounted(() => window.addEventListener('cart:open', open));
onUnmounted(() => window.removeEventListener('cart:open', open));
</script>

<template>
    <dialog ref="dialog" class="cart-drawer" aria-labelledby="cart-drawer-title" @click.self="close">
        <div class="cart-drawer__panel">
            <header class="cart-drawer__header">
                <h2 id="cart-drawer-title"><ShoppingBag :size="19" /> {{ $t('cart.title', { count }) }}</h2>
                <button type="button" :aria-label="$t('cart.close')" @click="close"><X :size="20" /></button>
            </header>

            <div v-if="!items.length" class="cart-drawer__empty">
                <span><ShoppingBag :size="27" /></span>
                <h3>{{ $t('cart.empty') }}</h3>
                <p>{{ $t('cart.emptyDescription') }}</p>
                <Link href="/products" class="sf-btn sf-btn--dark" @click="close">{{ $t('cart.start') }}</Link>
            </div>
            <template v-else>
                <div class="cart-drawer__content">
                    <p v-if="page.props.errors?.quantity" class="cart-drawer__error" role="alert">{{ page.props.errors.quantity }}</p>
                    <ul>
                        <li v-for="item in items" :key="item.id" class="cart-drawer__item">
                            <Link :href="`/products/${item.slug}`" class="cart-drawer__image" @click="close"><img v-if="item.image_url" :src="item.image_url" :alt="item.name"><span v-else>{{ $t('cart.noImage') }}</span></Link>
                            <div class="cart-drawer__details">
                                <div class="cart-drawer__item-head"><span>{{ item.brand }}</span><strong>{{ money(item.price_piasters * item.quantity) }}</strong></div>
                                <h3><Link :href="`/products/${item.slug}`" @click="close">{{ item.name }}</Link></h3>
                                <p>US {{ item.size }} · {{ item.color }}</p>
                                <p v-if="!item.available" class="cart-drawer__error">{{ $t('cart.unavailable') }}</p>
                                <div class="cart-drawer__controls">
                                    <div class="cart-drawer__quantity"><button type="button" :disabled="busy || item.quantity <= 1" :aria-label="$t('cart.decrease', { name: item.name })" @click="update(item, item.quantity - 1)">−</button><span>{{ item.quantity }}</span><button type="button" :disabled="busy || item.quantity >= item.stock || item.quantity >= 100" :aria-label="$t('cart.increase', { name: item.name })" @click="update(item, item.quantity + 1)">+</button></div>
                                    <button type="button" :disabled="busy" :aria-label="$t('cart.remove', { name: item.name })" @click="remove(item)"><Trash2 :size="16" /></button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
                <footer class="cart-drawer__footer">
                    <div><span>{{ $t('cart.subtotal') }}</span><strong>{{ money(subtotal) }}</strong></div>
                    <p>{{ $t('cart.note') }}</p>
                    <Link href="/checkout" class="sf-btn sf-btn--dark" @click="close">{{ $t('checkout.title') }} →</Link>
                    <Link href="/products" class="cart-drawer__continue" @click="close">{{ $t('cart.continue') }}</Link>
                </footer>
            </template>
        </div>
    </dialog>
</template>

<style scoped>
.cart-drawer { position: fixed; inset: 0 0 0 auto; width: min(445px, 100%); max-width: none; height: 100dvh; max-height: none; margin: 0; padding: 0; border: 0; background: var(--color-card); color: var(--color-body-text); }
:global(html[dir='rtl']) .cart-drawer { inset: 0 auto 0 0; }
.cart-drawer::backdrop { background: var(--color-drawer-overlay); backdrop-filter: blur(3px); }
.cart-drawer__panel { display: flex; flex-direction: column; height: 100%; }
.cart-drawer__header { display: flex; align-items: center; justify-content: space-between; flex: 0 0 auto; padding: 22px 24px; border-bottom: 1px solid var(--color-divider); }
.cart-drawer__header h2 { display: flex; align-items: center; gap: 9px; margin: 0; font-family: var(--sf-font-display); font-size: 16px; text-transform: uppercase; }
.cart-drawer__header button, .cart-drawer__controls button { cursor: pointer; }
.cart-drawer__empty { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; gap: 14px; padding: 30px; text-align: center; }
.cart-drawer__empty > span { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 50%; background: var(--color-surface); color: var(--color-placeholder-text); }
.cart-drawer__empty h3 { margin: 0; font-size: 18px; text-transform: uppercase; }
.cart-drawer__empty p { max-width: 280px; margin: 0 0 8px; color: var(--color-subtle-text); font-size: 14px; line-height: 1.5; }
.cart-drawer__content { flex: 1; min-height: 0; overflow-y: auto; padding: 0 24px; }
.cart-drawer__content ul { margin: 0; padding: 0; list-style: none; }
.cart-drawer__item { display: grid; grid-template-columns: 94px minmax(0, 1fr); gap: 16px; padding: 24px 0; border-bottom: 1px solid var(--color-divider); }
.cart-drawer__image { display: grid; place-items: center; width: 94px; aspect-ratio: 1; background: var(--color-surface); font-size: 10px; }
.cart-drawer__image img { width: 100%; height: 100%; object-fit: cover; }
.cart-drawer__item-head { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
.cart-drawer__item-head span { color: var(--color-placeholder-text); font-size: 10px; text-transform: uppercase; }
.cart-drawer__item-head strong { font-size: 13px; }
.cart-drawer__details h3 { margin: 4px 0; font-size: 14px; }
.cart-drawer__details h3 a { color: inherit; text-decoration: none; }
.cart-drawer__details p { margin: 4px 0; color: var(--color-subtle-text); font-size: 12px; }
.cart-drawer__details .cart-drawer__error, .cart-drawer__error { color: var(--color-error); }
.cart-drawer__controls { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; color: var(--color-subtle-text); }
.cart-drawer__quantity { display: flex; align-items: center; border: 1px solid var(--color-border); font-size: 12px; }
.cart-drawer__quantity button, .cart-drawer__quantity span { min-width: 26px; padding: 4px; text-align: center; }
.cart-drawer__controls button:disabled { opacity: .4; cursor: not-allowed; }
.cart-drawer__footer { flex: 0 0 auto; padding: 22px 24px; border-top: 1px solid var(--color-divider); background: var(--color-soft-surface); }
.cart-drawer__footer > div { display: flex; justify-content: space-between; }
.cart-drawer__footer p { color: var(--color-subtle-text); font-size: 12px; }
.cart-drawer__footer a { display: flex; justify-content: center; width: 100%; margin-top: 16px; }
</style>
