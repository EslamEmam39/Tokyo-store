<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Heart, LogOut, MapPin, Package, Pencil, Settings, UserRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Storefront/Layout.vue';
import EditProfile from '@/components/Account/EditProfile.vue';
import AccountSettings from '@/components/Account/Settings.vue';

const props = defineProps<{ section: 'overview' | 'settings'; profile: { name: string; email: string; phone: string | null; avatar_url: string | null; email_verified: boolean; joined_at: string | null; wishlist_count: number } }>();
const { t, locale } = useI18n();
const initial = computed(() => Array.from(props.profile.name.trim())[0]?.toLocaleUpperCase() ?? '');
const joined = computed(() => props.profile.joined_at ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB', { year: 'numeric', month: 'long', timeZone: 'UTC' }).format(new Date(`${props.profile.joined_at}T00:00:00Z`)) : '');
const signOutDialog = ref<HTMLDialogElement | null>(null);
const signingOut = ref(false);
const editing = ref(false);
function closeSignOut() { if (!signingOut.value) signOutDialog.value?.close(); }
function signOut() { router.post('/logout', {}, { onStart: () => { signingOut.value = true; }, onFinish: () => { signingOut.value = false; } }); }
</script>

<template>
    <Head :title="t('profile.title')" />
    <Layout>
        <div class="account-overview bg-[var(--color-account-bg)] px-4 py-10 sm:px-6 sm:py-14">
            <div class="account-container mx-auto max-w-6xl">
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--color-account-tailwind-border)] pb-6">
                    <div class="flex min-w-0 items-center gap-4"><div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-[var(--color-account-tailwind-dark)] text-2xl font-bold text-[var(--color-button-text)]"><img v-if="profile.avatar_url" :src="profile.avatar_url" alt="" class="account-avatar"><span v-else>{{ initial }}</span></div><div class="min-w-0"><p v-if="joined" class="text-xs text-[var(--color-account-tailwind-muted)]">{{ t('profile.joined', { date: joined }) }}</p><h1 class="mt-1 text-2xl font-black uppercase tracking-tight sm:text-3xl">{{ t('profile.title') }}</h1><p class="mt-1 break-all text-xs text-[var(--color-account-tailwind-muted)]">{{ profile.email }}</p></div></div>
                    <button type="button" class="inline-flex items-center gap-2 rounded-sm border border-[var(--color-account-tailwind-border-strong)] bg-[var(--color-account-tailwind-card)] px-4 py-2 text-xs font-bold uppercase hover:bg-[var(--color-account-tailwind-hover)]" @click="signOutDialog?.showModal()"><LogOut :size="15" aria-hidden="true"/>{{ t('profile.signOut') }}</button>
                </header>
                <div class="account-layout mt-7 grid gap-6 md:grid-cols-[230px_minmax(0,1fr)]">
                    <nav :aria-label="t('profile.navigation')" class="h-fit rounded-lg border border-[var(--color-account-tailwind-border)] bg-[var(--color-account-tailwind-card)] p-3 text-xs font-bold uppercase shadow-sm">
                        <Link href="/account" :aria-current="section === 'overview' ? 'page' : undefined" :class="{ 'account-active': section === 'overview' }" class="flex items-center gap-3 rounded px-3 py-3"><UserRound :size="16"/>{{ t('profile.overview') }}</Link>
                        <span class="flex items-center gap-3 px-3 py-3 text-[var(--color-account-tailwind-disabled)]"><Package :size="16"/>{{ t('profile.orders') }}<span class="ms-auto text-[10px] normal-case">{{ t('profile.comingSoon') }}</span></span>
                        <span class="flex items-center gap-3 px-3 py-3 text-[var(--color-account-tailwind-disabled)]"><MapPin :size="16"/>{{ t('profile.addresses') }}<span class="ms-auto text-[10px] normal-case">{{ t('profile.comingSoon') }}</span></span>
                        <Link href="/wishlist" class="flex items-center gap-3 px-3 py-3 text-[var(--color-account-tailwind-text)] hover:bg-[var(--color-account-tailwind-surface)]"><Heart :size="16" class="text-[var(--color-account-tailwind-heart)]"/>{{ t('profile.wishlist') }}<span class="ms-auto rounded-full bg-[var(--color-account-tailwind-hover)] px-2 py-1">{{ profile.wishlist_count }}</span></Link>
                        <Link href="/account/settings" :aria-current="section === 'settings' ? 'page' : undefined" :class="{ 'account-active': section === 'settings' }" class="flex items-center gap-3 rounded px-3 py-3"><Settings :size="16"/>{{ t('profile.settings') }}</Link>
                    </nav>
                    <section v-if="section === 'overview' && !editing" class="rounded-lg border border-[var(--color-account-tailwind-border)] bg-[var(--color-account-tailwind-card)] p-5 shadow-sm sm:p-7">
                        <div class="flex items-center gap-4 rounded-md border border-[var(--color-account-tailwind-border)] bg-[var(--color-account-tailwind-surface)] p-5"><div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-full bg-[var(--color-account-tailwind-dark)] text-xl font-bold text-[var(--color-button-text)]"><img v-if="profile.avatar_url" :src="profile.avatar_url" alt="" class="account-avatar"><span v-else>{{ initial }}</span></div><div class="min-w-0"><h2 class="break-words text-lg font-black uppercase">{{ profile.name }}</h2><p class="mt-1 break-all text-xs text-[var(--color-account-tailwind-muted)]">{{ profile.email }}</p><p v-if="profile.phone" class="mt-1 text-xs text-[var(--color-account-tailwind-muted)]" dir="auto">{{ profile.phone }}</p><span class="mt-2 inline-block rounded border px-2 py-1 text-xs" :class="profile.email_verified ? 'border-[var(--color-account-tailwind-verified-border)] text-[var(--color-account-tailwind-verified-text)]' : 'border-[var(--color-account-tailwind-border-strong)] text-[var(--color-account-tailwind-unverified-text)]'">{{ t(profile.email_verified ? 'profile.verified' : 'profile.unverified') }}</span></div><button type="button" class="account-edit" @click="editing = true"><Pencil :size="14" aria-hidden="true" />{{ t('profileEdit.title') }}</button></div>
                        <h3 class="mt-8 text-xs font-bold uppercase">{{ t('profile.shortcuts') }}</h3>
                        <div class="account-shortcuts mt-4 grid gap-4 sm:grid-cols-3">
                            <div class="rounded border border-[var(--color-account-tailwind-border)] p-4 text-[var(--color-account-tailwind-disabled)]"><Package :size="18"/><h4 class="mt-4 text-xs font-bold uppercase">{{ t('profile.orders') }}</h4><p class="mt-2 text-xs">{{ t('profile.comingSoon') }}</p></div>
                            <div class="rounded border border-[var(--color-account-tailwind-border)] p-4 text-[var(--color-account-tailwind-disabled)]"><MapPin :size="18"/><h4 class="mt-4 text-xs font-bold uppercase">{{ t('profile.addresses') }}</h4><p class="mt-2 text-xs">{{ t('profile.comingSoon') }}</p></div>
                            <div class="rounded border border-[var(--color-account-tailwind-border)] p-4"><Heart :size="18" class="text-[var(--color-account-tailwind-heart)]"/><h4 class="mt-4 text-xs font-bold uppercase">{{ t('profile.saved') }}</h4><p class="mt-2 text-xs text-[var(--color-account-tailwind-muted)]">{{ t('profile.savedCount', { count: profile.wishlist_count }) }}</p><Link href="/wishlist" class="mt-4 flex items-center justify-between border-t border-[var(--color-account-tailwind-hover)] pt-3 text-xs font-bold">{{ t('profile.openWishlist') }}<ArrowRight :size="15" class="rtl:rotate-180"/></Link></div>
                        </div>
                    </section>
                    <EditProfile v-else-if="section === 'overview'" :name="profile.name" :email="profile.email" :phone="profile.phone" :avatar-url="profile.avatar_url" @close="editing = false" />
                    <AccountSettings v-else @signout="signOutDialog?.showModal()" />
                </div>
            </div>
        </div>
        <dialog ref="signOutDialog" class="signout-dialog" aria-labelledby="signout-title" aria-describedby="signout-description" @cancel.prevent="closeSignOut" @click.self="closeSignOut">
            <div class="signout-heading"><span class="signout-icon"><LogOut :size="18" aria-hidden="true" /></span><h2 id="signout-title">{{ t('signOutDialog.title') }}</h2></div>
            <p id="signout-description">{{ t('signOutDialog.description') }}</p>
            <div class="signout-actions"><button type="button" :disabled="signingOut" autofocus @click="closeSignOut">{{ t('signOutDialog.cancel') }}</button><button type="button" class="signout-confirm" :disabled="signingOut" @click="signOut">{{ t(signingOut ? 'signOutDialog.processing' : 'signOutDialog.confirm') }}</button></div>
        </dialog>
    </Layout>
