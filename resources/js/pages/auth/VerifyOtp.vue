<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Auth/Layout.vue';
import { ArrowRight, ShieldCheck } from 'lucide-vue-next';
const props = defineProps<{ purpose: 'verify_email' | 'reset_password' }>();
const { t } = useI18n();
const form = useForm({ code: '' });
const resendForm = useForm({ code: '' });
function submit() { form.post(props.purpose === 'verify_email' ? '/verify-otp' : '/forgot-password/verify'); }
function resend() { resendForm.post('/verify-otp/resend', { preserveScroll: true }); }
</script>
<template>
    <Layout :title="t(purpose === 'verify_email' ? 'account.verify' : 'account.verifyReset')" :eyebrow="t('resetPage.eyebrow')" :description="t('account.verifyText')" login-header>
        <p v-if="purpose === 'reset_password'" class="auth-note">{{ t('account.sent') }}</p>
        <form @submit.prevent="submit">
            <label for="code">{{ t('account.code') }} *</label><div class="auth-field"><ShieldCheck :size="16" aria-hidden="true"/><input id="code" v-model="form.code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div><p v-if="form.errors.code" class="auth-error" role="alert">{{ form.errors.code }}</p>
            <button class="auth-submit inline-flex items-center justify-center gap-3" :disabled="form.processing">{{ t('account.verifyButton') }} <ArrowRight :size="16" aria-hidden="true" class="rtl:rotate-180"/></button>
        </form>
        <div class="auth-links border-t border-[var(--color-auth-tailwind-divider)] pt-5"><button v-if="purpose === 'verify_email'" type="button" class="text-sm text-[var(--color-auth-tailwind-link)] underline disabled:opacity-50" :disabled="resendForm.processing" @click="resend">{{ t('account.resend') }}</button><Link :href="purpose === 'verify_email' ? '/login' : '/forgot-password'">{{ t(purpose === 'verify_email' ? 'account.back' : 'account.resend') }}</Link></div>
        <p v-if="resendForm.errors.code" class="auth-error" role="alert">{{ resendForm.errors.code }}</p>
    </Layout>
</template>
