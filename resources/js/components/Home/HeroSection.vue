<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Flame } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

withDefaults(
    defineProps<{ video?: string; poster?: string; shopHref?: string; collectionHref?: string }>(),
    {
        video: '/videos/home/hero.mp4',
        poster: '/images/home/hero.png',
        shopHref: '#new-arrivals',
        collectionHref: '/products',
    },
);

const stats = [
    { value: '10,000+', label: 'home.customers' },
    { value: '100%', label: 'home.guarantee' },
    { value: '4.9 / 5', label: 'home.rating' },
];

const showVideo = ref(false);
let motionPreference: MediaQueryList | undefined;

function updateMotionPreference() {
    showVideo.value = !motionPreference?.matches;
}

onMounted(() => {
    motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    updateMotionPreference();
    motionPreference.addEventListener('change', updateMotionPreference);
});

onUnmounted(() => motionPreference?.removeEventListener('change', updateMotionPreference));
</script>

<template>
    <section class="hero" :style="{ backgroundImage: `url('${poster}')` }">
        <video v-if="showVideo" class="hero__media" autoplay muted loop playsinline preload="metadata" :poster="poster"
            aria-hidden="true">
            <source :src="video" type="video/mp4" />
        </video>
        <div class="hero__shade" />

        <div class="storefront-container hero__inner">
            <p class="hero__eyebrow"><Flame :size="15" /> {{ $t('home.collection') }}</p>
            <h1>{{ $t('home.heroFirst') }}<br>{{ $t('home.heroSecond') }}</h1>
            <p class="hero__description">{{ $t('home.heroText') }}</p>
            <div class="hero__actions">
                <Link :href="shopHref" class="sf-btn sf-btn--light">{{ $t('home.shopNew') }}
                    <ArrowRight :size="14" />
                </Link>
                <Link :href="collectionHref" class="sf-btn sf-btn--ghost">{{ $t('home.explore') }}</Link>
            </div>
            <dl class="hero__stats">
                <div v-for="stat in stats" :key="stat.label">
                    <dt>{{ stat.value }}</dt>
                    <dd>{{ $t(stat.label) }}</dd>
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
    background-position: center;
    background-size: cover;
    color: var(--color-button-text);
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
    background: linear-gradient(90deg, var(--color-hero-overlay-start), var(--color-hero-overlay-end)), linear-gradient(0deg, var(--color-hero-overlay-bottom), transparent 65%);
}
:global(html[dir='rtl']) .hero__shade { background: linear-gradient(270deg, var(--color-hero-overlay-start), var(--color-hero-overlay-end)), linear-gradient(0deg, var(--color-hero-overlay-bottom), transparent 65%); }

.hero__inner {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-end;
    min-height: 650px;
    padding-block: 100px 48px;
}

.hero__eyebrow {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 18px;
    color: var(--sf-yellow);
    font-family: var(--sf-font-mono);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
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

.hero__description {
    max-width: 460px;
    margin: 24px 0 30px;
    font-size: 16px;
    line-height: 1.6;
    color: var(--color-hero-description);
}

.hero__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.hero__stats {
    display: flex;
    width: min(640px, 100%);
    margin: 48px 0 0;
    padding-top: 30px;
    border-top: 1px solid var(--color-hero-divider);
}

.hero__stats > div {
    flex: 1;
    padding-inline: 24px;
}

.hero__stats > div:first-child {
    padding-inline-start: 0;
}

.hero__stats > div + div {
    border-inline-start: 1px solid var(--color-hero-divider);
}

dt {
    font-size: 15px;
    font-weight: 800;
}

dd {
    margin: 2px 0 0;
    font-size: 11px;
    color: var(--color-hero-caption);
}

@media (max-width: 700px) {
    .hero__inner {
        min-height: 560px;
        padding-block: 56px 32px;
    }

    .hero__actions {
        width: 100%;
        flex-direction: column;
    }

    .hero__actions .sf-btn {
        justify-content: center;
    }

    .hero__description {
        font-size: 14px;
    }

    .hero__stats > div {
        padding-inline: 10px;
    }

    dd {
        font-size: 10px;
    }
}
</style>
