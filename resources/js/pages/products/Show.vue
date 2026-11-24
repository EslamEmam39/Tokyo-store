<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BadgeCheck, ChevronDown, Heart, Minus, PenLine, Plus, RotateCcw, Ruler, Share2, ShoppingBag, ThumbsUp, Truck } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

interface ProductImage { url: string; color_id: number | null }
interface Variant { id: number; color_id: number; color: string; hex_code: string; size_id: number; us: string; stock: number }
interface SizeRow { us: string; uk: string; eu: string; cm: string }
interface Product {
    name: string; description: string; slug: string; brand: string; category: string;
    price_piasters: number; original_price_piasters: number | null;
    images: ProductImage[]; variants: Variant[]; size_guide: SizeRow[];
}
interface Review { id: number; rating: number; title: string; author: string; verified: boolean; body: string; helpful: number; created_at_human: string }
interface ReviewsData { average: number; count: number; distribution: Record<1 | 2 | 3 | 4 | 5, number>; items: Review[] }

const props = defineProps<{
    product: Product;
    related?: StorefrontProduct[]; // "You might also like"
    reviews?: ReviewsData; // optional until the reviews backend exists
    details?: string[]; // optional bullet list for "Product details"
}>();

const page = usePage();
const money = new Intl.NumberFormat(undefined, { style: 'currency', currency: 'EGP', maximumFractionDigits: 0 });
const formatPrice = (piasters: number) => money.format(piasters / 100);

/* ---------- Colors ---------- */
const colors = computed(() => {
    const seen = new Map<number, { id: number; name: string; hex: string; image: string | null; inStock: boolean }>();
    for (const v of props.product.variants) {
        const existing = seen.get(v.color_id);
        if (existing) existing.inStock ||= v.stock > 0;
        else {
            seen.set(v.color_id, {
                id: v.color_id, name: v.color, hex: v.hex_code, inStock: v.stock > 0,
                image: props.product.images.find((i) => i.color_id === v.color_id)?.url ?? null,
            });
        }
    }
    return [...seen.values()];
});

// ?color=ID from the product card, then first in-stock color, then first color.
const requestedColor = Number(new URL(page.url, 'http://localhost').searchParams.get('color'));
const initialColor = colors.value.find((c) => c.id === requestedColor) ?? colors.value.find((c) => c.inStock) ?? colors.value[0];
const selectedColorId = ref<number | null>(initialColor?.id ?? null);
const selectedColor = computed(() => colors.value.find((c) => c.id === selectedColorId.value));

/* ---------- Sizes ---------- */
const sizes = computed(() => props.product.variants.filter((v) => v.color_id === selectedColorId.value));
const selectedVariantId = ref<number | null>(null);
const selectedVariant = computed(() => sizes.value.find((v) => v.id === selectedVariantId.value) ?? null);
const qty = ref(1);
watch(selectedColorId, () => (selectedVariantId.value = null));
watch(selectedVariantId, () => (qty.value = 1));
const changeQty = (delta: number) => {
    const max = selectedVariant.value?.stock ?? 1;
    qty.value = Math.min(Math.max(1, qty.value + delta), Math.max(1, max));
};
const showSizeGuide = ref(false);

/* ---------- Gallery ---------- */
const gallery = computed(() => {
    const matched = props.product.images.filter((i) => i.color_id === null || i.color_id === selectedColorId.value);
    return matched.length ? matched : props.product.images;
});
const activeImageIndex = ref(0);
watch(gallery, () => (activeImageIndex.value = 0));
const activeImage = computed(() => gallery.value[activeImageIndex.value]);

/* ---------- Price ---------- */
const hasDiscount = computed(() => props.product.original_price_piasters !== null && props.product.original_price_piasters > props.product.price_piasters);
const discountPercent = computed(() =>
    hasDiscount.value ? Math.round((1 - props.product.price_piasters / props.product.original_price_piasters!) * 100) : 0,
);
const canAdd = computed(() => selectedVariant.value !== null && selectedVariant.value.stock > 0);

