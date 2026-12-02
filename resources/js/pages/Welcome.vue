<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NewArrivals from '@/components/Home/NewArrivals.vue';
import Benefits from '@/components/Home/Benefits.vue';
import BestSellers from '@/components/Home/BestSellers.vue';
import CustomerProof, { type ProofItem } from '@/components/Home/CustomerProof.vue';
import HeroSection from '@/components/Home/HeroSection.vue';
import Newsletter from '@/components/Home/Newsletter.vue';
import PromoBanners from '@/components/Home/PromoBanners.vue';
import ShopByCategory, { type CategoryTile } from '@/components/Home/ShopByCategory.vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import type { StorefrontProduct } from '@/types/catalog';

defineProps<{
    newArrivals: StorefrontProduct[];
    newArrivalsByCategory: { slug: string; name: string; products: StorefrontProduct[] }[];
    bestSellers: StorefrontProduct[];
    categories: CategoryTile[];
    customerProofs: ProofItem[];
}>();
</script>

<template>

    <Head :title="$t('pageTitles.home')" />
    <Layout>
        <HeroSection />
        <Benefits />
        <BestSellers :products="bestSellers" />
        <ShopByCategory v-if="categories.length" :categories="categories" />

        <NewArrivals :products="newArrivals" :categories="newArrivalsByCategory" />

        <CustomerProof :items="customerProofs" />
        <PromoBanners />
        <Newsletter />

    </Layout>
</template>
