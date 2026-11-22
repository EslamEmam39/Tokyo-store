<script setup lang="ts">
const benefits = [
    { title: 'Shipping', description: 'Delivery details will be available when you place your order.', icon: '/images/storefront/shipping.svg' },
    { title: 'Payment', description: 'Payment options will be shown at checkout.', icon: '/images/storefront/payment.svg' },
    { title: 'Customer Support', description: 'We are here to help with your shopping experience.', icon: '/images/storefront/support.svg' },
];
</script>

<template>
    <section class="benefits" aria-label="Store services">
        <div class="benefits-grid storefront-container">
            <div v-for="benefit in benefits" :key="benefit.title" class="benefit">
                <div class="benefit-icon"><img :src="benefit.icon" alt=""></div>
                <div>
                    <h2>{{ benefit.title }}</h2>
                    <p>{{ benefit.description }}</p>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.benefits { background: var(--store-color-white); border-bottom: 1px solid var(--store-color-border); padding-block: 40px; }
.benefits-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; }
.benefit { display: flex; align-items: flex-start; gap: 14px; padding: 12px; }
.benefit-icon { display: grid; flex-shrink: 0; place-items: center; width: 44px; height: 44px; margin-top: 2px; background: #f5f5f5; border-radius: 6px; }
.benefit-icon img { display: block; }
.benefit h2 { color: #171717; font-family: var(--store-font-heading); font-size: 16px; font-weight: 700; line-height: 20px; letter-spacing: -.32px; }
.benefit p { padding-top: 4px; color: var(--store-color-muted); font-size: 12px; line-height: 1.625; }
@media (max-width: 700px) { .benefits-grid { grid-template-columns: 1fr; gap: 12px; } .benefits { padding-block: 24px; } }
</style>
