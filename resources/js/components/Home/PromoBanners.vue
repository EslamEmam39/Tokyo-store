<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Sparkles, Zap } from 'lucide-vue-next';

withDefaults(defineProps<{ shopHref?: string; leftImage?: string; rightImage?: string }>(), {
    shopHref: '/products',
    leftImage: '/images/home/image1.png',
    rightImage: '/images/home/image.png',
});
</script>

<template>
    <section class="promo">
        <div class="storefront-container promo__grid">
            <article class="card" :style="{ backgroundImage: `url(${leftImage})` }">
                <div class="card__body">
                    <p class="card__label card__label--red"><Zap :size="14" /> Limited drop</p>
                    <h3>Exclusive styles. Limited quantities.</h3>
                    <p class="card__text">Explore our collection of sneakers and discover your next pair.</p>
                    <Link :href="shopHref" class="sf-btn sf-btn--red">Shop now
                        <ArrowRight :size="12" />
                    </Link>
                </div>
            </article>
            <article class="card" :style="{ backgroundImage: `url(${rightImage})` }">
                <div class="card__body">
                    <p class="card__label card__label--yellow"><Sparkles :size="14" /> Join the club</p>
                    <h3>Get rewards. Early access. Exclusive perks.</h3>
                    <p class="card__text">Our membership experience is coming soon.</p>
                    <button type="button" class="sf-btn sf-btn--light card__disabled" disabled>Coming soon
                        <ArrowRight :size="12" />
                    </button>
                </div>
            </article>
        </div>
    </section>
</template>

<style scoped>
.promo {
    padding-block: 64px;
    background: var(--sf-dark);
}

.promo__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 32px;
}

.card {
    background: #222 center / cover;
    color: #fff;
    border: 1px solid #303030;
    border-radius: 4px;
    overflow: hidden;
}

.card__body {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-end;
    gap: 16px;
    min-height: 416px;
    padding: 40px;
    background: linear-gradient(0deg, rgba(0, 0, 0, 0.94), rgba(0, 0, 0, 0.5));
}

.card__label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-family: var(--sf-font-mono);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.card__label--red {
    color: var(--sf-red);
}

.card__label--yellow {
    color: var(--sf-yellow);
}

h3 {
    max-width: 340px;
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: clamp(26px, 2.6vw, 36px);
    font-weight: 900;
    line-height: 1.1;
    text-transform: uppercase;
}

.card__text {
    max-width: 340px;
    margin: 0 0 8px;
    font-size: 14px;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.7);
}

.card__disabled {
    opacity: 0.75;
    cursor: not-allowed;
}

@media (max-width: 700px) {
    .promo {
        padding-block: 40px;
    }

    .promo__grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .card__body {
        min-height: 320px;
        padding: 24px;
    }
}
</style>
