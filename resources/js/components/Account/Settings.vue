<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Eye, EyeOff, LockKeyhole, LogOut } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const emit = defineEmits<{ signout: [] }>();
const { t } = useI18n();
const page = usePage<{ flash?: { status?: string } }>();
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const visible = ref({ current_password: false, password: false, password_confirmation: false });
const deleteDialog = ref<HTMLDialogElement | null>(null);
const deleteForm = useForm({ password: '' });
function submit() { form.post('/account/password', { preserveScroll: true, onFinish: () => form.reset('current_password', 'password', 'password_confirmation') }); }
function closeDelete() { if (!deleteForm.processing) { deleteDialog.value?.close(); deleteForm.reset(); deleteForm.clearErrors(); } }
function deleteAccount() { deleteForm.delete('/account', { errorBag: 'deleteAccount', onSuccess: () => deleteDialog.value?.close(), onFinish: () => deleteForm.reset('password') }); }
</script>

<template>
    <section class="account-settings" aria-labelledby="settings-title">
        <h2 id="settings-title">{{ t('accountSettings.title') }}</h2>
        <p class="settings-description">{{ t('accountSettings.description') }}</p>
        <p v-if="page.props.flash?.status === 'password_updated'" class="settings-success" role="status">{{ t('accountSettings.success') }}</p>
        <div class="settings-card">
            <h3 class="settings-card-title"><LockKeyhole :size="16" aria-hidden="true" />{{ t('accountSettings.passwordTitle') }}</h3>
            <form @submit.prevent="submit">
                <div v-for="field in (['current_password', 'password', 'password_confirmation'] as const)" :key="field" class="settings-field">
                    <label :for="field">{{ t(field === 'current_password' ? 'accountSettings.current' : field === 'password' ? 'accountSettings.newPassword' : 'accountSettings.confirm') }} *</label>
                    <div class="settings-input"><input :id="field" v-model="form[field]" :type="visible[field] ? 'text' : 'password'" :autocomplete="field === 'current_password' ? 'current-password' : 'new-password'" :minlength="field === 'current_password' ? undefined : 8" required><button type="button" :aria-label="t(visible[field] ? 'resetPage.hide' : 'resetPage.show')" :aria-pressed="visible[field]" @click="visible[field] = !visible[field]"><EyeOff v-if="visible[field]" :size="16"/><Eye v-else :size="16"/></button></div>
                    <p v-if="form.errors[field]" class="settings-error" role="alert">{{ form.errors[field] }}</p>
                    <p v-if="field === 'password'" class="settings-hint">{{ t('accountSettings.hint') }}</p>
                </div>
                <button type="submit" class="settings-submit" :disabled="form.processing">{{ t(form.processing ? 'accountSettings.updating' : 'accountSettings.update') }}</button>
            </form>
        </div>
        <div class="settings-card"><h3 class="settings-card-title"><LogOut :size="16" aria-hidden="true" />{{ t('accountSettings.sessionTitle') }}</h3><p class="settings-description">{{ t('accountSettings.sessionDescription') }}</p><button type="button" class="settings-signout" @click="emit('signout')">{{ t('accountSettings.signOut') }}</button></div>
        <div class="settings-card settings-danger"><h3 class="settings-card-title"><AlertTriangle :size="16" aria-hidden="true" />{{ t('accountDeletion.title') }}</h3><p class="settings-description">{{ t('accountDeletion.description') }}</p><button type="button" class="settings-delete" @click="deleteDialog?.showModal()">{{ t('accountDeletion.button') }}</button></div>
        <dialog ref="deleteDialog" class="delete-dialog" aria-labelledby="delete-title" aria-describedby="delete-description" @cancel.prevent="closeDelete" @click.self="closeDelete">
            <h3 id="delete-title">{{ t('accountDeletion.confirmTitle') }}</h3>
            <p id="delete-description">{{ t('accountDeletion.confirmDescription') }}</p>
            <form @submit.prevent="deleteAccount">
                <label for="delete-password">{{ t('accountSettings.current') }}</label>
                <input id="delete-password" v-model="deleteForm.password" type="password" autocomplete="current-password" required autofocus>
                <p v-if="deleteForm.errors.password" class="settings-error" role="alert">{{ deleteForm.errors.password }}</p>
                <div class="delete-actions"><button type="button" :disabled="deleteForm.processing" @click="closeDelete">{{ t('profileEdit.cancel') }}</button><button type="submit" :disabled="deleteForm.processing">{{ t(deleteForm.processing ? 'accountDeletion.deleting' : 'accountDeletion.button') }}</button></div>
            </form>
        </dialog>
    </section>