function addToCart() {
    if (!canAdd.value) return;
    // TODO: router.post('/cart', { variant_id: selectedVariant.value!.id, quantity: qty.value })
    console.log('add to cart', selectedVariant.value!.id, qty.value);
}

/* ---------- Wishlist / share ---------- */
const wished = ref(false); // TODO: connect to the wishlist endpoint
const shared = ref(false);
async function share() {
    const url = window.location.href;
    if (navigator.share) await navigator.share({ title: props.product.name, url }).catch(() => undefined);
    else {
        await navigator.clipboard?.writeText(url);
        shared.value = true;
        setTimeout(() => (shared.value = false), 1800);
    }
}

/* ---------- Reviews ---------- */
const distributionRows = computed(() => {
    if (!props.reviews) return [];
    const total = Math.max(props.reviews.count, 1);
    return ([5, 4, 3, 2, 1] as const).map((stars) => ({
        stars, count: props.reviews!.distribution[stars] ?? 0, percent: ((props.reviews!.distribution[stars] ?? 0) / total) * 100,
    }));
});
</script>

<template>

    <Head :title="product.name" />
    <Layout>
        <main class="pd storefront-container">
            <nav class="pd__crumbs" aria-label="Breadcrumb">
                <Link href="/">Home</Link> / <span>{{ product.category }}</span> / <strong>{{ product.name }}</strong>
            </nav>

            <div class="pd__grid">
                <!-- Gallery -->
                <section class="pd__gallery" aria-label="Product images">
                    <ul v-if="gallery.length > 1" class="pd__thumbs">
                        <li v-for="(image, index) in gallery" :key="image.url">
                            <button type="button" :class="{ 'is-active': index === activeImageIndex }"
                                :aria-label="`Show image ${index + 1}`" :aria-current="index === activeImageIndex"
                                @click="activeImageIndex = index">
                                <img :src="image.url" alt="" />
                            </button>
                        </li>
                    </ul>
                    <div class="pd__main">
                        <img v-if="activeImage" :key="activeImage.url" :src="activeImage.url"
                            :alt="`${product.name} - ${selectedColor?.name ?? ''}`" />
                        <span v-if="hasDiscount" class="pd__badge">-{{ discountPercent }}% off</span>
                        <div class="pd__tools">
                            <button type="button" :aria-pressed="wished" aria-label="Add to wishlist"
                                @click="wished = !wished">
                                <Heart :size="15" :fill="wished ? '#e7000b' : 'none'"
                                    :color="wished ? '#e7000b' : 'currentColor'" />
                            </button>
                            <button type="button" :aria-label="shared ? 'Link copied' : 'Share'" @click="share">
                                <Share2 :size="15" />
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Info -->
                <section class="pd__info">
                    <p class="pd__meta">{{ product.brand }} · {{ product.category }}</p>
                    <h1>{{ product.name }}</h1>

                    <p v-if="reviews" class="pd__rating">
                        <span class="stars" :style="{ '--r': reviews.average }" role="img"
                            :aria-label="`${reviews.average} out of 5`" />
                        <b>{{ reviews.average.toFixed(1) }}</b>
                        <a href="#reviews">({{ reviews.count }} customer reviews)</a>
                    </p>

                    <p class="pd__price">
                        <strong>{{ formatPrice(product.price_piasters) }}</strong>
                        <del v-if="hasDiscount">{{ formatPrice(product.original_price_piasters!) }}</del>
                        <small>Tax calculated at checkout</small>
                    </p>

                    <hr />

                    <fieldset v-if="colors.length" class="pd__field">
                        <div class="pd__label">
                            <legend>Colorway: <b>{{ selectedColor?.name }}</b></legend>
                            <span>{{ colors.length }} {{ colors.length === 1 ? 'color' : 'colors' }} available</span>
                        </div>
                        <div class="pd__swatches">
                            <button v-for="color in colors" :key="color.id" type="button" :title="color.name"
                                :aria-label="color.name" :aria-pressed="color.id === selectedColorId"
                                :class="{ 'is-active': color.id === selectedColorId, 'is-out': !color.inStock }"
                                :style="{ backgroundColor: color.hex }" @click="selectedColorId = color.id">
                                <img v-if="color.image" :src="color.image" alt="" />
                            </button>
                        </div>
                    </fieldset>

                    <fieldset class="pd__field">
                        <div class="pd__label">
                            <legend>Select size (US)</legend>
                            <button v-if="product.size_guide.length" type="button" class="pd__link"
                                @click="showSizeGuide = !showSizeGuide">
                                <Ruler :size="12" /> Size guide
                            </button>
                        </div>
                        <div class="pd__sizes">
                            <button v-for="variant in sizes" :key="variant.id" type="button"
                                :disabled="variant.stock === 0" :aria-pressed="variant.id === selectedVariantId"
                                :class="{ 'is-active': variant.id === selectedVariantId }"
                                @click="selectedVariantId = variant.id">
                                {{ variant.us }}
                                <i v-if="variant.stock > 0 && variant.stock <= 5">{{ variant.stock }} left</i>
                            </button>
                        </div>
                        <div v-if="showSizeGuide" class="pd__guide">
                            <table>
                                <thead>
                                    <tr>
                                        <th>US</th>
                                        <th>UK</th>
                                        <th>EU</th>
                                        <th>CM</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in product.size_guide" :key="row.us"
                                        :class="{ 'is-active': row.us === selectedVariant?.us }">
                                        <td>{{ row.us }}</td>
                                        <td>{{ row.uk }}</td>
                                        <td>{{ row.eu }}</td>
                                        <td>{{ row.cm }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </fieldset>

                    <div class="pd__buy">
                        <div class="pd__qty" role="group" aria-label="Quantity">
                            <button type="button" aria-label="Decrease quantity" :disabled="qty <= 1"
                                @click="changeQty(-1)">
                                <Minus :size="12" />
                            </button>
                            <span>{{ qty }}</span>
                            <button type="button" aria-label="Increase quantity"
                                :disabled="!selectedVariant || qty >= selectedVariant.stock" @click="changeQty(1)">
                                <Plus :size="12" />
                            </button>
                        </div>
                        <button type="button" class="pd__add" :disabled="!canAdd" @click="addToCart">
                            <ShoppingBag :size="14" />
                            {{ canAdd ? `Add to cart · ${formatPrice(product.price_piasters * qty)}` : 'Select a size'
                            }}
                        </button>
                    </div>

                    <ul class="pd__perks">
                        <li>
                            <Truck :size="13" /> Free shipping on larger orders
                        </li>
                        <li>
                            <RotateCcw :size="13" /> 30-day hassle-free return policy
                        </li>
                        <li>
                            <BadgeCheck :size="13" /> 100% guaranteed authentic
                        </li>
                    </ul>

                    <details v-if="product.description" class="pd__acc" open>
                        <summary>Product description
                            <ChevronDown :size="14" />
                        </summary>
                        <div class="pd__rich" v-html="product.description" />
                    </details>
                    <details v-if="details?.length" class="pd__acc">
                        <summary>Product details
                            <ChevronDown :size="14" />
                        </summary>
                        <ul class="pd__bullets">
                            <li v-for="line in details" :key="line">{{ line }}</li>
                        </ul>
                    </details>
                </section>
            </div>

            <!-- Reviews -->
            <section v-if="reviews" id="reviews" class="pd__reviews">
                <div class="pd__summary">
                    <div class="pd__score">
                        <strong>{{ reviews.average.toFixed(1) }}</strong>
                        <span class="stars stars--lg" :style="{ '--r': reviews.average }" role="img"
                            :aria-label="`${reviews.average} out of 5`" />
                        <small>Based on {{ reviews.count }} verified reviews</small>
                    </div>
                    <ul class="pd__bars">
                        <li v-for="row in distributionRows" :key="row.stars">
                            <span>{{ row.stars }} stars</span>
                            <span class="pd__bar"><i :style="{ width: `${row.percent}%` }" /></span>
                            <span>{{ row.count }}</span>
                        </li>
                    </ul>
                    <div class="pd__write">
                        <!-- TODO: open the review form -->
                        <button type="button" class="sf-btn sf-btn--dark">
                            <PenLine :size="13" /> Write a review
                        </button>
                        <small>No login required · Guests can post instantly</small>
                    </div>
                </div>

                <header class="pd__feedback-head">
                    <h2>Verified customer feedback ({{ reviews.count }})</h2>
                    <span>Showing newest first</span>
                </header>
                <ul class="pd__list">
                    <li v-for="review in reviews.items" :key="review.id">
                        <div class="pd__review-top">
                            <span class="stars" :style="{ '--r': review.rating }" role="img"
                                :aria-label="`${review.rating} out of 5`" />
                            <h3>{{ review.title }}</h3>
                            <p>
                                <b>{{ review.author }}</b>
                                <em v-if="review.verified">✓ Verified buyer</em>
                                · {{ review.created_at_human }}
                            </p>
                        </div>
                        <p class="pd__review-body">{{ review.body }}</p>
                        <button type="button" class="pd__helpful">
                            <ThumbsUp :size="12" /> Helpful ({{ review.helpful }})
                        </button>
                    </li>
                </ul>
            </section>

            <!-- Related -->
            <section v-if="related?.length" class="pd__related">
                <header>
                    <h2>You might also like</h2>
                    <Link href="/products" class="pd__link">View more →</Link>
                </header>
                <div class="pd__related-grid">
                    <ProductCard v-for="item in related" :key="item.id" :product="item" />
                </div>
            </section>
        </main>
    </Layout>
</template>

<style scoped>
.pd {
    padding-block: 20px 72px;
}

.pd__crumbs {
    margin-bottom: 18px;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    color: var(--sf-muted);
    text-transform: uppercase;
}

.pd__crumbs a {
    color: inherit;
    text-decoration: none;
}

.pd__crumbs strong {
    color: var(--sf-ink);
}

.pd__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    gap: 28px;
    align-items: start;
}

