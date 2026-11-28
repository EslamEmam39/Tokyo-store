<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { LockKeyhole } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
</script>

<template>
    <Head :title="t('profileEdit.accessTitle')" />
    <main class="access-page">
        <section class="access-card" aria-labelledby="access-title">
            <span class="access-icon"><LockKeyhole :size="24" aria-hidden="true" /></span>
            <h1 id="access-title">{{ t('profileEdit.accessTitle') }}</h1>
            <p>{{ t('profileEdit.accessDescription') }}</p>
            <Link href="/login">{{ t('profileEdit.signIn') }}</Link>
        </section>
    </main>
</template>

<style scoped>
.access-page { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #080808; color: #fff; }
.access-card { width: min(420px, 100%); padding: 30px; border: 1px solid #2a2a2a; border-radius: 6px; background: #151515; text-align: center; }
.access-icon { display: grid; width: 56px; height: 56px; margin: 0 auto 20px; place-items: center; border-radius: 50%; background: #242424; color: #ffb900; }
.access-card h1 { margin: 0; font-size: 20px; font-weight: 800; text-transform: uppercase; }
.access-card p { margin: 12px 0 20px; color: #aaa; font-size: 13px; line-height: 1.6; }
.access-card a { display: block; padding: 13px; border-radius: 3px; background: #fff; color: #111; font-size: 12px; font-weight: 700; text-decoration: none; text-transform: uppercase; }
</style>
