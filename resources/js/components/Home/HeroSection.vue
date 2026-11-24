<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

withDefaults(
    defineProps<{ video?: string; poster?: string; shopHref?: string; collectionHref?: string }>(),
    {
        video: '/videos/home/hero.mp4',
        poster: '/images/home/hero.png',
        shopHref: '#best-sellers',
        collectionHref: '#shop-by-category',
    },
);

const stats = [
    { value: '10,000+', label: 'Happy customers' },
    { value: '100%', label: 'Authentic guarantee' },
    { value: '4.9 / 5', label: 'Customer rating' },
];
</script>

<template>
    <section class="hero">
        <video class="hero__media" autoplay muted loop playsinline preload="metadata" :poster="poster"
            aria-hidden="true">
            <source :src="video" type="video/mp4" />
        </video>
        <div class="hero__shade" />

        <div class="storefront-container hero__inner">
            <h1>Premium sneakers for every move you make</h1>
            <p>Choose your look and express your personality, with designs that bring together elegance and comfort.</p>
            <div class="hero__actions">
                <Link :href="shopHref" class="sf-btn sf-btn--light">Shop now
                    <ArrowRight :size="14" />
                </Link>
                <Link :href="collectionHref" class="sf-btn sf-btn--ghost">Explore collection</Link>
            </div>
            <dl class="hero__stats">
                <div v-for="stat in stats" :key="stat.label">
                    <dt>{{ stat.value }}</dt>
                    <dd>{{ stat.label }}</dd>
                </div>
            </dl>
        </div>
    </section>
</template>

<style scoped>
.hero {
    position: relative;
    overflow: hidden;
    background: var(--sf-dark-2);
    color: #fff;
}

.hero__media {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero__shade {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.8));
}

.hero__inner {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-end;
    min-height: 560px;
    padding-block: 80px 48px;
}

h1 {
    max-width: 620px;
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: clamp(36px, 6vw, 64px);
    font-weight: 700;
    line-height: 1;
    letter-spacing: -1.5px;
    text-transform: uppercase;
}

p {
    max-width: 420px;
    margin: 16px 0 24px;
    font-size: 14px;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.75);
}

.hero__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.hero__stats {
    display: flex;
    gap: 36px;
    margin: 40px 0 0;
}

dt {
    font-size: 15px;
    font-weight: 800;
}

dd {
    margin: 2px 0 0;
    font-size: 11px;
    color: rgba(255, 255, 255, 0.6);
}

@media (max-width: 700px) {
    .hero__inner {
        min-height: 480px;
        padding-block: 56px 32px;
    }

    .hero__stats {
        gap: 20px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .hero__media {
        display: none;
    }

    .hero {
        background: var(--sf-dark-2) url('/images/home/hero.png') center / cover;
    }
}
</style>