/* gallery */
.pd__gallery {
    display: flex;
    gap: 12px;
}

.pd__thumbs {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pd__thumbs button {
    width: 52px;
    aspect-ratio: 1;
    padding: 0;
    border: 2px solid transparent;
    border-radius: 3px;
    overflow: hidden;
    background: var(--sf-soft);
    cursor: pointer;
}

.pd__thumbs button.is-active {
    border-color: var(--sf-ink);
}

.pd__thumbs img,
.pd__main img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pd__main {
    position: relative;
    flex: 1;
    aspect-ratio: 7 / 10;
    border-radius: 4px;
    overflow: hidden;
    background: var(--sf-soft);
}

.pd__badge {
    position: absolute;
    left: 10px;
    top: 10px;
    padding: 2px 8px;
    background: var(--sf-red);
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    color: #fff;
}

.pd__tools {
    position: absolute;
    right: 10px;
    top: 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.pd__tools button {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.15);
    cursor: pointer;
}

/* info */
.pd__meta {
    margin: 0 0 6px;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--sf-muted);
}

h1 {
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: 28px;
    font-weight: 700;
    line-height: 1.05;
    letter-spacing: -0.5px;
    text-transform: uppercase;
}

.pd__rating {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 10px 0 0;
    font-size: 10px;
}

