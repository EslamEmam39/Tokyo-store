<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, Eye, EyeOff, LockKeyhole } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Layout from '@/layouts/Auth/Layout.vue';

const { t } = useI18n();
const form = useForm({ password: '', password_confirmation: '' });
const showPassword = ref(false);
const showConfirmation = ref(false);
function submit() { form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') }); }
</script>

<template>
    <Layout :title="t('resetPage.title')" :eyebrow="t('resetPage.eyebrow')" :description="t('resetPage.description')" login-header>
        <form @submit.prevent="submit">
            <label for="new-password">{{ t('resetPage.password') }} *</label>
            <div class="auth-field"><LockKeyhole :size="16" aria-hidden="true"/><input id="new-password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" minlength="8" required><button type="button" :aria-label="t(showPassword ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="showPassword" @click="showPassword = !showPassword"><EyeOff v-if="showPassword" :size="16"/><Eye v-else :size="16"/></button></div>
            <p v-if="form.errors.password" class="auth-error" role="alert">{{ form.errors.password }}</p><p class="mt-3 text-xs text-[var(--color-auth-tailwind-subtle)]">{{ t('resetPage.hint') }}</p>
            <label for="confirm-password">{{ t('resetPage.confirm') }} *</label>
            <div class="auth-field"><LockKeyhole :size="16" aria-hidden="true"/><input id="confirm-password" v-model="form.password_confirmation" :type="showConfirmation ? 'text' : 'password'" autocomplete="new-password" minlength="8" required><button type="button" :aria-label="t(showConfirmation ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="showConfirmation" @click="showConfirmation = !showConfirmation"><EyeOff v-if="showConfirmation" :size="16"/><Eye v-else :size="16"/></button></div>
            <button class="auth-submit inline-flex items-center justify-center gap-3" type="submit" :disabled="form.processing">{{ t('resetPage.submit') }} <ArrowRight :size="16" aria-hidden="true" class="rtl:rotate-180"/></button>
        </form>
    </Layout>
</template>
