<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronDown, Minus, PenLine, Plus, RotateCcw, Ruler, Share2, ShieldCheck, ShoppingBag, ThumbsUp, Truck } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import HeartButton from '@/components/Wishlist/HeartButton.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

interface ProductImage { url: string; color_id: number | null }
interface Variant { id: number; color_id: number; color: string; hex_code: string | null; secondary_hex_code: string | null; size_id: number; us: string; stock: number }
interface SizeRow { us: string; uk: string; eu: string; cm: string }
interface Product {
    id: number; name: string; description: string; details: string; slug: string; brand: string; category: string; category_slug: string;
    price_piasters: number; original_price_piasters: number | null;
    images: ProductImage[]; variants: Variant[]; size_guide: SizeRow[];
}
interface Review { id: number; rating: number; title: string; author: string; verified: boolean; body: string; helpful: number; created_at_human: string }
interface ReviewsData { average: number; count: number; distribution: Record<1 | 2 | 3 | 4 | 5, number>; items: Review[] }

const props = defineProps<{
    product: Product;
    related?: StorefrontProduct[];
    reviews?: ReviewsData;
    benefits: { id: number; text: string; icon: 'shipping' | 'return' | 'shield' }[];
}>();

const reviewOpen = ref(false);
const benefitIcons = { shipping: Truck, return: RotateCcw, shield: ShieldCheck };
const reviewForm = useForm({ author: '', rating: 5, title: '', body: '' });
const helpfulBusy = ref<number | null>(null);
function submitReview() {
    reviewForm.post(`/products/${props.product.id}/reviews`, { preserveScroll: true, onSuccess: () => { reviewForm.reset(); reviewOpen.value = false; } });
}
function markHelpful(id: number) {
    router.post(`/reviews/${id}/helpful`, {}, { preserveScroll: true, onStart: () => { helpfulBusy.value = id; }, onFinish: () => { helpfulBusy.value = null; } });
}

const page = usePage();
const money = new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP' });
const formatPrice = (piasters: number) => money.format(piasters / 100);

const colors = computed(() => {
    const seen = new Map<number, { id: number; name: string; hex: string | null; secondaryHex: string | null; image: string | null; inStock: boolean }>();
    for (const v of props.product.variants) {
        const existing = seen.get(v.color_id);
        if (existing) existing.inStock ||= v.stock > 0;
        else {
            seen.set(v.color_id, {
                id: v.color_id, name: v.color, hex: v.hex_code, secondaryHex: v.secondary_hex_code, inStock: v.stock > 0,
                image: props.product.images.find((i) => i.color_id === v.color_id)?.url ?? null,
            });
        }
    }
    return [...seen.values()];
});
const requestedColor = Number(new URL(page.url, 'http://localhost').searchParams.get('color'));
const initialColor = colors.value.find((c) => c.id === requestedColor) ?? colors.value.find((c) => c.inStock) ?? colors.value[0];
const selectedColorId = ref<number | null>(initialColor?.id ?? null);
const selectedColor = computed(() => colors.value.find((c) => c.id === selectedColorId.value));

const sizes = computed(() => props.product.variants.filter((v) => v.color_id === selectedColorId.value));
const selectedVariantId = ref<number | null>(null);
const selectedVariant = computed(() => sizes.value.find((v) => v.id === selectedVariantId.value) ?? null);
const qty = ref(1);
const cartForm = useForm<{ variant_id: number | null; quantity: number }>({ variant_id: null, quantity: 1 });
const addedToBag = ref(false);
function addToBag() {
    cartForm.variant_id = selectedVariantId.value;
    cartForm.quantity = qty.value;
    addedToBag.value = false;
    cartForm.post('/cart/items', { preserveScroll: true, onSuccess: () => { addedToBag.value = true; window.dispatchEvent(new Event('cart:open')); } });
}
watch(selectedColorId, () => (selectedVariantId.value = null));
watch(selectedVariantId, () => (qty.value = 1));
const changeQty = (delta: number) => {
    const max = selectedVariant.value?.stock ?? 1;
    qty.value = Math.min(Math.max(1, qty.value + delta), Math.max(1, max));
};
const showSizeGuide = ref(false);

const gallery = computed(() => {
    const matched = props.product.images.filter((i) => i.color_id === null || i.color_id === selectedColorId.value);
    return matched.length ? matched : props.product.images;
});
const activeImageIndex = ref(0);
watch(gallery, () => (activeImageIndex.value = 0));
const activeImage = computed(() => gallery.value[activeImageIndex.value]);

