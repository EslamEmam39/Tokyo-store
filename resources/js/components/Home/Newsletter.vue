<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

const form = useForm({ email: '' });

function submit() {
    form.post('/newsletter', { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <section class="news">
        <div class="storefront-container news__inner">
            <span class="news__icon"><Mail :size="20" /></span>
            <h2 class="sf-title news__title">{{ $t('home.newsletter') }}</h2>
            <p>{{ $t('home.newsletterText') }}</p>

            <form class="news__form" @submit.prevent="submit">
                <label class="sr-only" for="newsletter-email">{{ $t('home.email') }}</label>
                <input id="newsletter-email" v-model="form.email" type="email" required
                    :placeholder="$t('home.emailPlaceholder')" autocomplete="email" />
                <button type="submit" class="sf-btn sf-btn--dark" :disabled="form.processing">{{ $t('home.subscribe') }}</button>
            </form>
            <p v-if="form.errors.email" class="news__error" role="alert">{{ form.errors.email }}</p>
            <p v-else-if="form.recentlySuccessful" class="news__ok" role="status">{{ $t('home.subscribed') }}</p>

            <small>{{ $t('home.newsletterNote') }}</small>
        </div>
    </section>
</template>

<style scoped>
.news {
    padding-block: 80px;
    background: var(--sf-paper);
    text-align: center;
}

.news__inner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.news__title {
    font-size: clamp(28px, 3vw, 36px);
}

.news__icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--color-card);
}

p {
    max-width: 460px;
    margin: 0;
    font-size: 16px;
    line-height: 1.6;
    color: var(--sf-muted);
}

.news__form {
    display: flex;
    width: min(446px, 100%);
    gap: 8px;
    margin-top: 20px;
}

input {
    flex: 1;
    min-width: 0;
    padding: 15px 16px;
    border: 1px solid var(--sf-line);
    font-size: 14px;
}

input:focus-visible {
    outline: 2px solid var(--sf-ink);
    outline-offset: -2px;
}

.news__form .sf-btn {
    border-radius: 0;
}

.news__error {
    color: var(--sf-red);
}

.news__ok {
    color: var(--color-newsletter-success);
}

small {
    font-size: 10px;
    color: var(--color-newsletter-hint);
}

.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
}
</style>
