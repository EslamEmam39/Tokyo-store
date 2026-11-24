<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

// TODO: replace the hrefs with your real routes.
const columns = [
    { title: 'Shop', links: ['New In', 'Men', 'Women', 'Kids', 'Brands', 'Accessories', 'Sale'] },
    { title: 'Customer care', links: ['Contact Us', 'Shipping & Delivery', 'Returns & Exchanges', 'Size Guide', 'Track Order', 'FAQ'] },
    { title: 'Company', links: ['About Us', 'Our Stores', 'Careers', 'Sustainability', 'Press'] },
    { title: 'Help', links: ['Help & FAQ', 'Payment Options', 'Gift Cards'] },
];
const socials = [
    { label: 'Instagram', text: 'IG' },
    { label: 'Facebook', text: 'f' },
    { label: 'TikTok', text: 'TK' },
    { label: 'YouTube', text: 'YT' },
];
const payments = ['VISA', 'MasterCard', 'PayPal', 'Apple Pay', 'Afterpay'];
const year = new Date().getFullYear();
</script>

<template>
    <footer class="footer">
        <div class="storefront-container footer__top">
            <div class="footer__brand">
                <Link href="/" class="footer__logo" aria-label="Tokyo Brand Shoes">
                    <img src="/images/storefront/logo-mark.svg" alt="" width="36" height="36" />
                    <span><strong>TOKYO</strong><small>Brand shoes</small></span>
                </Link>
                <p>Step up your style. Own every step. We engineer and curate premium sneakers for culture, court, and street.</p>
                <ul class="footer__social">
                    <li v-for="social in socials" :key="social.label">
                        <a href="#" :aria-label="social.label">{{ social.text }}</a>
                    </li>
                </ul>
            </div>

            <nav v-for="column in columns" :key="column.title" class="footer__col" :aria-label="column.title">
                <h3>{{ column.title }}</h3>
                <ul>
                    <li v-for="link in column.links" :key="link">
                        <Link href="#">{{ link }}</Link>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="storefront-container footer__bottom">
            <p>© {{ year }} Step Up Footwear. All rights reserved.</p>
            <div class="footer__pay">
                <span class="footer__pay-label">Accepted payments:</span>
                <ul>
                    <li v-for="payment in payments" :key="payment">{{ payment }}</li>
                </ul>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.footer { background: var(--sf-dark-2); color: #a8a8a8; }
.footer__top {
    display: grid;
    grid-template-columns: 1.6fr repeat(4, 1fr);
    gap: 32px;
    padding-block: 36px 40px;
}
.footer__logo { display: inline-flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; }
.footer__logo span { display: flex; flex-direction: column; line-height: 1.1; }
.footer__logo strong { font-family: var(--sf-font-display); font-size: 14px; font-weight: 900; }
.footer__logo small { font-family: var(--sf-font-mono); font-size: 7px; letter-spacing: 2px; text-transform: uppercase; color: #8c8c8c; }
.footer__brand p { max-width: 230px; margin: 14px 0 16px; font-size: 11px; line-height: 1.6; }
.footer__social { display: flex; gap: 8px; margin: 0; padding: 0; list-style: none; }
.footer__social a {
    display: grid;
    place-items: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #1c1c1c;
    font-size: 9px;
    font-weight: 700;
    color: #8c8c8c;
    text-decoration: none;
}
.footer__social a:hover { color: #fff; }
h3 { margin: 0 0 14px; font-family: var(--sf-font-mono); font-size: 9px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #fff; }
.footer__col ul { display: flex; flex-direction: column; gap: 9px; margin: 0; padding: 0; list-style: none; }
.footer__col a { font-size: 11px; color: #a8a8a8; text-decoration: none; }
.footer__col a:hover { color: #fff; }
.footer a:focus-visible { outline: 2px solid var(--sf-yellow); outline-offset: 2px; }
.footer__bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-block: 20px 28px;
    border-top: 1px solid #262626;
}
.footer__bottom > p { margin: 0; font-size: 10px; color: #6f6f6f; }
.footer__pay { display: flex; align-items: center; gap: 10px; }
.footer__pay-label { font-family: var(--sf-font-mono); font-size: 8px; letter-spacing: 0.6px; text-transform: uppercase; color: #6f6f6f; }
.footer__pay ul { display: flex; gap: 6px; margin: 0; padding: 0; list-style: none; }
.footer__pay li { padding: 3px 7px; border: 1px solid #333; border-radius: 3px; background: #111; font-size: 8px; font-weight: 700; color: #ddd; }
@media (max-width: 900px) {
    .footer__top { grid-template-columns: repeat(2, 1fr); }
    .footer__brand { grid-column: 1 / -1; }
}
@media (max-width: 600px) {
    .footer__bottom, .footer__pay { flex-direction: column; align-items: flex-start; }
}
</style>
