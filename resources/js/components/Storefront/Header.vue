<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Menu, Search, X, Truck, Tag, Info, CircleHelp, Package, Copy, Check } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import type { StoreSettings } from '@/types/storeSettings';

type NavigationItem = { name: string; slug: string };
type StoreTheme = { active_theme: string; promo_text: string | null; promo_code: string | null };
const page = usePage<{ storeSettings: StoreSettings; storeTheme?: StoreTheme; auth?: { user?: { id: number } | null }; navigation?: { categories: NavigationItem[]; brands: NavigationItem[] }; cartItems?: { quantity: number }[]; wishlistIds?: number[] }>();
const { locale, t } = useI18n({ useScope: 'global' });
const announcementIcons = { truck: Truck, tag: Tag, info: Info, help: CircleHelp, package: Package } as const;
const copiedAnnouncement = ref<number | null>(null);
const copyStatus = ref('');
const announcements = computed(() => {
    const theme = page.props.storeTheme;
    const items = page.props.storeSettings.announcements;
    if (theme?.active_theme !== 'black-friday' || (!theme.promo_text && !theme.promo_code)) return items;
    return [{ id: -1, text: theme.promo_text ?? '', icon: 'tag', url: null, copy_code: theme.promo_code }, ...items];
});
let copyTimer: ReturnType<typeof setTimeout> | undefined;
async function copyAnnouncement(id: number, code: string) {
    if (copyTimer) clearTimeout(copyTimer);
    copiedAnnouncement.value = null;
    try {
        if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
        await navigator.clipboard.writeText(code);
        copiedAnnouncement.value = id;
        copyStatus.value = t('announcementCode.copied');
        copyTimer = setTimeout(() => { copiedAnnouncement.value = null; copyStatus.value = ''; }, 2500);
    } catch {
        copyStatus.value = t('announcementCode.failed');
    }
}
onBeforeUnmount(() => { if (copyTimer) clearTimeout(copyTimer); });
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
        <div v-if="announcements.length" class="site-header__announcement">
            <div class="site-header__announcement-viewport storefront-container">
                <div class="site-header__announcement-track" :class="{ 'has-multiple': announcements.length > 1 }">
                    <ul v-for="copy in 2" :key="copy" class="site-header__announcement-list" :class="{ 'site-header__announcement-copy': copy === 2 }" :aria-hidden="copy === 2 ? 'true' : undefined">
                        <li v-for="item in announcements" :key="item.id">
                            <a v-if="item.url" :href="item.url" :tabindex="copy === 2 ? -1 : undefined"><component :is="announcementIcons[item.icon as keyof typeof announcementIcons]" v-if="item.icon && item.icon in announcementIcons" :size="14" aria-hidden="true" />{{ item.text }}</a>
                            <span v-else><component :is="announcementIcons[item.icon as keyof typeof announcementIcons]" v-if="item.icon && item.icon in announcementIcons" :size="14" aria-hidden="true" />{{ item.text }}</span>
                            <button v-if="item.copy_code" type="button" class="site-header__copy-code" :tabindex="copy === 2 ? -1 : undefined" :aria-label="t('announcementCode.copy', { code: item.copy_code })" @click="copyAnnouncement(item.id, item.copy_code)"><span>{{ t('announcementCode.label') }}: {{ item.copy_code }}</span><Check v-if="copiedAnnouncement === item.id" :size="13" class="site-header__copy-success" aria-hidden="true" /><Copy v-else :size="13" aria-hidden="true" /></button>
                        </li>
                    </ul>
                </div>
            </div>
            <p v-if="copyStatus" class="site-header__copy-status" role="status">{{ copyStatus }}</p>
        </div>
        <div class="site-header__main storefront-container">
            <Link class="site-header__brand" href="/" :aria-label="page.props.storeSettings.name" @click="menuOpen = false">
                <span class="site-header__logo" aria-hidden="true">
                    <img v-if="page.props.storeSettings.logo_url" :src="page.props.storeSettings.logo_url" alt="">
                    <template v-else><img src="/images/storefront/logo.svg" alt=""><img class="site-header__logo-border" src="/images/storefront/logo-border.svg" alt=""><img class="site-header__logo-mark" src="/images/storefront/logo-mark.svg" alt=""></template>
                </span>
                <span class="site-header__brand-name">{{ page.props.storeSettings.name }}<span>{{ page.props.storeSettings.tagline }}</span></span>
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
                <Link v-if="page.props.auth?.user" href="/account" :aria-label="t('profile.title')"><img src="/images/storefront/account.svg" alt=""></Link>
                <Link v-else href="/account/access" :aria-label="t('account.signInLink')"><img src="/images/storefront/account.svg" alt=""></Link>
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
