<script setup lang="ts">
import { BadgeCheck, Star } from 'lucide-vue-next';

export interface ProofItem {
    image: string; // screenshot of a real customer chat
    alt: string; // e.g. "WhatsApp chat from a customer in Cairo"
    platform: string; // "Instagram verified", "WhatsApp order", ...
    note?: string; // e.g. product name / city
    theme?: 'light' | 'dark'; // card frame color
}

withDefaults(
    defineProps<{
        items: ProofItem[];
        rating?: string;
        ratingNote?: string;
        perks?: string[];
    }>(),
    {
        rating: '4.9 / 5.0',
        ratingNote: 'across 2,400+ verified sneakerheads',
        perks: () => ['100% genuine receipts', 'Instant WhatsApp support', 'Same day dispatch'],
    },
);
</script>

<template>
    <section v-if="items.length" class="proof" aria-labelledby="proof-title">
        <div class="storefront-container">
            <header class="proof__head">
                <p class="proof__pill">
                    <Star :size="10" fill="currentColor" /> Real social proof · 100% unfiltered
                </p>
                <h2 id="proof-title">What our customers say</h2>
                <p class="proof__intro">Real conversations from our Instagram DMs, WhatsApp and Facebook chats. Trusted
                    by thousands of sneakerheads.</p>
            </header>

            <ul class="proof__grid">
                <li v-for="item in items" :key="item.image" :class="item.theme === 'dark' ? 'is-dark' : 'is-light'">
                    <img :src="item.image" :alt="item.alt" loading="lazy" />
                    <p>
                        <span>
                            <BadgeCheck :size="11" /> {{ item.platform }}
                        </span>
                        <small v-if="item.note">{{ item.note }}</small>
                    </p>
                </li>
            </ul>

            <footer class="proof__foot">
                <p>
                    <span class="proof__stars" aria-hidden="true">★★★★★</span>
                    <b>{{ rating }}</b> {{ ratingNote }}
                </p>
                <ul>
                    <li v-for="perk in perks" :key="perk">/ {{ perk }}</li>
                </ul>
            </footer>
        </div>
    </section>
</template>

<style scoped>
.proof {
    padding-block: 64px;
    background: radial-gradient(circle at 50% 0, #1a1313, var(--sf-dark-2) 60%);
    color: #fff;
}

.proof__head {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    margin-bottom: 40px;
    text-align: center;
}

.proof__pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    padding: 4px 10px;
    border: 1px solid #2c2c2c;
    border-radius: 999px;
    background: #151515;
    font-family: var(--sf-font-mono);
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--sf-yellow);
}

h2 {
    margin: 0;
    font-family: var(--sf-font-display);
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
    text-transform: uppercase;
}

.proof__intro {
    max-width: 340px;
    margin: 0;
    font-size: 10px;
    line-height: 1.6;
    color: #8f8f8f;
}

.proof__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    max-width: 820px;
    margin: 0 auto;
    padding: 0;
    list-style: none;
}

.proof__grid>li {
    transform: rotate(var(--tilt, 0deg));
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
    transition: transform 0.25s ease;
}

.proof__grid>li:nth-child(6n + 1) {
    --tilt: -1.2deg;
}

.proof__grid>li:nth-child(6n + 2) {
    --tilt: 0.8deg;
}

.proof__grid>li:nth-child(6n + 3) {
    --tilt: -0.8deg;
}

.proof__grid>li:nth-child(6n + 4) {
    --tilt: 1deg;
}

.proof__grid>li:nth-child(6n + 5) {
    --tilt: -0.6deg;
}

.proof__grid>li:nth-child(6n) {
    --tilt: 1.2deg;
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .proof__grid>li:hover {
        transform: rotate(0) translateY(-4px);
    }
}

.is-light {
    background: #fff;
    color: #444;
}

.is-dark {
    background: #161616;
    border: 1px solid #262626;
    color: #9a9a9a;
}

.proof__grid img {
    display: block;
    width: 100%;
    height: auto;
}

.proof__grid p {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin: 0;
    padding: 8px 10px;
    font-family: var(--sf-font-mono);
    font-size: 7px;
    text-transform: uppercase;
}

.proof__grid p span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 700;
    color: #0f9d6b;
}

.proof__grid small {
    font-size: 7px;
    opacity: 0.75;
}

.proof__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    max-width: 820px;
    margin: 36px auto 0;
    padding-top: 16px;
    border-top: 1px solid #262626;
    font-family: var(--sf-font-mono);
    font-size: 8px;
    color: #8f8f8f;
}

.proof__foot p {
    margin: 0;
}

.proof__foot b {
    color: #fff;
}

.proof__stars {
    margin-inline-end: 6px;
    color: var(--sf-yellow);
    letter-spacing: 1px;
}

.proof__foot ul {
    display: flex;
    gap: 18px;
    margin: 0;
    padding: 0;
    list-style: none;
    text-transform: uppercase;
}

@media (max-width: 800px) {
    .proof__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 520px) {
    .proof {
        padding-block: 48px;
    }

    .proof__grid {
        grid-template-columns: 1fr;
    }

    .proof__foot {
        flex-direction: column;
        align-items: flex-start;
    }

    .proof__foot ul {
        flex-wrap: wrap;
        gap: 6px 14px;
    }
}
</style>
