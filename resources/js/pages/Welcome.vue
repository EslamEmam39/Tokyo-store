<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ProductCard from '@/components/Catalog/ProductCard.vue';
import Benefits from '@/components/Home/Benefits.vue';
import CustomerProof, { type ProofItem } from '@/components/Home/CustomerProof.vue';
import BestSellers from '@/components/Home/BestSellers.vue';
import HeroSection from '@/components/Home/HeroSection.vue';
import Newsletter from '@/components/Home/Newsletter.vue';
import PromoBanners from '@/components/Home/PromoBanners.vue';
import ShopByCategory, { type CategoryTile } from '@/components/Home/ShopByCategory.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

const props = defineProps<{
    newArrivals: StorefrontProduct[];
    bestSellers: StorefrontProduct[];
    categories?: CategoryTile[]; // optional: send from the controller (name, href, image_url)
}>();

// Fallback tiles until categories come from the backend.
const tiles = computed<CategoryTile[]>(
    () =>
        props.categories ?? [
            { name: 'Men', href: '/products?category=men', note: 'Everyday icons & latest silhouettes' },
            { name: 'Accessories', href: '/products?category=accessories', note: 'Bags, socks & more' },
            { name: 'Sales', href: '/products?category=sales', note: 'Limited-time offers' },
            { name: 'Running', href: '/products?category=running', note: 'Built for speed & comfort' },
            { name: 'Casual', href: '/products?category=casual', note: 'Daily wear, everywhere' },
        ],
);

/* New arrivals tabs: ALL + the categories found in the list */
const activeTab = ref('All');
const tabs = computed(() => ['All', ...new Set(props.newArrivals.map((p) => p.category))]);
// Real customer chat screenshots -> put the images in public/images/home/proof/
const proofs: ProofItem[] = [
    { image: '/images/home/proof/chat-1.webp', alt: 'Facebook chat from a customer', platform: 'Verified purchase', theme: 'light' },
    { image: '/images/home/proof/chat-2.webp', alt: 'Messenger chat from a customer', platform: 'Verified purchase', theme: 'light' },
    { image: '/images/home/proof/chat-3.webp', alt: 'Instagram chat from a customer', platform: 'Verified purchase', theme: 'light' },
    { image: '/images/home/proof/chat-4.webp', alt: 'WhatsApp chat from a customer', platform: 'WhatsApp order', theme: 'dark' },
    { image: '/images/home/proof/chat-5.webp', alt: 'Instagram chat from a customer', platform: 'Instagram verified', theme: 'dark' },
    { image: '/images/home/proof/chat-6.webp', alt: 'WhatsApp chat from a customer', platform: 'WhatsApp order', theme: 'dark' },
];

const visibleArrivals = computed(() =>
    activeTab.value === 'All' ? props.newArrivals : props.newArrivals.filter((p) => p.category === activeTab.value),
);
</script>

<template>

    <Head title="Home" />
    <Layout>
        <HeroSection />
        <Benefits />
        <BestSellers :products="bestSellers" />
        <ShopByCategory :categories="tiles" />

        <section id="new-arrivals" class="arrivals storefront-container">
            <header class="arrivals__head">
                <div>
                    <p class="sf-eyebrow">Fresh drops &amp; latest silhouettes</p>
                    <h2 class="sf-title">New arrivals</h2>
                </div>
                <div class="arrivals__tools">
                    <div class="arrivals__tabs" role="tablist" aria-label="Filter new arrivals">
                        <button v-for="tab in tabs" :key="tab" type="button" role="tab"
                            :aria-selected="tab === activeTab" :class="{ 'is-active': tab === activeTab }"
                            @click="activeTab = tab">
                            {{ tab }}
                        </button>
                    </div>
                    <Link href="/products" class="arrivals__all">View all
                        <ArrowRight :size="13" />
                    </Link>
                </div>
            </header>

            <div v-if="visibleArrivals.length" class="product-grid">
                <ProductCard v-for="product in visibleArrivals" :key="product.id" :product="product" />
            </div>
            <p v-else class="store-muted">New arrivals are coming soon.</p>
        </section>

        <CustomerProof :items="proofs" />

        <PromoBanners />
        <Newsletter />
    </Layout>
</template>

<style scoped>
.arrivals {
    padding-block: 64px 80px;
}

.arrivals__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 28px;
}

.arrivals__tools {
    display: flex;
    align-items: center;
    gap: 16px;
}

.arrivals__tabs {
    display: flex;
    gap: 4px;
}

.arrivals__tabs button {
    padding: 5px 9px;
    border: 0;
    background: none;
    font-family: var(--sf-font-mono);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--sf-muted);
    cursor: pointer;
}

.arrivals__tabs button.is-active {
    background: var(--sf-ink);
    color: #fff;
}

.arrivals__tabs button:focus-visible {
    outline: 2px solid var(--sf-ink);
    outline-offset: 2px;
}

.arrivals__all {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--sf-ink);
    text-decoration: none;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 38px 24px;
}

@media (max-width: 700px) {
    .arrivals {
        padding-block: 48px 56px;
    }

    .arrivals__head {
        flex-direction: column;
        align-items: flex-start;
    }

    .arrivals__tools {
        flex-wrap: wrap;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px 12px;
    }
}
</style>
