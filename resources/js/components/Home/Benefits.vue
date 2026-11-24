<script setup lang="ts">
import { Headphones, ShieldCheck, Truck } from 'lucide-vue-next';

const benefits = [
    { icon: Truck, title: 'Free shipping', text: 'Orders reach your door in 3-5 working days, with free delivery on larger orders.' },
    { icon: ShieldCheck, title: 'Secure payment', text: 'Every payment is encrypted, and every pair is checked for authenticity.' },
    { icon: Headphones, title: 'Customer support', text: 'Our team is here to help with sizing, orders and returns, every day.' },
];
</script>

<template>
    <section class="benefits">
        <ul class="storefront-container benefits__list">
            <li v-for="benefit in benefits" :key="benefit.title">
                <component :is="benefit.icon" :size="20" :stroke-width="1.75" />
                <div>
                    <h3>{{ benefit.title }}</h3>
                    <p>{{ benefit.text }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>

<style scoped>
.benefits {
    border-bottom: 1px solid var(--sf-line);
    background: var(--sf-paper);
}

.benefits__list {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-block: 0;
    padding-block: 28px;
    list-style: none;
}

li {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}

h3 {
    margin: 0 0 3px;
    font-size: 13px;
    font-weight: 800;
}

p {
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--sf-muted);
}

@media (max-width: 700px) {
    .benefits__list {
        grid-template-columns: 1fr;
        gap: 18px;
    }
}
</style>
