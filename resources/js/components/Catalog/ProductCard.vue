<script setup lang="ts">
import type { StorefrontProduct } from '@/types/catalog';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import HeartButton from '@/components/Wishlist/HeartButton.vue';
import { Eye } from 'lucide-vue-next';


const props = defineProps<{ product: StorefrontProduct }>();
const selectedColor = ref<number | null>(null);
const quickBag = ref<HTMLDialogElement | null>(null);
const bagColor = ref<number | null>(null);
const addedToBag = ref(false);
const bagForm = useForm<{ variant_id: number | null; quantity: number }>({ variant_id: null, quantity: 1 });
const bagVariants = computed(() => props.product.variants.filter((variant) => variant.color_id === bagColor.value));
function openBag() {
    addedToBag.value = false;
    bagColor.value = selectedColor.value ?? props.product.colors.find((color) => props.product.variants.some((variant) => variant.color_id === color.id && variant.stock > 0))?.id ?? null;
    bagForm.reset();
    bagForm.clearErrors();
    quickBag.value?.showModal();
}
function addToBag() {
    bagForm.post('/cart/items', { preserveScroll: true, onSuccess: () => { quickBag.value?.close(); addedToBag.value = true; window.dispatchEvent(new Event('cart:open')); } });
}
const imageIndex = ref(0);
let rotation: ReturnType<typeof setInterval> | undefined;
const images = computed(() => {
    if (selectedColor.value !== null) {
        const matching = props.product.images.filter((image) => image.color_id === selectedColor.value);
        return matching.length ? matching : props.product.images.slice(0, 1);
    }

    return props.product.images;
});
const productUrl = computed(() => {
    const base = `/products/${props.product.slug}`;
    return selectedColor.value !== null ? `${base}?color=${selectedColor.value}` : base;
});
const displayedImage = computed(() => images.value[imageIndex.value]?.url ?? props.product.image_url);
const stopRotation = () => {
    if (rotation !== undefined) clearInterval(rotation);
    rotation = undefined;
    imageIndex.value = 0;
};
const startRotation = (event: PointerEvent) => {
    if (event.pointerType !== 'mouse' || window.matchMedia('(prefers-reduced-motion: reduce)').matches || rotation !== undefined || images.value.length < 2) return;
    rotation = setInterval(() => { imageIndex.value = (imageIndex.value + 1) % images.value.length; }, 800);
};
watch(selectedColor, stopRotation);
onBeforeUnmount(stopRotation);
const discount = computed(() => {
    const original = props.product.original_price_piasters;
    return original && original > props.product.price_piasters
        ? Math.round((original - props.product.price_piasters) * 100 / original)
        : null;
});

const price = (amount: number) => new Intl.NumberFormat('en-EG', {
    style: 'currency',
    currency: 'EGP',
}).format(amount / 100);
</script>

<template>
    <article class="product-card">
        <div class="product-card__media">
        <Link :href="productUrl" class="product-card__image" @pointerenter="startRotation" @pointerleave="stopRotation">
            <img v-if="displayedImage" :src="displayedImage" :alt="product.name">
            <span v-else class="store-muted">{{ $t('card.noImage') }}</span>
            <span v-if="discount || product.is_new || product.is_limited_drop" class="product-card__badges">
                <span v-if="discount" class="product-card__discount">-{{ discount }}%</span>
                <span v-if="product.is_new" class="product-card__new">{{ $t('card.new') }}</span>
                <span v-if="product.is_limited_drop" class="product-card__limited">{{ $t('card.limited') }}</span>
            </span>
        </Link>
        <div class="product-card__actions">
            <button class="product-card__quick" type="button" @click="openBag">{{ $t('card.quick') }}</button>
            <Link :href="productUrl" class="product-card__view" :aria-label="$t('card.viewProduct', { name: product.name })" :title="$t('card.viewDetails')"><Eye :size="18" /></Link>
        </div>
        <HeartButton class="product-card__heart" :product-id="product.id" />
        </div>
        <dialog ref="quickBag" class="quick-bag" :aria-label="$t('card.addProduct', { name: product.name })" @click.self="quickBag?.close()">
            <form @submit.prevent="addToBag">
                <div class="quick-bag__heading"><strong>{{ product.name }}</strong><button type="button" :aria-label="$t('card.close')" @click="quickBag?.close()">✕</button></div>
                <label>{{ $t('card.color') }}<select v-model="bagColor" @change="bagForm.variant_id = null"><option :value="null" disabled>{{ $t('card.selectColor') }}</option><option v-for="color in product.colors" :key="color.id" :value="color.id">{{ color.name }}</option></select></label>
                <label>{{ $t('card.size') }}<select v-model="bagForm.variant_id" required><option :value="null" disabled>{{ $t('card.selectSize') }}</option><option v-for="variant in bagVariants" :key="variant.id" :value="variant.id" :disabled="variant.stock < 1">{{ variant.size }}{{ variant.stock < 1 ? $t('card.out') : '' }}</option></select></label>
                <p v-if="bagForm.errors.variant_id || bagForm.errors.quantity" role="alert">{{ bagForm.errors.variant_id || bagForm.errors.quantity }}</p>
                <button class="sf-btn sf-btn--dark" type="submit" :disabled="bagForm.processing || !bagForm.variant_id">{{ $t('card.add') }}</button>
            </form>
        </dialog>
        <div class="product-card__info">
            <p class="product-card__brand">{{ product.brand }} <span>· {{ product.category }}</span></p>
            <h3>
                <Link :href="productUrl">{{ product.name }}</Link>
            </h3>
            <p v-if="product.reviews_count && product.reviews_avg_rating !== null" class="product-card__rating" :aria-label="$t('card.rating', { rating: product.reviews_avg_rating.toFixed(1), count: product.reviews_count })">
                <span class="product-card__star" aria-hidden="true">★</span>
                <span>{{ product.reviews_avg_rating.toFixed(1) }}</span>
                <span class="product-card__review-count">({{ product.reviews_count }})</span>
            </p>
            <p v-else class="product-card__rating product-card__rating--empty">{{ $t('card.noReviews') }}</p>
            <p v-if="addedToBag" class="product-card__added" role="status">{{ $t('card.added') }} · <Link href="/cart">{{ $t('card.viewBag') }}</Link></p>

            <div class="product-card__footer">
                <div v-if="product.colors.length" class="product-card__colors" :aria-label="$t('card.colors')">
                    <button v-for="color in product.colors" :key="color.id" type="button"
                        :class="{ 'product-card__swatch': color.hex_code }"
                        :style="color.hex_code ? { background: color.secondary_hex_code ? `linear-gradient(135deg, ${color.hex_code} 50%, ${color.secondary_hex_code} 50%)` : color.hex_code } : undefined" :title="color.name"
                        :aria-label="color.name" :aria-pressed="selectedColor === color.id"
                        @click="selectedColor = color.id"><span v-if="!color.hex_code">{{ color.name }}</span></button>
                    <span class="product-card__count">{{ $t('card.colorsCount', { count: product.colors.length }) }}</span>
                </div>
                <p class="product-card__price"><del
                        v-if="product.original_price_piasters && product.original_price_piasters > product.price_piasters">{{
                            price(product.original_price_piasters) }}</del> {{ price(product.price_piasters) }}</p>
            </div>
        </div>
    </article>
</template>
