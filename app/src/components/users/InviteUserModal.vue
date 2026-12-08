<template>
    <form class="flex max-h-[80vh] flex-col bg-list-surface text-list-text" @submit.prevent="submit">
        <header class="flex items-start justify-between gap-3 border-b border-list-border px-4 py-3">
            <div>
                <h2 class="m-0 text-base font-semibold">{{ t('USERS_INVITE_TITLE') }}</h2>
                <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('USERS_INVITE_INTRO') }}</p>
            </div>
            <button
                type="button"
                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-list-text-muted hover:bg-list-row-hover"
                :aria-label="t('USERS_CLOSE')"
                :disabled="submitting"
                @click="dismissModal"
            >
                <Icon icon="material-symbols:close-rounded" class="size-5" />
            </button>
        </header>

        <div class="grid gap-3 overflow-y-auto px-4 py-4">
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ t('LOGIN_EMAIL') }}</span>
                <input
                    v-model="email"
                    required
                    type="email"
                    autocomplete="off"
                    class="h-10 rounded-lg border border-list-border bg-transparent px-3 focus-visible:outline-2 focus-visible:outline-primary"
                />
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ t('INVITATION_FULL_NAME') }}</span>
                <input v-model="name" type="text" class="h-10 rounded-lg border border-list-border bg-transparent px-3 focus-visible:outline-2 focus-visible:outline-primary" />
                <span class="text-xs text-list-text-muted">{{ t('USERS_INVITE_NAME_HELP') }}</span>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ t('USERS_ROLE') }}</span>
                <ChoiceDropdown v-model="roleId" :placeholder="t('USERS_CHOOSE_ROLE')" :options="roleOptions" />
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ t('USERS_EMPLOYEE') }}</span>
                <ChoiceDropdown v-model="employeeId" :options="employeeOptions" />
            </label>
            <p v-if="accountExists" class="m-0 rounded-lg border border-list-border bg-list-canvas px-3 py-2 text-sm">
                {{ t('USERS_ACCOUNT_EXISTS') }}
                <button type="button" class="ml-2 font-semibold text-primary" @click="viewAccount">{{ t('USERS_ACCOUNT_VIEW') }}</button>
            </p>
            <p v-else-if="error" class="m-0 text-sm text-list-text-muted">{{ error }}</p>
        </div>

        <footer class="flex justify-end gap-2 border-t border-list-border px-4 py-3">
            <button type="button" class="inline-flex h-10 cursor-pointer items-center rounded-full border border-list-border px-4 text-sm font-semibold disabled:opacity-50" :disabled="submitting" @click="dismissModal">
                {{ t('GENERAL_CANCEL') }}
            </button>
            <button type="submit" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-full bg-primary px-4 text-sm font-semibold text-on-brand disabled:cursor-not-allowed disabled:opacity-50" :disabled="submitting || roleId === ''">
                <Icon v-if="submitting" icon="material-symbols:progress-activity" class="size-4 animate-spin" />
                {{ submitting ? t('USERS_INVITE_SENDING') : t('USERS_INVITE') }}
            </button>
        </footer>
    </form>
</template>

<script lang="ts" setup>
    import ChoiceDropdown from '@/components/inputs/ChoiceDropdown.vue';
    import http from '@/utils/http';
    import { Icon } from '@iconify/vue';
    import { computed, inject, ref } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'InviteUserModal' });

    interface RoleOption { id: number; name: string }
    interface EmployeeOption { id: number; first_name: string; last_name: string }
    interface PendingPayload {
        email: string;
        status: string;
        expires_at?: string | null;
        invitation_id: number;
        role_name?: string | null;
    }

    const incoming = defineProps<{
        props: {
            roles: RoleOption[];
            employees: EmployeeOption[];
            preset: { email?: string; name?: string; roleId?: string; employeeId?: string } | null;
            onCreated: () => void;
            onPending: (payload: PendingPayload) => void;
            onAccount: (email: string) => void;
        };
    }>();

    const dismissModal = inject<() => void>('dismissModal', () => undefined);
    const { t } = useI18n();
    const email = ref(incoming.props.preset?.email ?? '');
    const name = ref(incoming.props.preset?.name ?? '');
    const roleId = ref(incoming.props.preset?.roleId ?? '');
    const employeeId = ref(incoming.props.preset?.employeeId ?? '');
    const submitting = ref(false);
    const error = ref('');
    const accountExists = ref(false);

    const roleOptions = computed(() => incoming.props.roles.map((role) => ({ value: String(role.id), label: role.name })));
    const employeeOptions = computed(() => [
        { value: '', label: t('USERS_NO_EMPLOYEE') },
        ...incoming.props.employees.map((employee) => ({
            value: String(employee.id),
            label: `${employee.first_name} ${employee.last_name}`,
        })),
    ]);

    function viewAccount(): void {
        incoming.props.onAccount(email.value);
        dismissModal();
    }

    async function submit(): Promise<void> {
        if (submitting.value || roleId.value === '') return;
        submitting.value = true;
        error.value = '';
        accountExists.value = false;
        try {
            await http.post('users', {
                email: email.value,
                name: name.value || null,
                role_id: Number(roleId.value),
                employee_id: employeeId.value ? Number(employeeId.value) : null,
            });
            incoming.props.onCreated();
            dismissModal();
        } catch (caught: unknown) {
            const response = (caught as { response?: { status?: number; data?: { code?: string; message?: string; data?: PendingPayload } } }).response;
            if (response?.status === 409 && response.data?.code === 'INVITATION_ALREADY_PENDING' && response.data.data) {
                incoming.props.onPending(response.data.data);
                return;
            }
            if (response?.status === 409 && response.data?.code === 'ACCOUNT_ALREADY_EXISTS') {
                accountExists.value = true;
                return;
            }
            if (response?.status === 429) {
                error.value = t('USERS_RATE_LIMITED');
                return;
            }
            error.value = response?.data?.message || t('USERS_INVITE_FAILED');
        } finally {
            submitting.value = false;
        }
    }
</script>
