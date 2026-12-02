<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ productId: number }>();
const page = usePage<{ wishlistIds?: number[] }>();
const saved = computed(() => (page.props.wishlistIds ?? []).includes(props.productId));
const busy = ref(false);

function toggle() {
    const options = { preserveScroll: true, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } };
    if (saved.value) router.delete(`/wishlist/${props.productId}`, options);
    else router.put(`/wishlist/${props.productId}`, {}, options);
}
</script>

<template>
    <button type="button" class="wishlist-heart" :class="{ 'is-saved': saved }" :aria-label="$t(saved ? 'wishlist.remove' : 'wishlist.save')" :aria-pressed="saved" :disabled="busy" @click="toggle">
        <Heart :size="18" :fill="saved ? 'currentColor' : 'none'" />
    </button>
</template>

<style scoped>
.wishlist-heart { display: grid; place-items: center; width: 36px; height: 36px; border: 0; border-radius: 50%; background: var(--color-card); color: var(--color-wishlist-icon); cursor: pointer; box-shadow: 0 1px 5px var(--color-wishlist-shadow); }
.wishlist-heart.is-saved { color: var(--color-wishlist-heart); }
.wishlist-heart:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }
.wishlist-heart:disabled { opacity: .6; cursor: wait; }
</style>