const hasDiscount = computed(() => props.product.original_price_piasters !== null && props.product.original_price_piasters > props.product.price_piasters);
const discountPercent = computed(() =>
    hasDiscount.value ? Math.round((1 - props.product.price_piasters / props.product.original_price_piasters!) * 100) : 0,
);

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
            <nav class="pd__crumbs" :aria-label="$t('product.breadcrumb')">
                <Link href="/">{{ $t('catalog.home') }}</Link> / <Link :href="`/categories/${encodeURIComponent(product.category_slug)}`">{{ product.category }}</Link> / <strong>{{ product.name }}</strong>
            </nav>

            <div class="pd__grid">

                <section class="pd__gallery" :aria-label="$t('product.images')">
                    <ul v-if="gallery.length > 1" class="pd__thumbs">
                        <li v-for="(image, index) in gallery" :key="image.url">
                            <button type="button" :class="{ 'is-active': index === activeImageIndex }"
                                :aria-label="$t('product.showImage', { number: index + 1 })" :aria-current="index === activeImageIndex"
                                @click="activeImageIndex = index">
                                <img :src="image.url" alt="" />
                            </button>
                        </li>
                    </ul>
                    <div class="pd__main">
                        <img v-if="activeImage" :key="activeImage.url" :src="activeImage.url"
                            :alt="`${product.name} - ${selectedColor?.name ?? ''}`" />
                        <span v-else class="pd__no-image">{{ $t('card.noImage') }}</span>
                        <span v-if="hasDiscount" class="pd__badge">{{ $t('product.discount', { percent: discountPercent }) }}</span>
                        <div class="pd__tools">
                            <HeartButton :product-id="product.id" />
                            <button type="button" :aria-label="$t(shared ? 'product.copied' : 'product.share')" @click="share">
                                <Share2 :size="15" />
                            </button>
                        </div>
                    </div>
                </section>

                <section class="pd__info">
                    <p class="pd__meta">{{ product.brand }} · {{ product.category }}</p>
                    <h1>{{ product.name }}</h1>

                    <p v-if="reviews && reviews.count > 0" class="pd__rating">
                        <span class="stars" :style="{ '--r': reviews.average }" role="img"
                            :aria-label="$t('product.stars', { count: reviews.average })" />
                        <b>{{ reviews.average.toFixed(1) }}</b>
                        <a href="#reviews">{{ $t('product.reviews', { count: reviews.count }) }}</a>
                    </p>
                    <p v-else class="pd__rating pd__rating--empty"><a href="#reviews">{{ $t('card.noReviews') }}</a></p>

                    <p class="pd__price">
                        <strong>{{ formatPrice(product.price_piasters) }}</strong>
                        <del v-if="hasDiscount">{{ formatPrice(product.original_price_piasters!) }}</del>
                    </p>

                    <hr />

                    <fieldset v-if="colors.length" class="pd__field">
                        <div class="pd__label">
                            <legend>{{ $t('product.colorway') }}: <b>{{ selectedColor?.name }}</b></legend>
                            <span>{{ $t('product.colorsAvailable', { count: colors.length }) }}</span>
                        </div>
                        <div class="pd__swatches">
                            <button v-for="color in colors" :key="color.id" type="button" :title="color.name"
                                :aria-label="color.name" :aria-pressed="color.id === selectedColorId"
                                :class="{ 'is-active': color.id === selectedColorId, 'is-out': !color.inStock }"
                                :style="color.hex ? { background: color.secondaryHex ? `linear-gradient(135deg, ${color.hex} 50%, ${color.secondaryHex} 50%)` : color.hex } : undefined" @click="selectedColorId = color.id">
                                <img v-if="color.image" :src="color.image" alt="" />
                                <span v-else-if="!color.hex">{{ color.name }}</span>
                            </button>
                        </div>
                    </fieldset>

                    <fieldset class="pd__field">
                        <div class="pd__label">
                            <legend>{{ $t('product.selectSize') }}</legend>
                            <button v-if="product.size_guide.length" type="button" class="pd__link"
                                @click="showSizeGuide = !showSizeGuide">
                                <Ruler :size="12" /> {{ $t('product.sizeGuide') }}
                            </button>
                        </div>
                        <div class="pd__sizes">
                            <button v-for="variant in sizes" :key="variant.id" type="button"
                                :disabled="variant.stock === 0" :aria-pressed="variant.id === selectedVariantId"
                                :class="{ 'is-active': variant.id === selectedVariantId }"
                                @click="selectedVariantId = variant.id">
                                {{ variant.us }}
                                <i v-if="variant.stock > 0 && variant.stock <= 5">{{ $t('product.remaining', { count: variant.stock }) }}</i>
                            </button>
                        </div>
                        <div v-if="showSizeGuide" class="pd__guide">
                            <h3><Ruler :size="18" aria-hidden="true" /> {{ $t('product.guideTitle') }}</h3>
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
                        <div class="pd__qty" role="group" :aria-label="$t('product.quantity')">
                            <button type="button" :aria-label="$t('product.decrease')" :disabled="qty <= 1"
                                @click="changeQty(-1)">
                                <Minus :size="12" />
                            </button>
                            <span>{{ qty }}</span>
                            <button type="button" :aria-label="$t('product.increase')"
                                :disabled="!selectedVariant || qty >= selectedVariant.stock" @click="changeQty(1)">
                                <Plus :size="12" />
                            </button>
                        </div>
                        <button type="button" class="pd__add" :disabled="!selectedVariant || cartForm.processing" @click="addToBag">
                            <ShoppingBag :size="14" />
                            {{ $t('product.add') }} · {{ formatPrice(product.price_piasters * qty) }}
                        </button>
                    </div>
                    <p v-if="cartForm.errors.quantity || cartForm.errors.variant_id" role="alert">{{ cartForm.errors.quantity || cartForm.errors.variant_id }}</p>
                    <p v-if="addedToBag" role="status">{{ $t('product.added') }} <Link href="/cart">{{ $t('card.viewBag') }}</Link></p>

                    <ul v-if="benefits.length" class="pd__perks">
                        <li v-for="benefit in benefits" :key="benefit.id">
                            <component :is="benefitIcons[benefit.icon]" :size="16" :class="`pd__perk-icon--${benefit.icon}`" aria-hidden="true" />
                            <span>{{ benefit.text }}</span>
                        </li>
                    </ul>

                    <details v-if="product.description" class="pd__acc" open>
                        <summary><span>{{ $t('product.description') }}</span>
                            <ChevronDown :size="14" />
                        </summary>
                        <div class="pd__rich" v-html="product.description" />
                    </details>
                    <details v-if="product.details && product.details.replace(/<[^>]*>/g, '').trim()" class="pd__acc">
                        <summary><span>{{ $t('product.details') }}</span>
                            <ChevronDown :size="14" />
                        </summary>
                        <div class="pd__rich" v-html="product.details" />
                    </details>
                </section>
            </div>

            <section v-if="reviews" id="reviews" class="pd__reviews">
                <div class="pd__summary">
                    <div class="pd__score">
                        <strong>{{ reviews.count ? reviews.average.toFixed(1) : '—' }}</strong>
                        <span class="stars stars--lg" :style="{ '--r': reviews.average }" role="img"
                            :aria-label="$t('product.stars', { count: reviews.average })" />
                        <small>{{ reviews.count ? $t('product.basedOn', { count: reviews.count }) : $t('card.noReviews') }}</small>
                    </div>
                    <ul class="pd__bars">
                        <li v-for="row in distributionRows" :key="row.stars">
                            <span>{{ $t('product.starsCount', { count: row.stars }) }}</span>
                            <span class="pd__bar"><i :style="{ width: `${row.percent}%` }" /></span>
                            <span>{{ row.count }}</span>
                        </li>
                    </ul>
                    <div class="pd__write">

                        <button type="button" class="sf-btn sf-btn--dark" :aria-expanded="reviewOpen" aria-controls="review-form" @click="reviewOpen = !reviewOpen">
                            <PenLine :size="13" /> {{ $t('product.write') }}
                        </button>
                        <small>{{ $t('product.guestNote') }}</small>
                    </div>
                </div>

                <form v-if="reviewOpen" id="review-form" class="review-form" @submit.prevent="submitReview">
                    <label>{{ $t('product.name') }}<input v-model="reviewForm.author" required maxlength="100"><span v-if="reviewForm.errors.author" role="alert">{{ reviewForm.errors.author }}</span></label>
                    <label>{{ $t('product.rating') }}<select v-model.number="reviewForm.rating"><option v-for="rating in 5" :key="rating" :value="rating">{{ rating }} / 5</option></select><span v-if="reviewForm.errors.rating" role="alert">{{ reviewForm.errors.rating }}</span></label>
                    <label>{{ $t('product.title') }}<input v-model="reviewForm.title" required maxlength="150"><span v-if="reviewForm.errors.title" role="alert">{{ reviewForm.errors.title }}</span></label>
                    <label>{{ $t('product.review') }}<textarea v-model="reviewForm.body" required maxlength="2000" rows="4" /><span v-if="reviewForm.errors.body" role="alert">{{ reviewForm.errors.body }}</span></label>
                    <button class="sf-btn sf-btn--dark" type="submit" :disabled="reviewForm.processing">{{ $t('product.submit') }}</button>
                </form>

                <header class="pd__feedback-head">
                    <h2>{{ $t('product.feedback', { count: reviews.count }) }}</h2>
                    <span>{{ $t('product.newest') }}</span>
                </header>
                <ul class="pd__list">
                    <li v-for="review in reviews.items" :key="review.id">
                        <div class="pd__review-top">
                            <span class="stars" :style="{ '--r': review.rating }" role="img"
                                :aria-label="$t('product.stars', { count: review.rating })" />
                            <h3>{{ review.title }}</h3>
                            <p>
                                <b>{{ review.author }}</b>
                                <em v-if="review.verified">{{ $t('product.verified') }}</em>
                                · {{ review.created_at_human }}
                            </p>
                        </div>
                        <p class="pd__review-body">{{ review.body }}</p>
                        <button type="button" class="pd__helpful" :disabled="helpfulBusy === review.id" @click="markHelpful(review.id)">
                            <ThumbsUp :size="12" /> {{ $t('product.helpful', { count: review.helpful }) }}
                        </button>
                    </li>
                </ul>
            </section>

            <section v-if="related?.length" class="pd__related">
                <header>
                    <h2>{{ $t('product.related') }}</h2>
                    <Link :href="`/products?category=${encodeURIComponent(product.category_slug)}`" class="pd__related-more">{{ $t('product.viewMore') }} <span aria-hidden="true">{{ $i18n.locale === 'ar' ? '←' : '→' }}</span></Link>
                </header>
                <div class="pd__related-grid">
                    <ProductCard v-for="item in related" :key="item.id" :product="item" />
                </div>
            </section>
        </main>
    </Layout>
