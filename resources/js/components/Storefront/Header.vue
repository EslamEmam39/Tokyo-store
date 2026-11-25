<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Menu, Search, X } from 'lucide-vue-next';

type NavigationItem = { name: string; slug: string };
const page = usePage<{ navigation?: { categories: NavigationItem[]; brands: NavigationItem[] }; cartItems?: { quantity: number }[]; wishlistIds?: number[] }>();
const navigation = computed(() => page.props.navigation ?? { categories: [], brands: [] });
const menuOpen = ref(false);
const searchOpen = ref(false);
const query = ref('');
const cartCount = computed(() => (page.props.cartItems ?? []).reduce((total, item) => total + item.quantity, 0));
const wishlistCount = computed(() => (page.props.wishlistIds ?? []).length);
function openCart() { window.dispatchEvent(new Event('cart:open')); }

function search() {
    const value = query.value.trim();
    router.get('/products', value ? { search: value } : {});
    searchOpen.value = false;
    menuOpen.value = false;
}
</script>

<template>
    <header class="site-header">
        <div class="site-header__announcement">WELCOME TO TOKYO BRAND SHOES</div>
        <div class="site-header__main storefront-container">
            <Link class="site-header__brand" href="/" aria-label="Tokyo Brand Shoes home" @click="menuOpen = false">
                <span class="site-header__logo" aria-hidden="true">
                    <img src="/images/storefront/logo.svg" alt="">
                    <img class="site-header__logo-border" src="/images/storefront/logo-border.svg" alt="">
                    <img class="site-header__logo-mark" src="/images/storefront/logo-mark.svg" alt="">
                </span>
                <span class="site-header__brand-name">TOKYO<span>BRAND SHOES</span></span>
            </Link>
            <nav id="header-navigation" class="site-header__navigation" :class="{ 'is-open': menuOpen }" aria-label="Main navigation" @keydown.esc="menuOpen = false">
                <Link href="/products" @click="menuOpen = false">ALL PRODUCTS</Link>
                <Link href="/#new-arrivals" @click="menuOpen = false">NEW IN</Link>
                <details v-if="navigation.categories.length" class="site-header__dropdown">
                    <summary>CATEGORIES</summary>
                    <ul>
                        <li v-for="category in navigation.categories" :key="category.slug"><Link :href="`/products?category=${encodeURIComponent(category.slug)}`" @click="menuOpen = false">{{ category.name }}</Link></li>
                    </ul>
                </details>
                <details v-if="navigation.brands.length" class="site-header__dropdown">
                    <summary>BRANDS</summary>
                    <ul>
                        <li v-for="brand in navigation.brands" :key="brand.slug"><Link :href="`/products?brand=${encodeURIComponent(brand.slug)}`" @click="menuOpen = false">{{ brand.name }}</Link></li>
                    </ul>
                </details>
                <Link href="/products?sale=1" class="site-header__sale" @click="menuOpen = false">SALE</Link>
            </nav>
            <div class="site-header__actions" aria-label="Store tools">
                <button type="button" aria-label="Search products" :aria-expanded="searchOpen" aria-controls="header-search" @click="searchOpen = !searchOpen"><Search :size="20" /></button>
                <button type="button" disabled aria-label="Account coming soon"><img src="/images/storefront/account.svg" alt=""></button>
                <Link href="/wishlist" class="site-header__wishlist" :aria-label="`Wishlist, ${wishlistCount} items`"><img src="/images/storefront/wishlist.svg" alt=""><span v-if="wishlistCount" class="site-header__count">{{ wishlistCount }}</span></Link>
                <button type="button" class="site-header__bag" :aria-label="`Shopping cart, ${cartCount} items`" @click="openCart"><img src="/images/storefront/bag.svg" alt=""><span v-if="cartCount" class="site-header__count">{{ cartCount }}</span></button>
                <button type="button" class="site-header__menu-toggle" :aria-label="menuOpen ? 'Close menu' : 'Open menu'" :aria-expanded="menuOpen" aria-controls="header-navigation" @click="menuOpen = !menuOpen"><X v-if="menuOpen" :size="22" /><Menu v-else :size="22" /></button>
            </div>
        </div>
        <form v-if="searchOpen" id="header-search" class="site-header__search storefront-container" role="search" @submit.prevent="search" @keydown.esc="searchOpen = false">
            <label for="header-search-input" class="site-header__search-label">Search products</label>
            <input id="header-search-input" v-model="query" type="search" maxlength="100" placeholder="Search products">
            <button type="submit">Search</button>
        </form>
    </header>
</template>