.pd__rating a {
    color: var(--sf-muted);
    text-decoration: underline;
}

.pd__price {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 8px;
    margin: 12px 0 0;
}

.pd__price strong {
    font-family: var(--sf-font-display);
    font-size: 24px;
    font-weight: 700;
}

.pd__price del {
    font-size: 12px;
    color: #a3a3a3;
}

.pd__price small {
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: var(--sf-muted);
}

hr {
    margin: 16px 0;
    border: 0;
    border-top: 1px solid var(--sf-line);
}

.pd__field {
    margin: 0 0 18px;
    padding: 0;
    border: 0;
}

.pd__label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

legend,
.pd__label span {
    padding: 0;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
}

.pd__label span {
    font-weight: 400;
    color: var(--sf-muted);
}

legend b {
    color: #3b3b3b;
}

.pd__link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 0;
    border: 0;
    border-bottom: 1px solid currentColor;
    background: none;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--sf-ink);
    text-decoration: none;
    cursor: pointer;
}

.pd__swatches {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.pd__swatches button {
    width: 40px;
    height: 40px;
    padding: 0;
    border: 2px solid transparent;
    border-radius: 3px;
    overflow: hidden;
    outline: 1px solid var(--sf-line);
    outline-offset: -1px;
    cursor: pointer;
}

.pd__swatches button.is-active {
    border-color: var(--sf-ink);
}

.pd__swatches button.is-out {
    opacity: 0.45;
}

.pd__swatches img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pd__sizes {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 6px;
}

.pd__sizes button {
    position: relative;
    padding: 9px 0;
    border: 1px solid #d4d4d4;
    border-radius: 3px;
    background: #fff;
    font-family: var(--sf-font-mono);
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
}

.pd__sizes button:hover:not(:disabled) {
    border-color: var(--sf-ink);
}

.pd__sizes button.is-active {
    border-color: var(--sf-ink);
    background: var(--sf-ink);
    color: #fff;
}

.pd__sizes button:disabled {
    background: var(--sf-soft);
    color: #b5b5b5;
    text-decoration: line-through;
    cursor: not-allowed;
}

.pd__sizes i {
    position: absolute;
    right: 2px;
    top: -6px;
    padding: 0 4px;
    border-radius: 2px;
    background: var(--sf-yellow);
    font-size: 7px;
    font-style: normal;
    color: var(--sf-ink);
}

.pd__guide {
    margin-top: 10px;
    overflow-x: auto;
    border: 1px solid var(--sf-line);
    border-radius: 3px;
}

.pd__guide table {
    width: 100%;
    border-collapse: collapse;
    text-align: center;
    font-size: 11px;
}

.pd__guide th {
    padding: 6px;
    background: var(--sf-soft);
    font-family: var(--sf-font-mono);
    font-size: 9px;
    text-transform: uppercase;
}

.pd__guide td {
    padding: 6px;
    border-top: 1px solid var(--sf-line);
}

.pd__guide tr.is-active td {
    background: var(--sf-soft);
    font-weight: 700;
}

.pd__buy {
    display: flex;
    gap: 8px;
}

.pd__qty {
    display: flex;
    align-items: center;
    border: 1px solid #d4d4d4;
    border-radius: 3px;
}

.pd__qty button {
    display: grid;
    place-items: center;
    width: 28px;
    height: 40px;
    border: 0;
    background: none;
    cursor: pointer;
}

.pd__qty button:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}

