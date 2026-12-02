<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Auth/Layout.vue';
import { ArrowLeft, ArrowRight, Mail } from 'lucide-vue-next';
const { t } = useI18n();
const form = useForm({ email: '' });
function submit() { form.post('/forgot-password'); }
</script>
<template>
    <Layout :title="t('account.resetTitle')" :eyebrow="t('resetPage.eyebrow')" :description="t('account.resetText')" login-header>
        <form @submit.prevent="submit">
            <label for="email">{{ t('account.email') }} *</label><div class="auth-field"><Mail :size="16" aria-hidden="true"/><input id="email" v-model="form.email" type="email" autocomplete="email" required></div><p v-if="form.errors.email" class="auth-error" role="alert">{{ form.errors.email }}</p>
            <button class="auth-submit inline-flex items-center justify-center gap-3" :disabled="form.processing">{{ t('account.send') }} <ArrowRight :size="16" aria-hidden="true" class="rtl:rotate-180"/></button>
        </form>
        <p class="auth-note border-t border-[var(--color-auth-tailwind-divider)] pt-5"><Link href="/login" class="inline-flex items-center gap-2"><ArrowLeft :size="14" aria-hidden="true" class="rtl:rotate-180"/>{{ t('account.back') }}</Link></p>
    </Layout>
</template>