</template>

<style scoped>
.account-overview { background: var(--color-account-bg); padding: 48px 24px 64px; }
.account-container { max-width: 1152px; margin-inline: auto; }
.account-container > header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 24px; border-bottom: 1px solid var(--color-border); }
.account-container > header > div, .account-layout section > div:first-child { display: flex; align-items: center; gap: 16px; }
.account-container > header > div > div:first-child, .account-layout section > div:first-child > div:first-child { display: grid; flex: none; place-items: center; width: 56px; height: 56px; border-radius: 12px; background: var(--color-text); color: var(--color-button-text); font-size: 20px; font-weight: 700; }
.account-layout section > div:first-child > div:first-child { border-radius: 50%; }
.account-avatar { width: 100%; height: 100%; object-fit: cover; border-radius: inherit; }
.account-edit { display: inline-flex; align-items: center; gap: 6px; margin-inline-start: auto; padding: 9px 14px; background: var(--color-body-text); color: var(--color-button-text); font-size: 11px; font-weight: 700; text-transform: uppercase; }
.account-container h1 { margin: 4px 0; font-size: 28px; font-weight: 900; line-height: 1.2; }
.account-layout { display: grid; gap: 24px; margin-top: 28px; }
.account-layout nav { padding: 12px; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-card); }
.account-layout nav > span, .account-layout nav > a { display: flex; align-items: center; gap: 12px; padding: 12px; font-size: 12px; font-weight: 700; }
.account-layout nav > span > span, .account-layout nav > a > span { margin-inline-start: auto; }
.account-active { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 4px; background: var(--color-text); color: var(--color-button-text); }
.account-layout section { padding: 24px; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-card); }
.account-layout section > div:first-child { padding: 20px; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-soft-surface); }
.account-layout section h2 { font-size: 18px; font-weight: 800; }
.account-layout section h3 { margin-top: 32px; font-size: 12px; font-weight: 700; }
.account-shortcuts { display: grid; gap: 16px; margin-top: 16px; }
.account-shortcuts > div { padding: 16px; border: 1px solid var(--color-border); border-radius: 4px; }
.account-shortcuts h4 { margin-top: 16px; font-size: 12px; font-weight: 700; }
.account-shortcuts p { margin-top: 8px; font-size: 12px; }
.signout-dialog { width: min(360px, calc(100% - 32px)); margin: auto; padding: 24px; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-card); color: var(--color-body-text); box-shadow: 0 20px 55px var(--color-dialog-shadow); }
.signout-dialog::backdrop { background: var(--color-dialog-overlay); backdrop-filter: blur(2px); }
.signout-heading { display: flex; align-items: center; gap: 12px; }
.signout-heading h2 { margin: 0; font-size: 14px; font-weight: 800; text-transform: uppercase; }
.signout-icon { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; background: var(--color-surface); }
.signout-dialog p { margin: 16px 0; color: var(--color-text-muted); font-size: 12px; line-height: 1.6; }
.signout-actions { display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid var(--color-divider); }
.signout-actions button { padding: 9px 14px; border: 1px solid var(--color-input-border); background: var(--color-card); color: var(--color-body-text); font-size: 11px; font-weight: 700; text-transform: uppercase; cursor: pointer; }
.signout-actions .signout-confirm { border-color: var(--color-body-text); background: var(--color-body-text); color: var(--color-button-text); }
.signout-actions button:disabled { opacity: .6; cursor: wait; }
@media (min-width: 640px) { .account-shortcuts { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (min-width: 768px) { .account-layout { grid-template-columns: 230px minmax(0, 1fr); } }
</style>