.pd__qty span {
    min-width: 24px;
    text-align: center;
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
}

.pd__add {
    display: inline-flex;
    flex: 1;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 3px;
    background: var(--sf-ink);
    font-family: var(--sf-font-mono);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: #fff;
    cursor: pointer;
}

.pd__add:hover:not(:disabled) {
    opacity: 0.88;
}

.pd__add:disabled {
    background: #cfcfcf;
    cursor: not-allowed;
}

.pd__perks {
    display: grid;
    gap: 8px;
    margin: 14px 0 18px;
    padding: 12px;
    border: 1px solid var(--sf-line);
    border-radius: 3px;
    background: #fafafa;
    list-style: none;
    font-size: 10px;
}

.pd__perks li {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pd__acc {
    margin-bottom: 8px;
    border: 1px solid var(--sf-line);
    border-radius: 3px;
}

.pd__acc summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    list-style: none;
    cursor: pointer;
}

.pd__acc summary::-webkit-details-marker {
    display: none;
}

.pd__acc[open] summary svg {
    transform: rotate(180deg);
}

.pd__acc summary:focus-visible,
.pd__link:focus-visible,
.pd button:focus-visible {
    outline: 2px solid var(--sf-ink);
    outline-offset: 2px;
}

.pd__rich,
.pd__bullets {
    margin: 0;
    padding: 0 12px 12px;
    font-size: 11px;
    line-height: 1.6;
    color: #525252;
}

