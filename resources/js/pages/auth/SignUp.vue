<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Auth/Layout.vue';
import { ArrowRight, Eye, EyeOff, LockKeyhole, Mail, UserRound } from 'lucide-vue-next';
import { ref } from 'vue';
const { t } = useI18n();
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
const showPassword = ref(false);
const showConfirmation = ref(false);
function submit() { form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') }); }
</script>
<template>
    <Layout :title="t('account.signUp')" :eyebrow="t('account.join')" :description="t('account.signUpText')" login-header>
        <form @submit.prevent="submit">
            <label for="name">{{ t('account.name') }} *</label><div class="auth-field"><UserRound :size="16" aria-hidden="true"/><input id="name" v-model="form.name" autocomplete="name" required maxlength="255"></div><p v-if="form.errors.name" class="auth-error">{{ form.errors.name }}</p>
            <label for="email">{{ t('account.email') }} *</label><div class="auth-field"><Mail :size="16" aria-hidden="true"/><input id="email" v-model="form.email" type="email" autocomplete="email" required></div><p v-if="form.errors.email" class="auth-error">{{ form.errors.email }}</p>
            <div class="grid gap-0 sm:grid-cols-2 sm:gap-3"><div><label for="password">{{ t('account.password') }} *</label><div class="auth-field"><LockKeyhole :size="16" aria-hidden="true"/><input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" minlength="8" required><button type="button" :aria-label="t(showPassword ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="showPassword" @click="showPassword = !showPassword"><EyeOff v-if="showPassword" :size="16"/><Eye v-else :size="16"/></button></div></div>
            <div><label for="confirmation">{{ t('account.confirm') }} *</label><div class="auth-field"><LockKeyhole :size="16" aria-hidden="true"/><input id="confirmation" v-model="form.password_confirmation" :type="showConfirmation ? 'text' : 'password'" autocomplete="new-password" minlength="8" required><button type="button" :aria-label="t(showConfirmation ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="showConfirmation" @click="showConfirmation = !showConfirmation"><EyeOff v-if="showConfirmation" :size="16"/><Eye v-else :size="16"/></button></div></div></div><p v-if="form.errors.password" class="auth-error">{{ form.errors.password }}</p><p class="mt-3 text-xs text-[var(--color-auth-tailwind-subtle)]">{{ t('resetPage.hint') }}</p>
            <button class="auth-submit inline-flex items-center justify-center gap-3" :disabled="form.processing">{{ t('account.submitSignUp') }} <ArrowRight :size="16" aria-hidden="true" class="rtl:rotate-180" /></button>
        </form>
        <p class="auth-note border-t border-[var(--color-auth-tailwind-divider)] pt-5">{{ t('account.hasAccount') }} <Link href="/login">{{ t('account.signIn') }}</Link></p>
    </Layout>
</template>