</template>

<style scoped>
.review-form { display: grid; gap: 14px; max-width: 620px; margin: 24px 0; }
.review-form label { display: grid; gap: 6px; font-size: 13px; font-weight: 700; }
.review-form input, .review-form select, .review-form textarea { width: 100%; padding: 10px; border: 1px solid var(--color-control-border); background: var(--color-card); }
.review-form label span { color: var(--color-error); }
.review-form button { justify-self: start; }
.pd {
    padding-block: 36px 72px;
}

.pd__crumbs {
    margin-bottom: 30px;
    font-family: var(--sf-font-mono);
    font-size: 11px;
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
    gap: 48px;
    align-items: start;
}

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
    width: 78px;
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

.pd__no-image {
    display: grid;
    width: 100%;
    height: 100%;
    place-items: center;
    color: var(--sf-muted);
    font-size: 14px;
}

.pd__badge {
    position: absolute;
    left: 10px;
    top: 10px;
    padding: 2px 8px;
    background: var(--sf-red);
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-button-text);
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
    background: var(--color-card);
    box-shadow: 0 1px 4px var(--color-product-image-shadow);
    cursor: pointer;
}

.pd__meta {
    margin: 0 0 6px;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--sf-muted);
}
:global(html[dir='rtl']) :is(.pd__crumbs, .pd__meta, .pd__label legend, .pd__label span, .pd__link, .pd__acc summary, .pd__related-more, .pd__bars li, .pd__write small, .pd__score small) { font-family: Arial, sans-serif; letter-spacing: normal; }
:global(html[dir='rtl']) .pd__badge { inset-inline-start: 10px; left: auto; }
:global(html[dir='rtl']) .pd__tools { inset-inline-end: 10px; right: auto; }

