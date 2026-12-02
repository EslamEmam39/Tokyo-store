<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Camera, Check, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ name: string; email: string; phone: string | null; avatarUrl: string | null }>();
const emit = defineEmits<{ close: [] }>();
const { t } = useI18n();
const form = useForm<{ name: string; phone: string; avatar: File | null; remove_avatar: boolean }>({ name: props.name, phone: props.phone ?? '', avatar: null, remove_avatar: false });
const temporaryUrl = ref<string | null>(null);
const preview = computed(() => temporaryUrl.value ?? (form.remove_avatar ? null : props.avatarUrl));
const initial = computed(() => Array.from(form.name.trim())[0]?.toLocaleUpperCase() ?? '');

function clearPreview() { if (temporaryUrl.value) URL.revokeObjectURL(temporaryUrl.value); temporaryUrl.value = null; }
function choosePhoto(event: Event) {
    clearPreview();
    form.avatar = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (form.avatar) { temporaryUrl.value = URL.createObjectURL(form.avatar); form.remove_avatar = false; }
}
function removePhoto() { clearPreview(); form.avatar = null; form.remove_avatar = true; }
function save() {
    form.transform(data => ({ ...data, remove_avatar: data.remove_avatar ? 1 : 0 }))
        .post('/account/profile', { forceFormData: true, preserveScroll: true, onSuccess: () => emit('close') });
}
onBeforeUnmount(clearPreview);
</script>

<template>
    <section class="edit-profile" aria-labelledby="edit-profile-title">
        <div class="edit-profile__heading"><div><h2 id="edit-profile-title">{{ t('profileEdit.title') }}</h2><p>{{ t('profileEdit.description') }}</p></div><button type="button" :aria-label="t('profileEdit.cancel')" @click="emit('close')"><X :size="18" /></button></div>
        <form @submit.prevent="save">
            <label>{{ t('profileEdit.avatar') }}</label>
            <div class="edit-profile__photo"><span class="edit-profile__avatar"><img v-if="preview" :src="preview" alt=""><span v-else>{{ initial }}</span></span><div><label class="edit-profile__upload"><Camera :size="15" /> {{ t('profileEdit.upload') }}<input type="file" accept="image/jpeg,image/png" @change="choosePhoto"></label><button v-if="preview" type="button" class="edit-profile__remove" @click="removePhoto">{{ t('profileEdit.remove') }}</button><p>{{ t('profileEdit.imageHint') }}</p></div></div>
            <p v-if="form.errors.avatar" class="edit-profile__error" role="alert">{{ form.errors.avatar }}</p>
            <label for="profile-name">{{ t('profileEdit.name') }} *</label><input id="profile-name" v-model="form.name" required maxlength="255" autocomplete="name"><p v-if="form.errors.name" class="edit-profile__error" role="alert">{{ form.errors.name }}</p>
            <label for="profile-email">{{ t('profileEdit.email') }}</label><input id="profile-email" :value="email" type="email" readonly aria-describedby="profile-email-hint"><p id="profile-email-hint" class="edit-profile__hint">{{ t('profileEdit.emailHint') }}</p>
            <label for="profile-phone">{{ t('profileEdit.phone') }}</label><input id="profile-phone" v-model="form.phone" type="tel" maxlength="30" autocomplete="tel"><p v-if="form.errors.phone" class="edit-profile__error" role="alert">{{ form.errors.phone }}</p>
            <div class="edit-profile__actions"><button type="button" :disabled="form.processing" @click="emit('close')">{{ t('profileEdit.cancel') }}</button><button type="submit" :disabled="form.processing"><Check :size="14" aria-hidden="true" />{{ t(form.processing ? 'profileEdit.saving' : 'profileEdit.save') }}</button></div>
        </form>
    </section>
</template>

<style scoped>
.edit-profile { padding: 28px; border: 1px solid var(--color-account-border); border-radius: 6px; background: var(--color-card); }
.edit-profile__heading { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--color-divider); }
.edit-profile__heading h2 { margin: 0; font-size: 17px; font-weight: 800; text-transform: uppercase; }
.edit-profile__heading p, .edit-profile__hint, .edit-profile__photo p { margin: 4px 0 0; color: var(--color-subtle-text); font-size: 12px; }
.edit-profile form > label { display: block; margin: 20px 0 7px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
.edit-profile form > input { width: 100%; padding: 10px 12px; border: 1px solid var(--color-input-border); background: var(--color-card); color: var(--color-body-text); }
.edit-profile form > input[readonly] { background: var(--color-account-readonly); color: var(--color-secondary-text); }
.edit-profile__photo { display: flex; align-items: center; gap: 16px; }
.edit-profile__avatar { display: grid; width: 58px; height: 58px; overflow: hidden; place-items: center; border-radius: 50%; background: var(--color-body-text); color: var(--color-button-text); font-weight: 700; }
.edit-profile__avatar img { width: 100%; height: 100%; object-fit: cover; }
.edit-profile__upload { display: inline-flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1px solid var(--color-input-border); font-size: 11px; font-weight: 700; cursor: pointer; }
.edit-profile__upload input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
.edit-profile__remove { display: block; margin-top: 5px; color: var(--color-account-remove); font-size: 11px; }
.edit-profile__error { margin-top: 5px; color: var(--color-account-danger); font-size: 12px; }
.edit-profile__actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--color-divider); }
.edit-profile__actions button { padding: 9px 15px; border: 1px solid var(--color-input-border); font-size: 12px; font-weight: 700; }
.edit-profile__actions button[type=submit] { display: inline-flex; align-items: center; gap: 6px; border-color: var(--color-body-text); background: var(--color-body-text); color: var(--color-button-text); }
.edit-profile__actions button:disabled { opacity: .6; }
</style>
