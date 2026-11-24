<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

export interface CategoryTile {
    name: string;
    href: string;
    note?: string;
    image_url?: string | null;
}

defineProps<{ categories: CategoryTile[] }>();
</script>

<template>
    <section id="shop-by-category" class="cats">
        <div class="storefront-container">
            <header class="cats__head">
                <div>
                    <p class="sf-eyebrow">Curated departments</p>
                    <h2 class="sf-title">Shop by category</h2>
                </div>
                <p class="cats__intro">Find the exact fit, technology and aesthetic to match your lifestyle and
                    performance.</p>
            </header>

            <ul class="cats__grid">
                <li v-for="category in categories" :key="category.name">
                    <Link :href="category.href" class="tile">
                        <span class="tile__image" :style="{ backgroundImage: `url('${category.image_url || '/images/home/hero.png'}')` }" />
                        <span class="tile__body">
                            <small v-if="category.note">{{ category.note }}</small>
                            <strong>{{ category.name }}</strong>
                            <span class="sf-btn sf-btn--light tile__btn">Shop now
                                <ArrowRight :size="11" />
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.cats {
    padding-block: 64px;
    background: var(--sf-soft);
}

.cats__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 32px;
    margin-bottom: 28px;
}

.cats__intro {
    max-width: 320px;
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--sf-muted);
}

.cats__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.tile {
    position: relative;
    display: flex;
    align-items: flex-end;
    aspect-ratio: 1 / 0.95;
    overflow: hidden;
    border-radius: 4px;
    background: #2a2a2a;
    color: #fff;
    text-decoration: none;
}

.tile__image {
    position: absolute;
    inset: 0;
    background: center / cover no-repeat;
    transition: transform 600ms ease;
}

.tile__body {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    padding: 24px;
    background: linear-gradient(180deg, transparent, rgba(0, 0, 0, 0.85));
}

small {
    font-family: var(--sf-font-mono);
    font-size: 8px;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.7);
}

strong {
    font-family: var(--sf-font-display);
    font-size: 24px;
    font-weight: 900;
    text-transform: uppercase;
}

.tile__btn {
    align-self: flex-start;
    padding: 6px 10px;
    font-size: 9px;
    transition: background-color 200ms ease, color 200ms ease;
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .tile:hover .tile__image { transform: scale(1.08); }
    .tile:hover .tile__btn { background: var(--sf-red); color: #fff; }
}

.tile:focus-visible { outline: 3px solid var(--sf-yellow); outline-offset: 3px; }
.tile:focus-visible .tile__btn { background: var(--sf-red); color: #fff; }
@media (prefers-reduced-motion: reduce) { .tile__image, .tile__btn { transition: none; } }

@media (max-width: 700px) {
    .cats {
        padding-block: 48px;
    }

    .cats__head {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .cats__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
