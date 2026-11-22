<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Layout from '@/layouts/Storefront/Layout.vue';

interface ProductImage {
    url: string;
    color_id: number | null;
}

interface Variant {
    id: number;
    color_id: number;
    color: string;
    hex_code: string;
    size_id: number;
    us: string;
    stock: number;
}

interface SizeRow {
    us: string;
    uk: string;
    eu: string;
    cm: string;
}

interface Product {
    name: string;
    description: string;
    slug: string;
    brand: string;
    category: string;
    price_piasters: number;
    original_price_piasters: number | null;
    images: ProductImage[];
    variants: Variant[];
    size_guide: SizeRow[];
}

const props = defineProps<{ product: Product }>();

const page = usePage();

const money = new Intl.NumberFormat(undefined, {
    style: 'currency',
    currency: 'EGP',
    maximumFractionDigits: 0,
});
const formatPrice = (piasters: number) => money.format(piasters / 100);

/* ---------- Colors ---------- */
const colors = computed(() => {
    const seen = new Map<number, { id: number; name: string; hex: string; inStock: boolean }>();
    for (const v of props.product.variants) {
        const existing = seen.get(v.color_id);
        if (existing) {
            existing.inStock ||= v.stock > 0;
        } else {
            seen.set(v.color_id, { id: v.color_id, name: v.color, hex: v.hex_code, inStock: v.stock > 0 });
        }
    }
    return [...seen.values()];
});

// Initial color: ?color=ID from the product card, then first in-stock color, then first color.
const requestedColor = Number(new URL(page.url, 'http://localhost').searchParams.get('color'));
const initialColor =
    colors.value.find((c) => c.id === requestedColor) ??
    colors.value.find((c) => c.inStock) ??
    colors.value[0];

const selectedColorId = ref<number | null>(initialColor?.id ?? null);
const selectedColor = computed(() => colors.value.find((c) => c.id === selectedColorId.value));

/* ---------- Sizes (for the selected color) ---------- */
const sizes = computed(() => props.product.variants.filter((v) => v.color_id === selectedColorId.value));
const selectedVariantId = ref<number | null>(null);
const selectedVariant = computed(() => sizes.value.find((v) => v.id === selectedVariantId.value) ?? null);

// Changing color resets the size, since stock differs per color.
watch(selectedColorId, () => (selectedVariantId.value = null));

/* ---------- Gallery ---------- */
// Images tied to the selected color, plus shared images (color_id = null).
const gallery = computed(() => {
    const matched = props.product.images.filter(
        (i) => i.color_id === null || i.color_id === selectedColorId.value,
    );
    return matched.length ? matched : props.product.images;
});
const activeImageIndex = ref(0);
watch(gallery, () => (activeImageIndex.value = 0));
const activeImage = computed(() => gallery.value[activeImageIndex.value]);

/* ---------- Price ---------- */
const hasDiscount = computed(
    () => props.product.original_price_piasters !== null && props.product.original_price_piasters > props.product.price_piasters,
);
const discountPercent = computed(() =>
    hasDiscount.value
        ? Math.round((1 - props.product.price_piasters / props.product.original_price_piasters!) * 100)
        : 0,
);

/* ---------- Size guide ---------- */
const showSizeGuide = ref(false);

const canAdd = computed(() => selectedVariant.value !== null && selectedVariant.value.stock > 0);

function addToCart() {
    if (!canAdd.value) return;
    // TODO: router.post(route('cart.store'), { variant_id: selectedVariant.value!.id, quantity: 1 })
    console.log('add to cart', selectedVariant.value!.id);
}
</script>

