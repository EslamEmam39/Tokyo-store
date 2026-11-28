<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Menu, Search, X } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';

type NavigationItem = { name: string; slug: string };
const page = usePage<{ auth?: { user?: { id: number } | null }; navigation?: { categories: NavigationItem[]; brands: NavigationItem[] }; cartItems?: { quantity: number }[]; wishlistIds?: number[] }>();
const { locale, t } = useI18n({ useScope: 'global' });
const changingLanguage = ref(false);
const navigation = computed(() => page.props.navigation ?? { categories: [], brands: [] });
const menuOpen = ref(false);
const searchOpen = ref(false);
const query = ref('');
const cartCount = computed(() => (page.props.cartItems ?? []).reduce((total, item) => total + item.quantity, 0));
const wishlistCount = computed(() => (page.props.wishlistIds ?? []).length);
function openCart() { window.dispatchEvent(new Event('cart:open')); }
function changeLanguage() {
    router.post('/locale', { locale: locale.value === 'ar' ? 'en' : 'ar' }, { preserveScroll: true, onStart: () => { changingLanguage.value = true; }, onFinish: () => { changingLanguage.value = false; } });
}

function search() {
    const value = query.value.trim();
    router.get('/products', value ? { search: value } : {});
    searchOpen.value = false;
    menuOpen.value = false;
}
</script>

<template>
    <header class="site-header">
        <div class="site-header__announcement">{{ t('header.welcome') }}</div>
        <div class="site-header__main storefront-container">
            <Link class="site-header__brand" href="/" :aria-label="t('header.home')" @click="menuOpen = false">
                <span class="site-header__logo" aria-hidden="true">
                    <img src="/images/storefront/logo.svg" alt="">
                    <img class="site-header__logo-border" src="/images/storefront/logo-border.svg" alt="">
                    <img class="site-header__logo-mark" src="/images/storefront/logo-mark.svg" alt="">
                </span>
                <span class="site-header__brand-name">TOKYO<span>BRAND SHOES</span></span>
            </Link>
            <nav id="header-navigation" class="site-header__navigation" :class="{ 'is-open': menuOpen }" :aria-label="t('header.navigation')" @keydown.esc="menuOpen = false">
                <Link href="/products" @click="menuOpen = false">{{ t('header.all') }}</Link>
                <Link href="/#new-arrivals" @click="menuOpen = false">{{ t('header.newIn') }}</Link>
                <details v-if="navigation.categories.length" class="site-header__dropdown">
                    <summary>{{ t('header.categories') }}</summary>
                    <ul>
                        <li v-for="category in navigation.categories" :key="category.slug"><Link :href="`/products?category=${encodeURIComponent(category.slug)}`" @click="menuOpen = false">{{ category.name }}</Link></li>
                    </ul>
                </details>
                <details v-if="navigation.brands.length" class="site-header__dropdown">
                    <summary>{{ t('header.brands') }}</summary>
                    <ul>
                        <li v-for="brand in navigation.brands" :key="brand.slug"><Link :href="`/products?brand=${encodeURIComponent(brand.slug)}`" @click="menuOpen = false">{{ brand.name }}</Link></li>
                    </ul>
                </details>
                <Link href="/products?sale=1" class="site-header__sale" @click="menuOpen = false">{{ t('header.sale') }}</Link>
            </nav>
            <div class="site-header__actions" :aria-label="t('header.tools')">
                <button type="button" class="site-header__language" :aria-label="t('language.switch')" :disabled="changingLanguage" @click="changeLanguage">{{ t('language.option') }}</button>
                <button type="button" :aria-label="t('header.search')" :aria-expanded="searchOpen" aria-controls="header-search" @click="searchOpen = !searchOpen"><Search :size="20" /></button>
                <details v-if="page.props.auth?.user" class="site-header__dropdown"><summary :aria-label="t('header.account')"><img src="/images/storefront/account.svg" alt=""></summary><ul><li><button type="button" @click="router.post('/logout')">{{ t('account.logout') }}</button></li></ul></details>
                <Link v-else href="/login" :aria-label="t('account.signInLink')"><img src="/images/storefront/account.svg" alt=""></Link>
                <Link href="/wishlist" class="site-header__wishlist" :aria-label="t('header.wishlist', { count: wishlistCount })"><img src="/images/storefront/wishlist.svg" alt=""><span v-if="wishlistCount" class="site-header__count">{{ wishlistCount }}</span></Link>
                <button type="button" class="site-header__bag" :aria-label="t('header.cart', { count: cartCount })" @click="openCart"><img src="/images/storefront/bag.svg" alt=""><span v-if="cartCount" class="site-header__count">{{ cartCount }}</span></button>
                <button type="button" class="site-header__menu-toggle" :aria-label="t(menuOpen ? 'header.closeMenu' : 'header.openMenu')" :aria-expanded="menuOpen" aria-controls="header-navigation" @click="menuOpen = !menuOpen"><X v-if="menuOpen" :size="22" /><Menu v-else :size="22" /></button>
            </div>
        </div>
        <form v-if="searchOpen" id="header-search" class="site-header__search storefront-container" role="search" @submit.prevent="search" @keydown.esc="searchOpen = false">
            <label for="header-search-input" class="site-header__search-label">{{ t('header.search') }}</label>
            <input id="header-search-input" v-model="query" type="search" maxlength="100" :placeholder="t('header.search')">
            <button type="submit">{{ t('header.searchButton') }}</button>
        </form>
    </header>
</template>
