<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { StoreSettings } from '@/types/storeSettings';
defineProps<{ title: string; eyebrow: string; description: string; loginHeader?: boolean }>();
const { t } = useI18n();
const page = usePage<{ storeSettings: StoreSettings }>();
</script>

<template>

    <Head :title="title" />
    <Head v-if="page.props.storeSettings.favicon_url"><link rel="icon" :href="page.props.storeSettings.favicon_url" /></Head>
    <main class="auth-page">
        <header class="auth-header">
            <Link v-if="loginHeader" href="/" class="flex items-center gap-3 text-white no-underline"
                :aria-label="page.props.storeSettings.name">
                <span class="relative grid size-10 shrink-0 place-items-center" aria-hidden="true">
                    <img v-if="page.props.storeSettings.logo_url" :src="page.props.storeSettings.logo_url" alt="" class="absolute inset-0 size-full object-contain">
                    <template v-else><img src="/images/storefront/logo.svg" alt="" class="absolute inset-0 size-full"><img src="/images/storefront/logo-mark.svg" alt="" class="relative w-6"></template></span>
                <span class="flex flex-col leading-none"><strong
                        class="text-[16px] font-extrabold tracking-tight">{{ page.props.storeSettings.name }}</strong><span
                        class="mt-1 text-[8px] font-semibold tracking-[0.22em] text-neutral-400">{{ page.props.storeSettings.tagline }}</span></span>
            </Link>
            <Link v-else href="/" class="auth-brand" :aria-label="page.props.storeSettings.name">
                <img
                    :src="page.props.storeSettings.logo_url ?? '/images/storefront/logo-mark.svg'" alt=""><span>{{ page.props.storeSettings.name }} <small>{{ page.props.storeSettings.tagline }}</small></span></Link>
            <Link href="/" class="auth-guest">{{ t('resetPage.guest') }} <span aria-hidden="true">→</span></Link>
        </header>
        <div :class="loginHeader ? 'flex flex-1 items-center justify-center p-4 sm:p-6 lg:p-12' : 'contents'">
            <section class="auth-card" :class="{ '!my-0 !w-full max-w-5xl': loginHeader }">
                <div class="auth-photo relative overflow-hidden" aria-hidden="true"><img src="/images/auth/sneakers.png" alt="" class="absolute inset-0 h-full w-full object-cover"><div class="absolute inset-0 bg-black/15"></div></div>
                <div class="auth-content">
                    <p class="auth-eyebrow" :class="{ 'mb-1! font-mono uppercase tracking-widest': loginHeader }">{{ eyebrow }}</p>
                    <h1 :class="{ 'tracking-tight': loginHeader }">{{ title }}</h1>
                    <p class="auth-description" :class="{ 'mt-1! mb-6! text-xs!': loginHeader }">{{ description }}</p>
                    <slot />
                </div>
            </section>
        </div>
        <footer class="auth-footer">© {{ new Date().getFullYear() }} {{ page.props.storeSettings.name }} {{ page.props.storeSettings.tagline }}</footer>
    </main>
</template>

<style>
.auth-page {
    min-height: 100vh;
    background: #080808;
    color: #fff;
    display: flex;
    flex-direction: column;
}

.auth-header {
    min-height: 72px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 2.5%;
    border-bottom: 1px solid #222;
}

.auth-brand {
    display: flex;
    align-items: center;
    gap: 11px;
    color: inherit;
    text-decoration: none;
    font-size: 16px;
    font-weight: 800;
    line-height: 1;
}

.auth-brand img {
    width: 40px;
    height: 40px;
}

.auth-brand small {
    display: block;
    margin-top: 5px;
    color: #aaa;
    font-size: 8px;
    letter-spacing: .22em;
}

.auth-guest {
    border: 1px solid #303030;
    border-radius: 4px;
    padding: 10px 13px;
    color: #ccc;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
}

.auth-card {
    display: grid;
    grid-template-columns: 42% 58%;
    width: min(1018px, calc(100% - 32px));
    min-height: 520px;
    margin: auto;
    overflow: hidden;
    border: 1px solid #262626;
    border-radius: 8px;
    background: #151515;
}

.auth-content {
    padding: 48px;
    align-self: center;
}

.auth-eyebrow {
    margin: 0 0 14px;
    color: #e6bbb3;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .12em;
}

.auth-content h1 {
    margin: 0;
    font-size: clamp(25px, 3vw, 32px);
    line-height: 1.1;
    font-weight: 800;
    text-transform: uppercase;
}

.auth-description {
    margin: 10px 0 30px;
    color: #aaa;
    font-size: 13px;
}

.auth-content label {
    display: block;
    margin: 17px 0 8px;
    font-size: 12px;
    font-weight: 700;
}

.auth-content input:not([type=checkbox]) {
    width: 100%;
    height: 44px;
    border: 1px solid #303030;
    border-radius: 3px;
    padding: 0 14px;
    background: #090909;
    color: #fff;
}

.auth-content input:focus {
    outline: 1px solid #aaa;
}

.auth-content a {
    color: #ddd;
    text-decoration: underline;
}

.auth-label-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
}

.auth-label-row a {
    font-size: 11px;
}

.auth-field {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 12px;
    border: 1px solid #303030;
    border-radius: 3px;
    color: #888;
    background: #090909;
}

.auth-field:focus-within {
    border-color: #aaa;
}

.auth-content .auth-field input:not([type=checkbox]) {
    border: 0;
    padding: 0;
    background: transparent;
    outline: 0;
}

.auth-field button {
    flex: none;
    border: 0;
    background: none;
    color: #aaa;
    cursor: pointer;
}

.auth-submit {
    width: 100%;
    margin-top: 24px;
    padding: 14px;
    border: 0;
    border-radius: 3px;
    background: #fff;
    color: #111;
    font-weight: 700;
    text-transform: uppercase;
    cursor: pointer;
}

.auth-submit:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.auth-error {
    color: #ff8a8a;
    font-size: 12px;
    margin-top: 6px;
}

.auth-note {
    margin-top: 20px;
    color: #aaa;
    font-size: 13px;
    text-align: center;
}

.auth-check {
    display: flex !important;
    align-items: center;
    gap: 8px;
    color: #aaa;
    font-weight: 400 !important;
}

.auth-links {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 16px;
    font-size: 12px;
}

.auth-footer {
    margin-top: 36px;
    padding: 20px;
    border-top: 1px solid #222;
    text-align: center;
    color: #888;
    font-size: 11px;
}

@media(max-width:700px) {
    .auth-card {
        grid-template-columns: 1fr;
        margin: 32px auto;
        min-height: 0;
    }

    .auth-photo {
        height: 180px;
    }

    .auth-content {
        padding: 30px 24px;
    }

    .auth-footer {
        margin-top: auto;
    }
}
</style>