<template>

    <Head :title="product.name" />

    <Layout>
        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
            <div class="grid gap-8 lg:grid-cols-2 lg:gap-14">
                <!-- Gallery -->
                <section aria-label="Product images" class="flex flex-col gap-3">
                    <div class="aspect-square overflow-hidden rounded-xl bg-neutral-100">
                        <img v-if="activeImage" :key="activeImage.url" :src="activeImage.url"
                            :alt="`${product.name} - ${selectedColor?.name ?? ''}`" class="size-full object-cover" />
                    </div>

                    <ul v-if="gallery.length > 1" class="grid grid-cols-5 gap-2">
                        <li v-for="(image, index) in gallery" :key="image.url">
                            <button type="button"
                                class="aspect-square w-full overflow-hidden rounded-lg border-2 bg-neutral-100 transition focus-visible:outline-2 focus-visible:outline-offset-2"
                                :class="index === activeImageIndex ? 'border-neutral-900' : 'border-transparent opacity-70 hover:opacity-100'"
                                :aria-label="`Show image ${index + 1}`" :aria-current="index === activeImageIndex"
                                @click="activeImageIndex = index">
                                <img :src="image.url" alt="" class="size-full object-cover" />
                            </button>
                        </li>
                    </ul>
                </section>

                <!-- Details -->
                <section class="flex flex-col gap-6">
                    <header class="flex flex-col gap-1">
                        <p class="text-sm text-neutral-500">{{ product.brand }} · {{ product.category }}</p>
                        <h1 class="text-3xl font-semibold tracking-tight">{{ product.name }}</h1>
                    </header>

                    <!-- Price -->
                    <div class="flex flex-wrap items-baseline gap-3">
                        <span class="text-2xl font-semibold">{{ formatPrice(product.price_piasters) }}</span>
                        <template v-if="hasDiscount">
                            <span class="text-lg text-neutral-400 line-through">
                                {{ formatPrice(product.original_price_piasters!) }}
                            </span>
                            <span class="rounded-md bg-red-600 px-2 py-0.5 text-sm font-medium text-white">
                                -{{ discountPercent }}%
                            </span>
                        </template>
                    </div>

                    <!-- Color -->
                    <fieldset v-if="colors.length" class="flex flex-col gap-2">
                        <legend class="mb-2 text-sm font-medium">
                            Color: <span class="font-normal text-neutral-600">{{ selectedColor?.name }}</span>
                        </legend>
                        <div class="flex flex-wrap gap-3">
                            <button v-for="color in colors" :key="color.id" type="button" :title="color.name"
                                :aria-label="color.name" :aria-pressed="color.id === selectedColorId"
                                class="relative size-9 rounded-full border border-black/15 transition focus-visible:outline-2 focus-visible:outline-offset-2"
                                :class="[
                                    color.id === selectedColorId ? 'ring-2 ring-neutral-900 ring-offset-2' : 'hover:scale-105',
                                    !color.inStock && 'opacity-40',
                                ]" :style="{ backgroundColor: color.hex }" @click="selectedColorId = color.id" />
                        </div>
                    </fieldset>

                    <!-- Size -->
                    <fieldset class="flex flex-col gap-2">
                        <div class="mb-2 flex items-center justify-between">
                            <legend class="text-sm font-medium">
                                Size (US):
                                <span class="font-normal text-neutral-600">{{ selectedVariant?.us ?? 'Select a size'
                                    }}</span>
                            </legend>
                            <button v-if="product.size_guide.length" type="button"
                                class="text-sm underline underline-offset-4 hover:text-neutral-600"
                                @click="showSizeGuide = !showSizeGuide">
                                Size guide
                            </button>
                        </div>

                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-5">
                            <button v-for="variant in sizes" :key="variant.id" type="button"
                                :disabled="variant.stock === 0" :aria-pressed="variant.id === selectedVariantId"
                                class="rounded-lg border px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:text-neutral-400 disabled:line-through disabled:opacity-60"
                                :class="variant.id === selectedVariantId
                                    ? 'border-neutral-900 bg-neutral-900 text-white'
                                    : 'border-neutral-300 hover:border-neutral-900'
                                    " @click="selectedVariantId = variant.id">
                                {{ variant.us }}
                            </button>
                        </div>

                        <p v-if="selectedVariant && selectedVariant.stock > 0 && selectedVariant.stock <= 5"
                            class="text-sm text-amber-700">
                            Only {{ selectedVariant.stock }} left in stock
                        </p>
                    </fieldset>

                    <!-- Size guide table -->
                    <div v-if="showSizeGuide" class="overflow-x-auto rounded-lg border border-neutral-200">
                        <table class="w-full text-center text-sm">
                            <thead class="bg-neutral-50 text-neutral-600">
                                <tr>
                                    <th class="px-3 py-2 font-medium">US</th>
                                    <th class="px-3 py-2 font-medium">UK</th>
                                    <th class="px-3 py-2 font-medium">EU</th>
                                    <th class="px-3 py-2 font-medium">CM</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in product.size_guide" :key="row.us" class="border-t border-neutral-200"
                                    :class="row.us === selectedVariant?.us && 'bg-neutral-100 font-medium'">
                                    <td class="px-3 py-2">{{ row.us }}</td>
                                    <td class="px-3 py-2">{{ row.uk }}</td>
                                    <td class="px-3 py-2">{{ row.eu }}</td>
                                    <td class="px-3 py-2">{{ row.cm }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Add to cart -->
                    <button type="button" :disabled="!canAdd"
                        class="rounded-xl bg-neutral-900 px-6 py-3.5 font-medium text-white transition hover:bg-neutral-700 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:bg-neutral-300"
                        @click="addToCart">
                        {{ selectedVariant ? 'Add to cart' : 'Select a size' }}
                    </button>

                    <!-- Description (sanitized on the server with Str::sanitizeHtml) -->
                    <div v-if="product.description"
                        class="prose prose-neutral max-w-none border-t border-neutral-200 pt-6"
                        v-html="product.description" />
                </section>
            </div>
        </main>
    </Layout>
</template>
