<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { MessageCircle, X } from 'lucide-vue-next';
import SpeedDial from 'primevue/speeddial';
import SocialIcon from '@/components/Storefront/SocialIcon.vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { StoreSettings } from '@/types/storeSettings';

const page = usePage<{ storeSettings: StoreSettings }>();
const { t } = useI18n();
const visible = ref(false);
const platforms = ['instagram', 'facebook', 'tiktok', 'youtube', 'x'];
const items = computed(() => {
    const settings = page.props.storeSettings;
    const links = settings.social_links.filter((link) => platforms.includes(link.platform)).map((link) => ({ label: link.platform, platform: link.platform, url: link.url, command: () => window.open(link.url, '_blank', 'noopener,noreferrer') }));
    if (settings.whatsapp) {
        const url = `https://wa.me/${settings.whatsapp.replace(/\D/g, '')}`;
        links.unshift({ label: t('contactMenu.whatsapp'), platform: 'whatsapp', url, command: () => window.open(url, '_blank', 'noopener,noreferrer') });
    }
    return links;
});
</script>

<template>
    <SpeedDial v-if="items.length" :model="items" direction="up" :aria-label="t('contactMenu.open')"
        button-class="contact-menu__trigger" class="contact-menu"
        :pt="{ list: { class: 'contact-menu__list', hidden: !visible } }" @show="visible = true"
        @hide="visible = false">
        <template #icon="{ visible: open }">
            <X v-if="open" :size="23" />
            <MessageCircle v-else :size="24" />
        </template>
        <template #item="{ item, onClick }"><a class="contact-menu__item"
                :href="typeof item.url === 'string' ? item.url : undefined" target="_blank" rel="noopener noreferrer"
                role="menuitem" tabindex="-1" :aria-label="String(item.label ?? '')" :title="String(item.label ?? '')"
                @click="onClick">
                <SocialIcon :platform="String(item.platform)" :size="21" />
            </a></template>
    </SpeedDial>
</template>

<style>
.contact-menu {
    position: fixed;
    z-index: 35;
    inset-inline-end: max(18px, env(safe-area-inset-right));
    bottom: max(18px, env(safe-area-inset-bottom));
}

.contact-menu__trigger,
.contact-menu__item {
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 50%;
    box-shadow: 0 4px 14px var(--color-contact-shadow);
    cursor: pointer;
}

.contact-menu__trigger {
    width: 52px;
    height: 52px;
    background: var(--color-primary);
    color: var(--color-primary-contrast);
}

.contact-menu__list {
    position: absolute;
    inset-inline-end: 0;
    bottom: 62px;
    display: flex;
    flex-direction: column-reverse;
    gap: 10px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.contact-menu__list[hidden] {
    display: none;
}

.contact-menu__item {
    width: 46px;
    height: 46px;
    background: var(--color-card);
    color: var(--color-contact-text);
    text-decoration: none;
    font-weight: 700;
}

.contact-menu__item:hover {
    background: var(--color-contact-hover);
}

.contact-menu__list li[data-p-active='true'] .contact-menu__item {
    outline: 3px solid var(--color-accent);
    outline-offset: 3px;
}

.contact-menu :is(button, a):focus-visible {
    outline: 3px solid var(--color-accent);
    outline-offset: 3px;
}

html[dir='rtl'] .contact-menu {
    inset-inline-end: max(18px, env(safe-area-inset-left));
}
</style>
