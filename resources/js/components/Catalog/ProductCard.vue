<script setup lang="ts">
import type { StorefrontProduct } from '@/types/catalog';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';


const props = defineProps<{ product: StorefrontProduct }>();
const selectedColor = ref<number | null>(null);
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
        <Link :href="productUrl" class="product-card__image" @pointerenter="startRotation" @pointerleave="stopRotation">
            <img v-if="displayedImage" :src="displayedImage" :alt="product.name">
            <span v-else class="store-muted">No image available</span>
            <span v-if="discount" class="product-card__discount">-{{ discount }}%</span>
        </Link>
        <div class="product-card__info">
            <p class="product-card__brand">{{ product.brand }} <span>· {{ product.category }}</span></p>
            <h3>
                <Link :href="productUrl">{{ product.name }}</Link>
            </h3>

            <div class="product-card__footer">
                <div v-if="product.colors.length" class="product-card__colors" aria-label="Available colors">
                    <button v-for="color in product.colors" :key="color.id" type="button"
                        :class="{ 'product-card__swatch': color.hex_code }"
                        :style="color.hex_code ? { backgroundColor: color.hex_code } : undefined" :title="color.name"
                        :aria-label="color.name" :aria-pressed="selectedColor === color.id"
                        @click="selectedColor = color.id"><span v-if="!color.hex_code">{{ color.name }}</span></button>
                    <span class="product-card__count">{{ product.colors.length }} {{ product.colors.length === 1 ?
                        'color' : 'colors' }}</span>
                </div>
                <p class="product-card__price"><del
                        v-if="product.original_price_piasters && product.original_price_piasters > product.price_piasters">{{
                            price(product.original_price_piasters) }}</del> {{ price(product.price_piasters) }}</p>
            </div>
        </div>
    </article>
</template>
