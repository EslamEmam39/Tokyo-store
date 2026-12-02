<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import SocialIcon from '@/components/Storefront/SocialIcon.vue';
import type { StoreSettings } from '@/types/storeSettings';

const page = usePage<{ storeSettings: StoreSettings }>();
const platforms = ['instagram', 'facebook', 'tiktok', 'youtube', 'x'];

const columns: { title: string; links: { label: string; href?: string }[] }[] = [
    { title: 'footer.shop', links: [
        { label: 'footer.all', href: '/products' },
        { label: 'footer.newIn', href: '/#new-arrivals' },
        { label: 'footer.best', href: '/#best-sellers' },
        { label: 'footer.categories', href: '/#shop-by-category' },
    ] },
    { title: 'footer.care', links: [
        { label: 'footer.contact' }, { label: 'footer.shipping' }, { label: 'footer.returns' },
        { label: 'footer.size' }, { label: 'footer.track' }, { label: 'footer.faq' },
    ] },
    { title: 'footer.company', links: [
        { label: 'footer.about' }, { label: 'footer.stores' }, { label: 'footer.careers' },
        { label: 'footer.sustainability' }, { label: 'footer.press' },
    ] },
    { title: 'footer.help', links: [
        { label: 'footer.helpFaq' }, { label: 'footer.payment' }, { label: 'footer.gift' },
    ] },
];
const year = new Date().getFullYear();
</script>

<template>
    <footer class="footer">
        <div class="storefront-container footer__top">
            <div class="footer__brand">
                <Link href="/" class="footer__logo" :aria-label="page.props.storeSettings.name">
                    <img :src="page.props.storeSettings.logo_url ?? '/images/storefront/logo-mark.svg'" alt="" width="36" height="36" />
                    <span><strong>{{ page.props.storeSettings.name }}</strong><small>{{ page.props.storeSettings.tagline }}</small></span>
                </Link>
                <p>{{ page.props.storeSettings.footer_description || $t('footer.slogan') }}</p>
                <p v-if="page.props.storeSettings.email"><a :href="`mailto:${page.props.storeSettings.email}`">{{ page.props.storeSettings.email }}</a></p>
                <p v-if="page.props.storeSettings.phone"><a :href="`tel:${page.props.storeSettings.phone}`">{{ page.props.storeSettings.phone }}</a></p>
                <ul class="footer__social"><li v-for="social in page.props.storeSettings.social_links" :key="social.platform"><a v-if="platforms.includes(social.platform)" :href="social.url" :aria-label="social.platform" target="_blank" rel="noopener noreferrer"><SocialIcon :platform="social.platform" :size="15" /></a></li><li v-if="page.props.storeSettings.whatsapp"><a :href="`https://wa.me/${page.props.storeSettings.whatsapp.replace(/\D/g, '')}`" aria-label="WhatsApp" target="_blank" rel="noopener noreferrer"><SocialIcon platform="whatsapp" :size="15" /></a></li></ul>
            </div>

            <nav v-for="column in columns" :key="column.title" class="footer__col" :aria-label="$t(column.title)">
                <h3>{{ $t(column.title) }}</h3>
                <ul>
                    <li v-for="link in column.links" :key="link.label">
                        <Link v-if="link.href" :href="link.href">{{ $t(link.label) }}</Link>
                        <span v-else class="footer__unavailable">{{ $t(link.label) }} <small>{{ $t('footer.soon') }}</small></span>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="storefront-container footer__bottom">
            <p>© {{ year }} {{ page.props.storeSettings.name }} {{ page.props.storeSettings.tagline }}</p>
        </div>
    </footer>
</template>

<style scoped>
.footer { background: var(--color-footer-bg); color: var(--color-footer-text); }
.footer__top {
    display: grid;
    grid-template-columns: 1.6fr repeat(4, 1fr);
    gap: 32px;
    padding-block: 64px 56px;
}
.footer__logo { display: inline-flex; align-items: center; gap: 10px; color: var(--color-footer-heading); text-decoration: none; }
.footer__logo span { display: flex; flex-direction: column; line-height: 1.1; }
.footer__logo strong { font-family: var(--sf-font-display); font-size: 14px; font-weight: 900; }
.footer__logo small { font-family: var(--sf-font-mono); font-size: 7px; letter-spacing: 2px; text-transform: uppercase; color: var(--color-footer-icon); }
.footer__brand p { max-width: 230px; margin: 18px 0 16px; font-size: 12px; line-height: 1.65; }
.footer__social { display: flex; gap: 8px; margin: 0; padding: 0; list-style: none; }
.footer__social a {
    display: grid;
    place-items: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--color-footer-icon-bg);
    font-size: 9px;
    font-weight: 700;
    color: var(--color-footer-icon);
    text-decoration: none;
}
.footer__social a:hover { color: var(--color-footer-heading); }
h3 { margin: 0 0 18px; font-family: var(--sf-font-mono); font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--color-footer-heading); }
:global(html[dir='rtl']) h3 { font-family: Arial, sans-serif; letter-spacing: normal; }
.footer__col ul { display: flex; flex-direction: column; gap: 9px; margin: 0; padding: 0; list-style: none; }
.footer__col a, .footer__unavailable { font-size: 12px; color: var(--color-footer-text); text-decoration: none; }
.footer__unavailable { color: var(--color-subtle-text); }
.footer__unavailable small { margin-inline-start: 3px; font-size: 9px; color: var(--color-placeholder-text); }
.footer__col a:hover { color: var(--color-footer-heading); }
.footer a:focus-visible { outline: 2px solid var(--sf-yellow); outline-offset: 2px; }
.footer__bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-block: 20px 28px;
    border-top: 1px solid var(--color-footer-divider);
}
.footer__bottom > p { margin: 0; font-size: 10px; color: var(--color-footer-subtle); }
.footer__pay { display: flex; align-items: center; gap: 10px; }
.footer__pay-label { font-family: var(--sf-font-mono); font-size: 8px; letter-spacing: 0.6px; text-transform: uppercase; color: var(--color-footer-subtle); }
.footer__pay ul { display: flex; gap: 6px; margin: 0; padding: 0; list-style: none; }
.footer__pay li { padding: 3px 7px; border: 1px solid var(--color-footer-payment-border); border-radius: 3px; background: var(--color-footer-payment-bg); font-size: 8px; font-weight: 700; color: var(--color-footer-payment-text); }
@media (max-width: 900px) {
    .footer__top { grid-template-columns: repeat(2, 1fr); }
    .footer__brand { grid-column: 1 / -1; }
}
@media (max-width: 600px) {
    .footer__top { gap: 32px 20px; padding-block: 48px 40px; }
    .footer__bottom, .footer__pay { flex-direction: column; align-items: flex-start; }
}
</style>
