<template>
    <form class="flex flex-col bg-list-surface text-list-text" @submit.prevent="save">
        <header class="border-b border-list-border px-4 py-3">
            <h2 class="m-0 text-base font-semibold">{{ t('USERS_CHANGE_ROLE') }}</h2>
            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ user.name }}</p>
            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('USERS_CHANGE_ROLE_INTRO') }}</p>
        </header>
        <div class="px-4 py-4">
            <ChoiceDropdown v-model="roleId" :aria-label="t('USERS_ROLE')" :options="roles.map((role) => ({ value: String(role.id), label: role.name }))" />
            <p v-if="error" class="mt-2 text-sm text-list-text-muted">{{ error }}</p>
        </div>
        <footer class="flex justify-end gap-2 border-t border-list-border px-4 py-3">
            <button type="button" class="inline-flex h-10 cursor-pointer items-center rounded-full border border-list-border px-4 text-sm font-semibold" :disabled="saving" @click="dismissModal">{{ t('GENERAL_CANCEL') }}</button>
            <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-full bg-primary px-4 text-sm font-semibold text-on-brand disabled:opacity-50" :disabled="saving || roleId === ''">{{ t('GENERAL_SAVE') }}</button>
        </footer>
    </form>
</template>

<script lang="ts" setup>
    import ChoiceDropdown from '@/components/inputs/ChoiceDropdown.vue';
    import http from '@/utils/http';
    import { inject, ref } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'UserRoleModal' });

    const incoming = defineProps<{
        props: {
            user: { id: number; name: string; email: string; role_id?: number | null };
            roles: Array<{ id: number; name: string }>;
            onSaved: () => void;
        };
    }>();

    const dismissModal = inject<() => void>('dismissModal', () => undefined);
    const { t } = useI18n();
    const user = incoming.props.user;
    const roles = incoming.props.roles;
    const roleId = ref(user.role_id == null ? '' : String(user.role_id));
    const saving = ref(false);
    const error = ref('');

    async function save(): Promise<void> {
        if (saving.value || roleId.value === '') return;
        saving.value = true;
        error.value = '';
        try {
            await http.put(`users/${user.id}`, {
                name: user.name,
                email: user.email,
                role_id: Number(roleId.value),
            });
            incoming.props.onSaved();
            dismissModal();
        } catch (caught: unknown) {
            const response = (caught as { response?: { data?: { message?: string } } }).response;
            error.value = response?.data?.message || t('USERS_INVITE_FAILED');
        } finally {
            saving.value = false;
        }
    }
</script>