.pd__bullets {
    padding-inline-start: 28px;
}

/* stars */
.stars {
    display: inline-block;
    font-size: 12px;
    line-height: 1;
    letter-spacing: 1px;
}

.stars::before {
    content: '★★★★★';
    background: linear-gradient(90deg, var(--sf-yellow) calc(var(--r, 5) / 5 * 100%), #ddd 0);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.stars--lg {
    font-size: 15px;
}

/* reviews */
.pd__reviews {
    max-width: 780px;
    margin: 56px auto 0;
    padding-top: 48px;
    border-top: 1px solid var(--sf-line);
}

.pd__summary {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 32px;
    padding: 28px;
    border: 1px solid var(--sf-line);
    border-radius: 4px;
    background: #fafafa;
}

.pd__score {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.pd__score strong {
    font-family: var(--sf-font-display);
    font-size: 44px;
    line-height: 1;
}

.pd__score small,
.pd__write small {
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: var(--sf-muted);
}

.pd__bars {
    display: grid;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pd__bars li {
    display: grid;
    grid-template-columns: 44px 1fr 20px;
    align-items: center;
    gap: 10px;
    font-family: var(--sf-font-mono);
    font-size: 8px;
}

.pd__bar {
    height: 5px;
    border-radius: 3px;
    background: #e5e5e5;
    overflow: hidden;
}

.pd__bar i {
    display: block;
    height: 100%;
    background: var(--sf-yellow);
}

.pd__write {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.pd__feedback-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin: 32px 0 12px;
}

h2 {
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
}

.pd__feedback-head span {
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: var(--sf-muted);
}

.pd__list {
    margin: 0;
    padding: 0;
    list-style: none;
    border: 1px solid var(--sf-line);
    border-radius: 4px;
}

.pd__list li {
    padding: 16px;
}

.pd__list li+li {
    border-top: 1px solid var(--sf-line);
}

.pd__review-top {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.pd__review-top h3 {
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: 12px;
}

.pd__review-top p {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0 0 0 auto;
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: var(--sf-muted);
}

.pd__review-top b {
    color: var(--sf-ink);
}

.pd__review-top em {
    padding: 1px 5px;
    border: 1px solid #a7e9c8;
    border-radius: 2px;
    background: #ecfdf5;
    font-style: normal;
    color: #0f7a4d;
}

.pd__review-body {
    margin: 8px 0;
    font-size: 11px;
    line-height: 1.6;
    color: #525252;
}

.pd__helpful {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0;
    border: 0;
    background: none;
    font-size: 10px;
    color: var(--sf-muted);
    cursor: pointer;
}

/* related */
.pd__related {
    margin-top: 56px;
    padding-top: 40px;
    border-top: 1px solid var(--sf-line);
}

.pd__related header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 20px;
}

.pd__related h2 {
    font-size: 18px;
}

.pd__related-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

@media (max-width: 900px) {
    .pd__grid {
        grid-template-columns: 1fr;
    }

    .pd__summary {
        grid-template-columns: 1fr;
        justify-items: start;
    }

    .pd__write {
        align-items: flex-start;
    }
}

@media (max-width: 700px) {
    .pd__gallery {
        flex-direction: column-reverse;
    }

    .pd__thumbs {
        flex-direction: row;
    }

    .pd__related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 12px;
    }
}
</style>