h1 {
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: clamp(26px, 2.5vw, 36px);
    font-weight: 700;
    line-height: 1.05;
    letter-spacing: -0.5px;
    text-transform: uppercase;
}

.pd__rating {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 14px 0 0;
    font-size: 12px;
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
    font-size: 28px;
    font-weight: 700;
}

.pd__price del {
    font-size: 12px;
    color: var(--color-product-meta);
}

.pd__price small {
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: var(--sf-muted);
}

hr {
    margin: 24px 0;
    border: 0;
    border-top: 1px solid var(--sf-line);
}

.pd__field {
    margin: 0 0 26px;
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
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
}

.pd__label span {
    font-weight: 400;
    color: var(--sf-muted);
}

legend b {
    color: var(--color-product-description);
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
    font-size: 11px;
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
    width: 56px;
    height: 56px;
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
    padding: 12px 0;
    border: 1px solid var(--color-product-border);
    border-radius: 3px;
    background: var(--color-card);
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.pd__sizes button:hover:not(:disabled) {
    border-color: var(--sf-ink);
}

.pd__sizes button.is-active {
    border-color: var(--sf-ink);
    background: var(--sf-ink);
    color: var(--color-button-text);
}

.pd__sizes button:disabled {
    background: var(--sf-soft);
    color: var(--color-product-disabled);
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
    margin-top: 16px;
    padding: 18px;
    overflow-x: auto;
    border: 1px solid var(--sf-line);
    border-radius: 12px;
    background: var(--color-card);
    box-shadow: 0 8px 24px var(--color-product-panel-shadow);
}

.pd__guide h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 14px; padding-bottom: 14px; border-bottom: 1px solid var(--sf-line); font-size: 14px; font-weight: 700; text-transform: uppercase; }

