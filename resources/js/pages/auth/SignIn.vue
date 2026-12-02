<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Auth/Layout.vue';
import { ArrowRight, Eye, EyeOff, LockKeyhole, Mail } from 'lucide-vue-next';
import { ref } from 'vue';
const { t } = useI18n();
const page = usePage<{ flash?: { status?: string } }>();
const form = useForm({ email: '', password: '', remember: false });
const visible = ref(false);
function submit() { form.post('/login', { onFinish: () => form.reset('password') }); }
</script>
<template>
    <Layout :title="t('account.signIn')" :eyebrow="t('account.welcome')" :description="t('account.signInText')"
        login-header>
        <p v-if="page.props.flash?.status" class="auth-note" role="status">{{ page.props.flash.status }}</p>
        <form @submit.prevent="submit">
            <label for="email">{{ t('account.email') }} *</label>
            <div class="auth-field">
                <Mail :size="16" aria-hidden="true" />
                <input id="email" v-model="form.email" type="email" autocomplete="email" required>
            </div>
            <p v-if="form.errors.email" class="auth-error">{{ form.errors.email }}</p>
            <div class="auth-label-row"><label for="password">{{ t('account.password') }} *</label>
                <Link href="/forgot-password">{{ t('account.forgot') }}</Link>
            </div>
            <div class="auth-field">
                <LockKeyhole :size="16" aria-hidden="true" /><input id="password" v-model="form.password"
                    :type="visible ? 'text' : 'password'" autocomplete="current-password" required><button type="button"
                    :aria-label="t(visible ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="visible"
                    @click="visible = !visible">
                    <EyeOff v-if="visible" :size="16" />
                    <Eye v-else :size="16" />
                </button>
            </div>
            <p v-if="form.errors.password" class="auth-error">{{ form.errors.password }}</p>
            <label class="auth-check"><input v-model="form.remember" type="checkbox">{{ t('account.remember') }}</label>
            <button class="auth-submit inline-flex items-center justify-center gap-3" :disabled="form.processing">{{ t('account.submitSignIn') }} <ArrowRight :size="16" aria-hidden="true" class="rtl:rotate-180" /></button>
        </form>
        <p class="auth-note border-t border-[var(--color-auth-tailwind-divider)] pt-5">{{ t('account.noAccount') }} <Link href="/register">{{
            t('account.signUp') }}</Link>
        </p>
        <p class="auth-note font-mono text-[11px] uppercase tracking-widest">
            <Link href="/">{{ t('resetPage.guest') }} →</Link>
        </p>
    </Layout>
</template>
