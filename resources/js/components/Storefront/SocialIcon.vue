<script setup lang="ts">
import { siFacebook, siInstagram, siTiktok, siWhatsapp, siX, siYoutube } from 'simple-icons/icons';
import { computed } from 'vue';

const props = defineProps<{ platform: string; size?: number }>();
const paths: Record<string, string> = {
    facebook: siFacebook.path,
    instagram: siInstagram.path,
    tiktok: siTiktok.path,
    whatsapp: siWhatsapp.path,
    x: siX.path,
    youtube: siYoutube.path
};
const path = computed(() => paths[props.platform]);
</script>

<template>
    <svg v-if="path" :width="size ?? 20" :height="size ?? 20" viewBox="0 0 24 24" fill="currentColor"
        aria-hidden="true">
        <path :d="path" />
    </svg>
</template>
