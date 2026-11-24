<script setup lang="ts">
import { BadgeCheck, Star, X } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

export interface ProofItem {
    id: number;
    image: string;
    alt: string;
    platform: string;
    note?: string;
    theme?: 'light' | 'dark';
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

const imageDialog = ref<HTMLDialogElement | null>(null);
const selectedItem = ref<ProofItem | null>(null);

async function openImage(item: ProofItem) {
    selectedItem.value = item;
    await nextTick();
    imageDialog.value?.showModal();
}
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
                <li v-for="(item, index) in items" :key="item.id" :class="item.theme ? `is-${item.theme}` : (index % 6 < 3 ? 'is-light' : 'is-dark')">
                    <button class="proof__image" type="button" :aria-label="`Enlarge ${item.alt}`" @click="openImage(item)">
                        <img :src="item.image" :alt="item.alt" loading="lazy" />
                    </button>
                    <p>
                        <span>
                            <BadgeCheck :size="11" /> {{ item.platform }}
                        </span>
                        <small v-if="item.note">{{ item.note }}</small>
                    </p>
                </li>
            </ul>

            <dialog ref="imageDialog" class="proof__dialog" aria-label="Customer review image" @click.self="imageDialog?.close()">
                <button type="button" class="proof__close" aria-label="Close image" @click="imageDialog?.close()">
                    <X :size="22" />
                </button>
                <img v-if="selectedItem" :src="selectedItem.image" :alt="selectedItem.alt" />
            </dialog>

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
@media (prefers-reduced-motion: no-preference) {
    .proof__grid > li:nth-child(odd) { animation: proof-float 4s ease-in-out infinite alternate; }
    .proof__grid > li:nth-child(even) { animation: proof-float 4s ease-in-out 1s infinite alternate-reverse; }
    @keyframes proof-float { from { transform: rotate(var(--tilt, 0deg)) translateY(0); } to { transform: rotate(var(--tilt, 0deg)) translateY(-6px); } }
}
.proof {
    padding-block: 80px;
    background: radial-gradient(circle at 50% 0, #1a1313, var(--sf-dark-2) 60%);
    color: #fff;
}

.proof__head {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    margin-bottom: 64px;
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
    font-size: clamp(28px, 3vw, 44px);
    font-weight: 700;
    letter-spacing: -0.5px;
    text-transform: uppercase;
}

.proof__intro {
    max-width: 660px;
    margin: 0;
    font-size: 16px;
    line-height: 1.6;
    color: #8f8f8f;
}

.proof__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
    max-width: none;
    margin: 0 auto;
    padding: 0;
    list-style: none;
}

.proof__grid>li {
    display: flex;
    flex-direction: column;
    min-width: 0;
    transform: rotate(var(--tilt, 0deg));
    border-radius: 16px;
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
        animation-play-state: paused;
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

.proof__image {
    display: block;
    width: 100%;
    aspect-ratio: 4 / 3;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: zoom-in;
}

.proof__image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.proof__grid p {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-height: 52px;
    margin: 0;
    padding: 14px 18px;
    font-family: var(--sf-font-mono);
    font-size: 10px;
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
    min-width: 0;
    overflow-wrap: anywhere;
    font-size: 7px;
    opacity: 0.75;
}

.proof__dialog {
    position: fixed;
    max-width: min(90vw, 900px);
    max-height: 90vh;
    padding: 40px 12px 12px;
    border: 0;
    border-radius: 12px;
    background: #171717;
}

.proof__dialog::backdrop {
    background: rgb(0 0 0 / 80%);
}

.proof__dialog img {
    display: block;
    max-width: 100%;
    max-height: calc(90vh - 52px);
    margin: auto;
    object-fit: contain;
}

.proof__close {
    position: absolute;
    top: 8px;
    right: 10px;
    padding: 2px;
    border: 0;
    background: transparent;
    color: #fff;
    cursor: pointer;
}

.proof__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    max-width: none;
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
        gap: 12px;
    }

    .proof__grid p {
        flex-wrap: wrap;
        align-content: center;
        gap: 4px;
        padding: 8px;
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
