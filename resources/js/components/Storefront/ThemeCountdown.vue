<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

type Theme = { active_theme: string; ends_at: string | null; server_now: string };
const page = usePage<{ storeTheme?: Theme }>();
const { t } = useI18n();
const theme = computed(() => page.props.storeTheme);
const eligible = computed(() => theme.value?.active_theme === 'black-friday' && !!theme.value.ends_at);
const initialRemaining = () => Math.max(0, Date.parse(theme.value?.ends_at ?? '') - Date.parse(theme.value?.server_now ?? '')) || 0;
const remaining = ref(initialRemaining());
let timer: ReturnType<typeof setInterval> | undefined;
let baseline = 0;
let startedAt = 0;

function resetTimer() {
    baseline = initialRemaining();
    remaining.value = baseline;
    startedAt = performance.now();
}

onMounted(() => {
    resetTimer();
    watch(() => [theme.value?.ends_at, theme.value?.server_now, theme.value?.active_theme], resetTimer);
    timer = setInterval(() => { remaining.value = Math.max(0, baseline - (performance.now() - startedAt)); }, 1000);
});
onUnmounted(() => { if (timer) clearInterval(timer); });

const units = computed(() => {
    const total = Math.ceil(remaining.value / 1000);
    return [Math.floor(total / 86400), Math.floor(total / 3600) % 24, Math.floor(total / 60) % 60, total % 60].map(value => String(value).padStart(2, '0'));
});
</script>

<template>
    <div v-if="eligible" class="theme-countdown-slot">
        <div v-show="remaining > 0" class="theme-countdown" aria-live="off">
            <span class="theme-countdown__title">{{ t('themeCountdown.title') }}</span>
            <span class="theme-countdown__clock" dir="ltr" :aria-label="t('themeCountdown.remaining', { days: units[0], hours: units[1], minutes: units[2], seconds: units[3] })">
                <span>{{ units[0] }}<small>{{ t('themeCountdown.day') }}</small></span>
                <span>{{ units[1] }}<small>{{ t('themeCountdown.hour') }}</small></span>
                <span>{{ units[2] }}<small>{{ t('themeCountdown.minute') }}</small></span>
                <span>{{ units[3] }}<small>{{ t('themeCountdown.second') }}</small></span>
            </span>
            <Link href="/products" class="theme-countdown__link">{{ t('themeCountdown.shop') }}</Link>
        </div>
    </div>
</template>

<style scoped>
.theme-countdown-slot { --countdown-height: 44px; height: var(--countdown-height); background: #111; }
.theme-countdown { display: flex; align-items: center; justify-content: center; gap: 24px; height: 100%; padding-inline: 16px; color: #fff; font-size: 12px; font-weight: 700; }
.theme-countdown__clock { display: flex; gap: 10px; color: #ffc83d; font-variant-numeric: tabular-nums; white-space: nowrap; }
.theme-countdown__clock small { margin-inline-start: 2px; font-size: 10px; }
.theme-countdown__link { color: #ffc83d; text-decoration: underline; white-space: nowrap; }
.theme-countdown__link:focus-visible { outline: 2px solid #ffc83d; outline-offset: 3px; }
@media (max-width: 600px) { .theme-countdown-slot { --countdown-height: 36px; } .theme-countdown { gap: 8px; padding-inline: 8px; font-size: 10px; } .theme-countdown__clock { gap: 4px; } .theme-countdown__clock small { font-size: 9px; } }
</style>