</template>

<style scoped>
.account-settings { padding: 28px; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-card); }
.account-settings h2 { margin: 0; font-size: 20px; font-weight: 800; text-transform: uppercase; }
.settings-description { margin: 8px 0 0; color: var(--color-text-muted); font-size: 13px; }
.settings-card { margin-top: 24px; padding: 20px; border: 1px solid var(--color-border); border-radius: 4px; }
.settings-card h3 { margin: 0 0 16px; font-size: 12px; font-weight: 800; text-transform: uppercase; }
.settings-card .settings-card-title { display: flex; align-items: center; gap: 8px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border); }
.settings-danger { border-color: var(--color-account-danger-border); background: var(--color-account-danger-bg); color: var(--color-account-danger); }
.settings-danger .settings-card-title { border-color: var(--color-account-danger-divider); }
.settings-danger .settings-description { color: var(--color-account-danger); }
.settings-delete { margin-top: 18px; padding: 11px 16px; border: 0; background: var(--color-account-danger); color: var(--color-button-text); font-size: 12px; font-weight: 700; text-transform: uppercase; }
.settings-delete:disabled { opacity: .65; cursor: not-allowed; }
.delete-dialog { width: min(420px, calc(100% - 32px)); margin: auto; padding: 24px; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-card); color: var(--color-body-text); }
.delete-dialog::backdrop { background: var(--color-dialog-overlay); backdrop-filter: blur(2px); }
.delete-dialog h3 { margin: 0; color: var(--color-account-danger); font-size: 16px; font-weight: 800; }
.delete-dialog p { margin: 12px 0; color: var(--color-account-focus); font-size: 13px; line-height: 1.6; }
.delete-dialog label { display: block; margin: 16px 0 6px; font-size: 12px; font-weight: 700; }
.delete-dialog input { width: 100%; padding: 10px; border: 1px solid var(--color-input-border); }
.delete-dialog .settings-error { color: var(--color-account-danger); }
.delete-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
.delete-actions button { padding: 10px 14px; border: 1px solid var(--color-input-border); background: var(--color-card); font-size: 12px; font-weight: 700; }
.delete-actions button[type=submit] { border-color: var(--color-account-danger); background: var(--color-account-danger); color: var(--color-button-text); }
.delete-actions button:disabled { opacity: .6; }
.settings-field { margin-top: 16px; }
.settings-field label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 700; }
.settings-input { display: flex; align-items: center; border: 1px solid var(--color-input-border); }
.settings-input:focus-within { outline: 2px solid var(--color-account-focus); }
.settings-input input { flex: 1; min-width: 0; padding: 10px; border: 0; outline: 0; }
.settings-input button { padding: 8px 10px; color: var(--color-secondary-text); }
.settings-hint { margin-top: 6px; color: var(--color-text-muted); font-size: 12px; }
.settings-error { margin-top: 6px; color: var(--color-account-danger); font-size: 12px; }
.settings-success { margin-top: 16px; padding: 12px; background: var(--color-account-success-bg); color: var(--color-account-success-text); font-size: 13px; }
.settings-submit, .settings-signout { margin-top: 18px; padding: 11px 16px; border: 1px solid var(--color-body-text); background: var(--color-body-text); color: var(--color-button-text); font-size: 12px; font-weight: 700; text-transform: uppercase; }
.settings-submit:disabled { opacity: .6; }
.settings-signout { background: var(--color-card); color: var(--color-body-text); }
</style>
