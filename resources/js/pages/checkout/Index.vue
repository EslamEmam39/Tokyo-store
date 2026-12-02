<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Layout from '@/layouts/Storefront/Layout.vue';
import { Check, LockKeyhole } from 'lucide-vue-next';

type City = { id: number; name: string };
type Governorate = { id: number; name: string; cities: City[] };
type Item = { id: number; name: string; color: string; size: string; quantity: number; price_piasters: number; image_url: string | null; available: boolean };
type Address = { recipient_name: string; street_address: string; city_id: number; district?: string | null; building?: string | null; apartment?: string | null; delivery_notes?: string | null };
const props = defineProps<{ items: Item[]; governorates: Governorate[]; selectedCityId: number | null; subtotalPiasters: number; shippingPiasters: number | null; step: 'contact' | 'shipping' | 'delivery' | 'payment' | 'review'; contact: { email: string; phone: string }; shippingAddress: Address | null; deliveryOption: { code: string; price_piasters: number; min_days: number | null; max_days: number | null } | null; confirmationToken: string | null }>();
const contactForm = useForm({ email: props.contact.email, phone: props.contact.phone });
const deliveryForm = useForm({ method: 'standard' });
const paymentForm = useForm({ method: 'cash_on_delivery' });
const confirmationForm = useForm({ confirmation_token: props.confirmationToken ?? '' });
const page = usePage<{ errors: Record<string, string> }>();
const initialCity = props.selectedCityId ?? props.shippingAddress?.city_id ?? null;
const governorateId = ref<number | ''>(props.governorates.find((g) => g.cities.some((c) => c.id === initialCity))?.id ?? '');
const cityId = ref<number | ''>(initialCity ?? '');
const addressForm = useForm({ recipient_name: props.shippingAddress?.recipient_name ?? '', street_address: props.shippingAddress?.street_address ?? '', governorate_id: governorateId.value, city_id: cityId.value, district: props.shippingAddress?.district ?? '', building: props.shippingAddress?.building ?? '', apartment: props.shippingAddress?.apartment ?? '', delivery_notes: props.shippingAddress?.delivery_notes ?? '' });
const cities = computed(() => props.governorates.find((g) => g.id === governorateId.value)?.cities ?? []);
const selectedGovernorate = computed(() => props.governorates.find((g) => g.cities.some((city) => city.id === props.shippingAddress?.city_id)));
const selectedCity = computed(() => selectedGovernorate.value?.cities.find((city) => city.id === props.shippingAddress?.city_id));
const price = (value: number) => new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP' }).format(value / 100);
watch(() => props.selectedCityId, (value) => { cityId.value = value ?? ''; });
watch(() => props.confirmationToken, (value) => { confirmationForm.confirmation_token = value ?? ''; });
function selectGovernorate() {
    cityId.value = '';
    addressForm.governorate_id = governorateId.value;
    addressForm.city_id = '';
    router.get('/checkout', { step: 'shipping' }, { preserveState: true, preserveScroll: true });
}
function selectCity() {
    addressForm.city_id = cityId.value;
    router.get('/checkout', cityId.value ? { step: 'shipping', city_id: cityId.value } : { step: 'shipping' }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="$t('checkout.title')" />
    <Layout>
        <main class="checkout storefront-container">
            <header class="checkout__header"><small>{{ $t('checkout.eyebrow') }}</small><h1>{{ $t('checkout.title') }}</h1></header>
            <p v-if="!items.length">{{ $t('checkout.empty') }} <Link href="/products">{{ $t('checkout.shop') }}</Link></p>
            <ol v-if="items.length" class="checkout__steps" :aria-label="$t('checkout.title')">
                <li v-for="(key, index) in ['contact', 'shipping', 'delivery', 'payment', 'review']" :key="key" :class="{ active: step === key, completed: index < ['contact', 'shipping', 'delivery', 'payment', 'review'].indexOf(step) }" :aria-current="step === key ? 'step' : undefined">
                    <Link v-if="(key === 'contact' && step !== 'contact') || (key === 'shipping' && ['delivery', 'payment', 'review'].includes(step)) || (key === 'delivery' && ['payment', 'review'].includes(step)) || (key === 'payment' && step === 'review')" :href="key === 'contact' ? '/checkout' : `/checkout?step=${key}`" class="checkout__step-link"><span class="checkout__completed"><Check :size="15" aria-hidden="true" /></span>{{ $t(`checkoutSteps.${key}`) }}</Link>
                    <template v-else><span>{{ index + 1 }}</span>{{ $t(`checkoutSteps.${key}`) }}</template>
                </li>
            </ol>
            <div v-if="items.length" class="checkout__grid">
                <section class="checkout__card">
                    <form v-if="step === 'contact'" @submit.prevent="contactForm.post('/checkout/contact', { preserveScroll: true })">
                        <h2>{{ $t('checkoutSteps.contactTitle') }}</h2>
                        <label for="email">{{ $t('checkoutSteps.email') }} *</label>
                        <input id="email" v-model="contactForm.email" type="email" autocomplete="email" required maxlength="255" :aria-invalid="!!contactForm.errors.email">
                        <p v-if="contactForm.errors.email" class="checkout__error" role="alert">{{ contactForm.errors.email }}</p><p v-else>{{ $t('checkoutSteps.emailHint') }}</p>
                        <label for="phone">{{ $t('checkoutSteps.phone') }} *</label>
                        <input id="phone" v-model="contactForm.phone" type="tel" autocomplete="tel" required maxlength="30" :aria-invalid="!!contactForm.errors.phone">
                        <p v-if="contactForm.errors.phone" class="checkout__error" role="alert">{{ contactForm.errors.phone }}</p>
                        <button class="checkout__submit" type="submit" :disabled="contactForm.processing">{{ contactForm.processing ? $t('checkoutSteps.saving') : $t('checkoutSteps.continue') }} →</button>
                    </form>
                    <form v-else-if="step === 'shipping'" @submit.prevent="addressForm.post('/checkout/shipping-address', { preserveScroll: true })">
                    <h2>{{ $t('checkoutSteps.shippingTitle') }}</h2>
                    <label for="recipient">{{ $t('shippingAddress.recipient') }} *</label><input id="recipient" v-model="addressForm.recipient_name" required maxlength="255" autocomplete="name"><p v-if="addressForm.errors.recipient_name" class="checkout__error" role="alert">{{ addressForm.errors.recipient_name }}</p>
                    <label for="street">{{ $t('shippingAddress.street') }} *</label><input id="street" v-model="addressForm.street_address" required maxlength="255" autocomplete="street-address"><p v-if="addressForm.errors.street_address" class="checkout__error" role="alert">{{ addressForm.errors.street_address }}</p>
                    <p v-if="!governorates.length">{{ $t('checkout.noLocations') }}</p>
                    <template v-else>
                        <label for="governorate">{{ $t('checkout.governorate') }}</label>
                        <select id="governorate" v-model="governorateId" @change="selectGovernorate"><option value="">{{ $t('checkout.chooseGovernorate') }}</option><option v-for="g in governorates" :key="g.id" :value="g.id">{{ g.name }}</option></select>
                        <label for="city">{{ $t('checkout.city') }}</label>
                        <select id="city" v-model="cityId" :disabled="!governorateId" @change="selectCity"><option value="">{{ $t('checkout.chooseCity') }}</option><option v-for="city in cities" :key="city.id" :value="city.id">{{ city.name }}</option></select>
                        <p v-if="page.props.errors.city_id" role="alert">{{ page.props.errors.city_id }}</p>
                        <p v-if="addressForm.errors.city_id" class="checkout__error" role="alert">{{ addressForm.errors.city_id }}</p>
                        <p v-if="addressForm.errors.governorate_id" class="checkout__error" role="alert">{{ addressForm.errors.governorate_id }}</p>
                    </template>
                    <label for="district">{{ $t('shippingAddress.district') }}</label><input id="district" v-model="addressForm.district" maxlength="255">
                    <label for="building">{{ $t('shippingAddress.building') }}</label><input id="building" v-model="addressForm.building" maxlength="255">
                    <label for="apartment">{{ $t('shippingAddress.apartment') }}</label><input id="apartment" v-model="addressForm.apartment" maxlength="255">
                    <label for="delivery-notes">{{ $t('shippingAddress.notes') }}</label><textarea id="delivery-notes" v-model="addressForm.delivery_notes" maxlength="2000"></textarea>
                    <Link :href="selectedCityId ? `/checkout?city_id=${selectedCityId}` : '/checkout'">{{ $t('checkoutSteps.back') }}</Link>
                    <button type="submit" class="checkout__submit" :disabled="addressForm.processing || !governorates.length">{{ $t('shippingAddress.continue') }} →</button>
                    </form>
                    <form v-else-if="step === 'delivery'" @submit.prevent="deliveryForm.post('/checkout/delivery', { preserveScroll: true })">
                        <h2>{{ $t('deliveryMethod.title') }}</h2>
                        <label v-if="deliveryOption" class="delivery-option"><input v-model="deliveryForm.method" type="radio" value="standard" name="delivery_method"><span class="delivery-option__content"><strong>{{ $t('deliveryMethod.standard') }}</strong><small v-if="deliveryOption.min_days !== null && deliveryOption.max_days !== null">{{ $t('deliveryMethod.duration', { min: deliveryOption.min_days, max: deliveryOption.max_days }) }}</small><small v-else-if="deliveryOption.min_days !== null">{{ $t('deliveryMethod.minimum', { days: deliveryOption.min_days }) }}</small><small v-else-if="deliveryOption.max_days !== null">{{ $t('deliveryMethod.maximum', { days: deliveryOption.max_days }) }}</small></span><strong>{{ deliveryOption.price_piasters === 0 ? $t('checkout.free') : price(deliveryOption.price_piasters) }}</strong></label>
                        <p v-if="deliveryForm.errors.method" class="checkout__error" role="alert">{{ deliveryForm.errors.method }}</p>
                        <Link href="/checkout?step=shipping">{{ $t('shippingAddress.back') }}</Link>
                        <button class="checkout__submit" type="submit" :disabled="deliveryForm.processing || !deliveryOption">{{ $t('deliveryMethod.continue') }} →</button>
                    </form>
                    <form v-else-if="step === 'payment'" @submit.prevent="paymentForm.post('/checkout/payment', { preserveScroll: true })">
                        <h2>{{ $t('checkoutPayment.title') }}</h2>
                        <label class="delivery-option"><input v-model="paymentForm.method" type="radio" name="payment_method" value="cash_on_delivery"><span class="delivery-option__content"><strong>{{ $t('checkoutPayment.cash') }}</strong><small>{{ $t('checkoutPayment.cashDescription') }}</small></span></label>
                        <p v-if="paymentForm.errors.method" class="checkout__error" role="alert">{{ paymentForm.errors.method }}</p>
                        <Link href="/checkout?step=delivery">{{ $t('deliveryMethod.back') }}</Link>
                        <button class="checkout__submit" type="submit" :disabled="paymentForm.processing">{{ $t('checkoutPayment.continue') }} →</button>
                    </form>
                    <template v-else>
                        <div class="checkout__review-heading"><h2>{{ $t('checkoutReview.title') }}</h2><Link href="/checkout?step=payment">← {{ $t('checkoutPayment.back') }}</Link></div>
                        <div v-if="shippingAddress" class="checkout__review"><div class="checkout__review-title"><strong>{{ $t('checkoutPayment.address') }}</strong><Link href="/checkout?step=shipping">{{ $t('checkoutReview.edit') }}</Link></div><p>{{ shippingAddress.recipient_name }}</p><p>{{ shippingAddress.street_address }}</p><p>{{ [shippingAddress.district, shippingAddress.building, shippingAddress.apartment].filter(Boolean).join(' · ') }}</p><p>{{ [selectedCity?.name, selectedGovernorate?.name].filter(Boolean).join(' · ') }}</p><p>{{ contact.phone }}</p><p v-if="shippingAddress.delivery_notes">{{ shippingAddress.delivery_notes }}</p></div>
                        <div class="checkout__review"><div class="checkout__review-title"><strong>{{ $t('checkoutPayment.delivery') }} &amp; {{ $t('checkoutPayment.payment') }}</strong><Link href="/checkout?step=payment">{{ $t('checkoutReview.edit') }}</Link></div><p>{{ $t('checkoutReview.method') }}: {{ $t('deliveryMethod.standard') }}</p><p>{{ $t('checkoutReview.payment') }}: {{ $t('checkoutPayment.cash') }}</p><p>{{ $t('checkoutReview.email') }}: {{ contact.email }} <Link href="/checkout">{{ $t('checkoutReview.edit') }}</Link></p></div>
                        <p v-if="page.props.errors.cart || page.props.errors.checkout || confirmationForm.errors.confirmation_token" class="checkout__error" role="alert">{{ $t('orderConfirmation.changed') }}</p>
                        <form @submit.prevent="confirmationForm.post('/checkout/confirm', { preserveScroll: true })"><button type="submit" class="checkout__submit checkout__confirm" :disabled="confirmationForm.processing || !confirmationToken || items.some((item) => !item.available)"><LockKeyhole :size="15" aria-hidden="true" /> {{ confirmationForm.processing ? $t('orderConfirmation.submitting') : $t('orderConfirmation.confirm') }}<template v-if="shippingPiasters !== null"> · {{ price(subtotalPiasters + shippingPiasters) }}</template></button></form>
                        <p class="checkout__review-note">{{ $t('checkoutReview.note') }}</p>
                    </template>
                </section>
                <aside class="checkout__card">
                    <h2>{{ $t('checkout.summary') }} ({{ items.length }})</h2>
                    <div v-for="item in items" :key="item.id" class="checkout__item"><img v-if="item.image_url" :src="item.image_url" :alt="item.name"><div><strong>{{ item.name }}</strong><p>{{ item.color }} · US {{ item.size }} · × {{ item.quantity }}</p></div><strong>{{ price(item.price_piasters * item.quantity) }}</strong></div>
                    <p v-if="items.some((item) => !item.available)" role="alert">{{ $t('checkout.unavailable') }} <Link href="/cart">{{ $t('checkout.viewBag') }}</Link></p>
                    <div class="checkout__row"><span>{{ $t('checkout.subtotal') }}</span><span>{{ price(subtotalPiasters) }}</span></div>
                    <div class="checkout__row"><span>{{ $t('checkout.shipping') }}</span><span>{{ shippingPiasters === null ? $t('checkout.selectLocation') : shippingPiasters === 0 ? $t('checkout.free') : price(shippingPiasters) }}</span></div>
                    <div class="checkout__row checkout__total"><strong>{{ $t('checkout.total') }}</strong><strong>{{ shippingPiasters === null ? '—' : price(subtotalPiasters + shippingPiasters) }}</strong></div>
                </aside>
            </div>
        </main>
    </Layout>
</template>

<style scoped>
.checkout { max-width: 1040px; min-height: 65vh; padding-block: 48px 80px; }
.checkout__header { padding-bottom: 20px; margin-bottom: 30px; border-bottom: 1px solid var(--color-control-border); }
.checkout__header small { color: var(--color-subtle-text); text-transform: uppercase; letter-spacing: .1em; }
.checkout h1 { margin: 4px 0 0; font-size: 28px; text-transform: uppercase; }
.checkout__steps { display: flex; justify-content: center; padding: 0; margin: 0 auto 32px; list-style: none; }
.checkout__steps li { position: relative; flex: 1; max-width: 140px; color: var(--color-placeholder-text); font-size: 10px; text-align: center; text-transform: uppercase; }
.checkout__steps li:not(:first-child)::before { position: absolute; top: 13px; inset-inline-end: calc(50% + 20px); width: calc(100% - 40px); height: 1px; background: var(--color-step-connector); content: ''; }
.checkout__steps li.completed:not(:first-child)::before, .checkout__steps li.active:not(:first-child)::before { background: var(--color-body-text); }
.checkout__steps li span { display: grid; place-items: center; width: 28px; height: 28px; margin: 0 auto 6px; border-radius: 50%; background: var(--color-divider); }
.checkout__steps li.active { color: var(--color-body-text); font-weight: 700; }
.checkout__steps li.active span { border: 1px solid var(--color-body-text); background: var(--color-card); }
.checkout__steps li .checkout__completed { background: var(--color-body-text); color: var(--color-button-text); }
.checkout__step-link { display: block; color: var(--color-body-text); text-decoration: none; }
.checkout__step-link:hover { text-decoration: underline; }
.checkout__grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; align-items: start; }
.checkout__card { padding: 24px; border: 1px solid var(--color-control-border); border-radius: 4px; background: var(--color-card); }
.checkout__card h2 { margin: 0 0 20px; padding-bottom: 16px; border-bottom: 1px solid var(--color-divider); font-size: 14px; text-transform: uppercase; }
.checkout__card label { display: block; margin: 16px 0 6px; font-size: 12px; font-weight: 700; }
.checkout__card select, .checkout__card input, .checkout__card textarea { width: 100%; padding: 10px; border: 1px solid var(--color-input-border); background: var(--color-card); }
.checkout__card p { color: var(--color-secondary-text); font-size: 12px; }
.checkout__card .checkout__error { color: var(--color-error); }
.checkout__submit { width: 100%; margin-top: 28px; padding: 14px; background: var(--color-button-bg); color: var(--color-button-text); font-weight: 700; text-transform: uppercase; cursor: pointer; }
.checkout__submit:disabled { opacity: .6; cursor: wait; }
.checkout__card .delivery-option { display: flex; align-items: flex-start; gap: 12px; margin: 0 0 24px; padding: 18px; border: 2px solid var(--color-body-text); border-radius: 3px; cursor: pointer; }
.checkout__card .delivery-option input { width: auto; margin-top: 3px; accent-color: var(--color-body-text); }
.delivery-option__content { display: flex; flex: 1; flex-direction: column; gap: 6px; }
.delivery-option__content small { color: var(--color-secondary-text); font-weight: 400; }
.checkout__review-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--color-divider); }
.checkout__review-heading h2 { padding: 0; margin: 0; border: 0; }
.checkout__review-heading a { color: var(--color-subtle-text); font-size: 12px; }
.checkout__review { margin-bottom: 12px; padding: 16px; border: 1px solid var(--color-border); border-radius: 3px; background: var(--color-review-surface); font-size: 12px; }
.checkout__review-title { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
.checkout__review-title strong { text-transform: uppercase; }
.checkout__review a { text-decoration: underline; }
.checkout__review p { margin: 4px 0 0; }
.checkout__confirm { display: flex; align-items: center; justify-content: center; gap: 7px; }
.checkout__card .checkout__review-note { margin: 12px 0 0; color: var(--color-disabled-text); text-align: center; font-size: 11px; }
.checkout__item { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; font-size: 12px; }
.checkout__item img { width: 52px; height: 52px; object-fit: cover; }
.checkout__item div { flex: 1; }
.checkout__item p { margin: 4px 0; }
.checkout__row { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; font-size: 13px; }
.checkout__total { margin-top: 8px; padding-top: 14px; border-top: 1px solid var(--color-control-border); }
@media (max-width: 700px) { .checkout__grid { grid-template-columns: 1fr; } .checkout { padding-block: 28px 50px; } }
</style>
