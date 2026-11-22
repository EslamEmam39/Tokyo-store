<template>
    <section class="hero">
        <video class="hero-video" autoplay muted loop playsinline preload="metadata" poster="/images/home/hero.png" aria-hidden="true">
            <source src="/videos/home/hero.mp4" type="video/mp4">
        </video>
        <div class="hero-inner storefront-container">
            <p class="eyebrow">♨ &nbsp;NEW COLLECTION · FALL 2026</p>
            <h1>MOVE DIFFERENT.<br>STEP UP.</h1>
            <p class="hero-copy">Premium sneakers for every move you make. Comfort. Style. You. Engineered for the streets, designed for relentless momentum.</p>
            <div class="hero-actions">
                <a class="store-button hero-button" href="#new-arrivals">SHOP NEW IN <span aria-hidden="true">→</span></a>
                <a class="store-button hero-button hero-button--outline" href="#new-arrivals">EXPLORE COLLECTION</a>
            </div>
            <div class="hero-stats" aria-label="Store highlights">
                <div><strong>—</strong><span>Happy Verified Runners</span></div>
                <div><strong>—</strong><span>Authentic Certified Drops</span></div>
                <div><strong>—</strong><span>Customer Rating</span></div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.hero { position: relative; isolation: isolate; overflow: hidden; min-height: 700px; display: flex; align-items: center; background: url('/images/home/hero.png') center / cover no-repeat, var(--store-color-ink); color: var(--store-color-white); }
.hero::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(0deg, rgba(10,10,10,.7), rgba(0,0,0,.2)); }
.hero-video { position: absolute; inset: 0; z-index: -2; width: 100%; height: 100%; object-fit: cover; }
.hero-inner { padding-block: 90px; }
.eyebrow { color: var(--store-color-accent); font-family: monospace; font-size: 12px; font-weight: 700; letter-spacing: 1.2px; }
.hero h1 { max-width: 760px; margin: 20px 0; font-family: var(--store-font-heading); font-size: clamp(38px, 5vw, 72px); font-weight: 700; letter-spacing: -.05em; line-height: .95; }
.hero-copy { max-width: 460px; color: var(--store-color-border); font-size: 18px; font-weight: 600; line-height: 1.5; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 32px; }
.hero-button { align-items: center; justify-content: center; min-height: 48px; border: 1px solid var(--store-color-white); border-radius: 3px; }
.hero-button--outline { background: transparent; color: var(--store-color-white); border-color: rgba(255,255,255,.65); }
.hero-stats { display: flex; flex-wrap: wrap; gap: 24px; max-width: 672px; margin-top: 48px; padding-top: 32px; border-top: 1px solid rgba(255,255,255,.2); }
.hero-stats div { display: flex; flex-direction: column; gap: 4px; padding-right: 24px; border-right: 1px solid rgba(255,255,255,.2); }
.hero-stats div:last-child { border-right: 0; padding-right: 0; }
.hero-stats strong { font-family: var(--store-font-heading); font-size: 20px; line-height: 1.2; }
.hero-stats span { color: #a3a3a3; font-size: 12px; }
@media (max-width: 700px) { .hero { min-height: 540px; } .hero-inner { padding-block: 72px; } .hero h1 { letter-spacing: -1px; } .hero-stats { gap: 16px; } .hero-stats div { padding-right: 16px; } }
@media (prefers-reduced-motion: reduce) { .hero-video { display: none; } }
</style>