.pd__guide table {
    width: 100%;
    border-collapse: collapse;
    text-align: center;
    font-size: 11px;
    border: 1px solid var(--sf-line);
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
    border: 1px solid var(--color-product-border);
    border-radius: 3px;
}

.pd__qty button {
    display: grid;
    place-items: center;
    width: 36px;
    height: 48px;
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
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--color-button-text);
    cursor: pointer;
}

.pd__add:hover:not(:disabled) {
    opacity: 0.88;
}

.pd__add:disabled {
    background: var(--color-product-disabled-bg);
    cursor: not-allowed;
}

.pd__perks {
    display: grid;
    gap: 8px;
    margin: 14px 0 18px;
    padding: 12px;
    border: 1px solid var(--sf-line);
    border-radius: 3px;
    background: var(--color-soft-surface);
    list-style: none;
    font-size: 10px;
}

.pd__perks li {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pd__perk-icon--shipping { color: var(--color-product-shipping); }
.pd__perk-icon--return { color: var(--color-product-return); }
.pd__perk-icon--shield { color: var(--color-product-shield); }

.pd__acc {
    margin-bottom: 12px;
    border: 1px solid var(--sf-line);
    border-radius: 3px;
    background: var(--color-card);
    box-shadow: 0 1px 2px var(--color-product-small-shadow);
    overflow: hidden;
}

.pd__acc summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 44px;
    padding: 12px 16px;
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    list-style: none;
    cursor: pointer;
}

.pd__acc summary span { display: inline-flex; align-items: center; gap: 8px; }
.pd__acc summary span::before { content: ''; width: 6px; height: 6px; flex: 0 0 6px; border-radius: 50%; background: var(--sf-ink); }
.pd__acc[open] summary { border-bottom: 1px solid var(--sf-line); }
.pd__acc summary svg { color: var(--sf-muted); flex-shrink: 0; }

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
    padding: 12px 16px 16px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--color-product-description-muted);
    background: var(--color-soft-surface);
}

.pd__bullets {
    padding-inline-start: 28px;
}

.pd__rich :deep(ul), .pd__rich :deep(ol) { margin-block: 0.5em; padding-inline-start: 1.5em; }
.pd__rich :deep(ul) { list-style-type: disc; }
.pd__rich :deep(ol) { list-style-type: decimal; }
.pd__rich :deep(li) { display: list-item; }
.pd__rich :deep(li p) { margin: 0; }

.stars {
    display: inline-block;
    font-size: 12px;
    line-height: 1;
    letter-spacing: 1px;
}

.stars::before {
    content: '★★★★★';
    background: linear-gradient(90deg, var(--sf-yellow) calc(var(--r, 5) / 5 * 100%), var(--color-control-border) 0);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.stars--lg {
    font-size: 15px;
}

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
    background: var(--color-soft-surface);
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
    width: 100%;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pd__bars li {
    display: grid;
    grid-template-columns: minmax(44px, auto) minmax(0, 1fr) 20px;
    align-items: center;
    gap: 10px;
    font-family: var(--sf-font-mono);
    font-size: 8px;
}
:global(html[dir='rtl']) .pd__bars li { font-size: 11px; }

.pd__bar {
    height: 5px;
    border-radius: 3px;
    background: var(--color-border);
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
    border: 1px solid var(--color-product-success-border);
    border-radius: 2px;
    background: var(--color-account-success-bg);
    font-style: normal;
    color: var(--color-product-success-text);
}

.pd__review-body {
    margin: 8px 0;
    font-size: 11px;
    line-height: 1.6;
    color: var(--color-product-description-muted);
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

.pd__related-more { font-size: 12px; font-weight: 700; text-decoration: none; text-transform: uppercase; }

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
    .pd { padding-block: 24px 56px; }
    .pd__grid { gap: 24px; }
    .pd__thumbs button { width: 58px; }
    .pd__swatches button { width: 48px; height: 48px; }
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
