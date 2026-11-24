<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

withDefaults(defineProps<{ shopHref?: string; joinHref?: string; leftImage?: string; rightImage?: string }>(), {
    shopHref: '/products',
    joinHref: '/register',
    leftImage: '/images/promo-1.jpg',
    rightImage: '/images/promo-2.jpg',
});
</script>

<template>
    <section class="promo">
        <div class="storefront-container promo__grid">
            <article class="card" :style="{ backgroundImage: `url(${leftImage})` }">
                <div class="card__body">
                    <p class="card__label card__label--red">Limited drop</p>
                    <h3>Exclusive styles. Limited quantities.</h3>
                    <p class="card__text">Rare colorways and collaborations that sell out fast, so grab your pair before
                        it's gone.</p>
                    <Link :href="shopHref" class="sf-btn sf-btn--red">Shop now
                        <ArrowRight :size="12" />
                    </Link>
                </div>
            </article>
            <article class="card" :style="{ backgroundImage: `url(${rightImage})` }">
                <div class="card__body">
                    <p class="card__label card__label--yellow">Join the Step Up club</p>
                    <h3>Step into exclusivity. Your style. Your status.</h3>
                    <p class="card__text">Members get early access to drops, private sales and perks that go beyond the
                        shoebox.</p>
                    <Link :href="joinHref" class="sf-btn sf-btn--light">Join now
                        <ArrowRight :size="12" />
                    </Link>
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
    gap: 12px;
}

.card {
    background: #222 center / cover;
    color: #fff;
}

.card__body {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    min-height: 260px;
    padding: 32px;
    background: linear-gradient(90deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.35));
}

.card__label {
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
    font-size: 24px;
    font-weight: 900;
    line-height: 1.1;
    text-transform: uppercase;
}

.card__text {
    max-width: 340px;
    margin: 0 0 8px;
    font-size: 12px;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.7);
}

@media (max-width: 700px) {
    .promo {
        padding-block: 40px;
    }

    .promo__grid {
        grid-template-columns: 1fr;
    }

    .card__body {
        padding: 24px;
    }
}
</style>
