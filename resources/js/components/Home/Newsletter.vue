<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

const form = useForm({ email: '' });

function submit() {
    // TODO: point this to your newsletter route
    form.post('/newsletter', { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <section class="news">
        <div class="storefront-container news__inner">
            <Mail :size="18" />
            <h2 class="sf-title news__title">Stay in the loop</h2>
            <p>Sign up for exclusive offers, new drops and more. Plus get 10% off your first sneaker order.</p>

            <form class="news__form" @submit.prevent="submit">
                <label class="sr-only" for="newsletter-email">Email address</label>
                <input id="newsletter-email" v-model="form.email" type="email" required
                    placeholder="Enter your email address" autocomplete="email" />
                <button type="submit" class="sf-btn sf-btn--dark" :disabled="form.processing">Subscribe</button>
            </form>
            <p v-if="form.errors.email" class="news__error" role="alert">{{ form.errors.email }}</p>
            <p v-else-if="form.recentlySuccessful" class="news__ok" role="status">You're subscribed. Check your inbox
                for your discount.</p>

            <small>By subscribing, you agree to our Privacy Policy and consent to receive updates.</small>
        </div>
    </section>
</template>

<style scoped>
.news {
    padding-block: 64px;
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
    font-size: 24px;
}

p {
    max-width: 380px;
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--sf-muted);
}

.news__form {
    display: flex;
    width: min(420px, 100%);
    margin-top: 8px;
}

input {
    flex: 1;
    min-width: 0;
    padding: 11px 12px;
    border: 1px solid var(--sf-line);
    border-inline-end: 0;
    font-size: 12px;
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
    color: #1a7f37;
}

small {
    font-size: 10px;
    color: #b0b0b0;
}

.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
}
</style>
