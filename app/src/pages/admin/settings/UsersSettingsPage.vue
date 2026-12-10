<template>
    <PageLayout>
        <div class="min-h-0 flex-1 overflow-y-auto pt-4">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-1 py-2 pb-10">
                <header class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="m-0 text-lg font-semibold text-list-text">{{ t('USERS') }}</h1>
                            <HelpTrigger context="settings.users" />
                        </div>
                        <p class="m-0 mt-1 max-w-2xl text-sm text-list-text-muted">{{ t('USERS_INTRO') }}</p>
                    </div>
                    <button
                        v-if="canInvite"
                        type="button"
                        class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-full bg-primary px-4 text-sm font-semibold text-on-brand"
                        @click="openInvite()"
                    >
                        <Icon icon="material-symbols:person-add-outline-rounded" class="size-4" />
                        {{ t('USERS_INVITE_ACTION') }}
                    </button>
                </header>

                <section class="grid gap-3 sm:grid-cols-3">
                    <UiStatCard :label="t('USERS_STAT_ACTIVE')" :value="summary.active">
                        <template #icon><Icon icon="material-symbols:verified-outline-rounded" class="size-5" /></template>
                    </UiStatCard>
                    <UiStatCard :label="t('USERS_STAT_PENDING')" :value="summary.pending_invitations" interactive @select="segment = 'invitations'">
                        <template #icon><Icon icon="material-symbols:mail-outline-rounded" class="size-5" /></template>
                    </UiStatCard>
                    <UiStatCard :label="t('USERS_STAT_DISABLED')" :value="summary.disabled">
                        <template #icon><Icon icon="material-symbols:person-off-outline-rounded" class="size-5" /></template>
                    </UiStatCard>
                </section>

                <section class="rounded-xl border border-list-border bg-list-surface shadow-sm">
                    <div class="flex flex-col gap-2 border-b border-list-border px-4 py-3 lg:flex-row lg:flex-wrap lg:items-center">
                        <div class="flex min-w-0 items-center gap-2 lg:contents">
                            <SegmentedControl v-model="segment" class="shrink-0" :label="t('USERS')" :options="segments" />
                            <label class="relative min-w-0 flex-1 sm:max-w-xs lg:order-last lg:ms-auto lg:w-64 lg:flex-none">
                                <Icon icon="material-symbols:search-rounded" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-list-text-muted" />
                                <input
                                    v-model="activeQuery"
                                    type="search"
                                    :placeholder="searchPlaceholder"
                                    :aria-label="searchPlaceholder"
                                    class="h-9 w-full rounded-lg border border-list-border bg-transparent pr-8 pl-8 text-sm transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none [&::-webkit-search-cancel-button]:hidden"
                                />
                                <button
                                    v-if="activeQuery"
                                    type="button"
                                    class="absolute top-1/2 right-1.5 inline-flex size-6 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-list-text-muted hover:bg-list-canvas hover:text-list-text focus-visible:outline-2 focus-visible:outline-primary"
                                    :aria-label="t('USERS_CLEAR_SEARCH')"
                                    @click="activeQuery = ''"
                                >
                                    <Icon icon="material-symbols:close-rounded" class="size-3.5" />
                                </button>
                            </label>
                        </div>
                        <div class="hidden min-w-0 flex-wrap items-center gap-2 sm:flex lg:flex-none">
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="statusFilter" :aria-label="t('USERS_FILTER_STATUS')" :full-width="false" :options="accountStatusOptions" :prefix="t('USERS_FILTER_STATUS')">
                                <template #leading><Icon icon="material-symbols:filter-list-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <ChoiceDropdown v-else v-model="invitationFilter" :aria-label="t('USERS_FILTER_STATUS')" :full-width="false" :options="invitationStatusOptions" :prefix="t('USERS_FILTER_STATUS')">
                                <template #leading><Icon icon="material-symbols:filter-list-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="roleFilter" :aria-label="t('USERS_FILTER_ROLE')" :full-width="false" :options="roleFilterOptions" :prefix="t('USERS_FILTER_ROLE')">
                                <template #leading><Icon icon="material-symbols:badge-outline-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <ChoiceDropdown v-else v-model="invitationRole" :aria-label="t('USERS_FILTER_ROLE')" :full-width="false" :options="roleFilterOptions" :prefix="t('USERS_FILTER_ROLE')">
                                <template #leading><Icon icon="material-symbols:badge-outline-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="sort" :aria-label="t('USERS_SORT_BY')" :full-width="false" align="right" :options="sortOptions">
                                <template #leading><Icon icon="material-symbols:sort-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <ChoiceDropdown v-else v-model="invitationSort" :aria-label="t('USERS_SORT_BY')" :full-width="false" align="right" :options="invitationSortOptions">
                                <template #leading><Icon icon="material-symbols:sort-rounded" class="size-4 shrink-0 text-list-text-muted" /></template>
                            </ChoiceDropdown>
                            <button v-if="filtersActive" type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg px-2 text-sm font-medium text-emphasis hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary" @click="clearFilters">
                                {{ t('USERS_CLEAR_FILTERS') }}
                            </button>
                        </div>
                        <div class="flex items-center gap-2 sm:hidden">
                            <button
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border px-2.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-primary"
                                :aria-expanded="mobileFiltersOpen"
                                @click="mobileFiltersOpen = !mobileFiltersOpen"
                            >
                                <Icon icon="material-symbols:filter-list-rounded" class="size-4 text-list-text-muted" />
                                {{ t('USERS_FILTERS') }}
                                <span v-if="activeFilterCount" class="inline-flex min-w-5 items-center justify-center rounded-full bg-primary-light px-1 text-xs font-semibold text-emphasis">{{ activeFilterCount }}</span>
                            </button>
                            <button v-if="filtersActive" type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg px-2 text-sm font-medium text-emphasis focus-visible:outline-2 focus-visible:outline-primary" @click="clearFilters">
                                {{ t('USERS_CLEAR_FILTERS') }}
                            </button>
                        </div>
                        <div v-if="mobileFiltersOpen" class="flex flex-col items-start gap-2 sm:hidden">
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="statusFilter" :aria-label="t('USERS_FILTER_STATUS')" :full-width="false" :options="accountStatusOptions" :prefix="t('USERS_FILTER_STATUS')" />
                            <ChoiceDropdown v-else v-model="invitationFilter" :aria-label="t('USERS_FILTER_STATUS')" :full-width="false" :options="invitationStatusOptions" :prefix="t('USERS_FILTER_STATUS')" />
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="roleFilter" :aria-label="t('USERS_FILTER_ROLE')" :full-width="false" :options="roleFilterOptions" :prefix="t('USERS_FILTER_ROLE')" />
                            <ChoiceDropdown v-else v-model="invitationRole" :aria-label="t('USERS_FILTER_ROLE')" :full-width="false" :options="roleFilterOptions" :prefix="t('USERS_FILTER_ROLE')" />
                            <ChoiceDropdown v-if="segment === 'accounts'" v-model="sort" :aria-label="t('USERS_SORT_BY')" :full-width="false" :options="sortOptions" />
                            <ChoiceDropdown v-else v-model="invitationSort" :aria-label="t('USERS_SORT_BY')" :full-width="false" :options="invitationSortOptions" />
                        </div>
                    </div>

                    <div v-if="loading" class="grid gap-2 p-4">
                        <div v-for="row in 4" :key="row" class="h-12 animate-pulse rounded-lg bg-list-canvas motion-reduce:animate-none" />
                    </div>

                    <div v-else-if="segment === 'accounts'">
                        <UiEmptyNote v-if="visibleUsers.length === 0" :title="t('USERS_EMPTY')" :hint="t('USERS_EMPTY_HINT')" />
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[40rem] text-left text-sm">
                                <thead class="text-list-text-muted">
                                    <tr>
                                        <th class="px-4 py-3 font-medium">{{ t('USERS_COL_USER') }}</th>
                                        <th class="px-4 py-3 font-medium">{{ t('USERS_ROLE') }}</th>
                                        <th class="px-4 py-3 font-medium">{{ t('USERS_STATUS') }}</th>
                                        <th class="px-4 py-3 font-medium">{{ t('USERS_COL_COLLEAGUE') }}</th>
                                        <th class="px-4 py-3 font-medium"><span class="sr-only">{{ t('USERS_COL_ACTIONS') }}</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="user in visibleUsers" :key="user.id" class="border-t border-list-border transition-colors duration-200 hover:bg-list-row-hover motion-reduce:transition-none">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-light text-xs font-semibold text-primary">{{ initials(user.name) }}</span>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-list-text">{{ user.name }}</span>
                                                    <span class="block truncate text-list-text-muted">{{ user.email }}</span>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3"><span class="inline-flex rounded-full bg-list-canvas px-2 py-0.5 text-xs font-medium">{{ roleLabel(user.role_name) }}</span></td>
                                        <td class="px-4 py-3"><span class="text-sm" :class="statusClass(user.status)">{{ statusLabel(user.status) }}</span></td>
                                        <td class="px-4 py-3 text-list-text-muted">{{ user.employee_name || '—' }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="relative inline-block">
                                            <button type="button" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg hover:bg-list-canvas" :aria-label="t('USERS_ACTIONS')" @click.stop="toggleMenu(user.id)">
                                                <Icon icon="material-symbols:more-vert" class="size-5" />
                                            </button>
                                            <div v-if="openMenu === user.id" class="absolute right-0 z-20 mt-1 w-52 rounded-xl border border-list-border bg-list-surface p-1 text-left shadow-md">
                                                    <button v-if="canUpdate" type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover" @click="changeRole(user)">{{ t('USERS_CHANGE_ROLE') }}</button>
                                                    <button v-if="canUpdate && user.status !== 'disabled'" type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover" @click="confirmDisable(user)">{{ t('USERS_DISABLE') }}</button>
                                                    <button v-if="canUpdate && user.status === 'disabled'" type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover" @click="enable(user)">{{ t('USERS_ENABLE') }}</button>
                                            </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-else>
                        <UiEmptyNote v-if="visibleInvitations.length === 0" :title="t('USERS_INVITE_EMPTY')" :hint="t('USERS_INVITE_EMPTY_HINT')" />
                        <TransitionGroup v-else tag="ul" name="invite-row" class="divide-y divide-list-border" :aria-label="t('USERS_TAB_INVITATIONS')">
                            <li
                                v-for="invitation in visibleInvitations"
                                :key="invitation.id"
                                class="flex flex-col gap-3 px-4 py-3 transition-colors duration-150 hover:bg-list-row-hover motion-reduce:transition-none md:grid md:grid-cols-[minmax(14rem,1.15fr)_minmax(0,1.7fr)_auto] md:items-center md:gap-x-6"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-light text-xs font-semibold text-primary">{{ invitationInitials(invitation) }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-medium break-words text-list-text">{{ invitation.name || invitation.email }}</span>
                                        <span v-if="invitation.name" class="mt-0.5 flex min-w-0 items-start gap-1 text-sm text-list-text-muted">
                                            <Icon icon="material-symbols:mail-outline-rounded" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                            <span class="break-all">{{ invitation.email }}</span>
                                        </span>
                                    </span>
                                </div>
                                <div class="flex min-w-0 flex-wrap gap-x-4 gap-y-1 text-xs text-list-text-muted">
                                    <span v-for="fact in invitationFacts(invitation)" :key="fact.text" class="inline-flex min-w-0 items-start gap-1">
                                        <Icon :icon="fact.icon" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                        <span class="break-words">{{ fact.text }}</span>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-3 md:justify-end">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium transition-colors duration-200 motion-reduce:transition-none" :class="invitationStatusClass(invitation.status)">
                                        <Icon :icon="invitationStatusIcon(invitation.status)" class="size-3.5 shrink-0" aria-hidden="true" />
                                        {{ invitationLabel(invitation.status) }}
                                    </span>
                                    <button
                                        v-if="canUpdate && invitation.status === 'pending'"
                                        type="button"
                                        class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full border border-list-border px-3 text-sm font-medium text-list-text transition-colors duration-150 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none"
                                        :disabled="revokingId === invitation.id"
                                        :aria-busy="revokingId === invitation.id"
                                        @click="revokeInvitation(invitation)"
                                    >
                                        <Icon v-if="revokingId === invitation.id" icon="material-symbols:progress-activity" class="size-4 animate-spin motion-reduce:animate-none" />
                                        {{ t('USERS_REVOKE') }}
                                    </button>
                                    <button
                                        v-else-if="invitation.status === 'accepted' && invitation.invited_user_id"
                                        type="button"
                                        class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-full border border-list-border px-3 text-sm font-medium text-list-text transition-colors duration-150 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="viewAccount(invitation.email)"
                                    >
                                        {{ t('USERS_ACCOUNT_VIEW') }}
                                    </button>
                                    <button
                                        v-else-if="canInvite && (invitation.status === 'expired' || invitation.status === 'revoked')"
                                        type="button"
                                        class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-full border border-list-border px-3 text-sm font-medium text-list-text transition-colors duration-150 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="openInvite({ email: invitation.email, name: invitation.name ?? '', roleId: invitation.role_id ? String(invitation.role_id) : '' })"
                                    >
                                        {{ t('USERS_INVITE_AGAIN') }}
                                    </button>
                                </div>
                            </li>
                        </TransitionGroup>
                    </div>
                </section>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import InvitationConflictModal from '@/components/users/InvitationConflictModal.vue';
    import InviteUserModal from '@/components/users/InviteUserModal.vue';
    import UserRoleModal from '@/components/users/UserRoleModal.vue';
    import ChoiceDropdown from '@/components/inputs/ChoiceDropdown.vue';
    import HelpTrigger from '@/components/help/HelpTrigger.vue';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType';
    import { ModalType } from '@/modules/enums/support/modals/ModalType';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant';
    import { useAuthStore } from '@/stores/auth';
    import http from '@/utils/http';
    import { PageLayout, SegmentedControl, UiEmptyNote, UiStatCard } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed, onMounted, ref } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'UsersSettingsPage' });

    interface RoleOption { id: number; name: string }
    interface EmployeeOption { id: number; first_name: string; last_name: string }
    interface Account {
        id: number;
        name: string;
        email: string;
        status: string;
        role_id?: number | null;
        role_name?: string | null;
        employee_name?: string | null;
    }
    interface InvitationRow {
        id: number;
        email: string;
        name?: string | null;
        status: string;
        created_at?: string | null;
        expires_at?: string | null;
        accepted_at?: string | null;
        revoked_at?: string | null;
        role_id?: number | null;
        role_name?: string | null;
        invited_user_id?: number | null;
        invited_by_name?: string | null;
    }

    const { t, te, locale } = useI18n();
    const auth = useAuthStore();
    const modalService = useModalService();
    const toast = useToastService();
    const loading = ref(true);
    const segment = ref('accounts');
    const accountQuery = ref('');
    const invitationQuery = ref('');
    const statusFilter = ref('');
    const roleFilter = ref('');
    const invitationFilter = ref('');
    const invitationRole = ref('');
    const sort = ref('name');
    const invitationSort = ref('newest');
    const mobileFiltersOpen = ref(false);
    const openMenu = ref<number | null>(null);
    const revokingId = ref<number | null>(null);
    const users = ref<Account[]>([]);
    const invitations = ref<InvitationRow[]>([]);
    const roles = ref<RoleOption[]>([]);
    const employees = ref<EmployeeOption[]>([]);
    const summary = ref({ active: 0, pending_invitations: 0, disabled: 0 });
    const canInvite = computed(() => auth.hasPermission('create users'));
    const canUpdate = computed(() => auth.hasPermission('update users'));
    const segments = computed(() => [
        { value: 'accounts', label: t('USERS_TAB_ACCOUNTS') },
        { value: 'invitations', label: t('USERS_TAB_INVITATIONS') },
    ]);
    const activeQuery = computed({
        get: () => (segment.value === 'accounts' ? accountQuery.value : invitationQuery.value),
        set: (value: string) => {
            if (segment.value === 'accounts') accountQuery.value = value;
            else invitationQuery.value = value;
        },
    });
    const searchPlaceholder = computed(() => (segment.value === 'accounts' ? t('USERS_SEARCH_USERS') : t('USERS_SEARCH_INVITATIONS')));
    const accountStatusOptions = computed(() => [
        { value: '', label: t('USERS_FILTER_ALL_STATUSES') },
        { value: 'active', label: t('USERS_STATUS_ACTIVE') },
        { value: 'invited', label: t('USERS_STATUS_INVITED') },
        { value: 'disabled', label: t('USERS_STATUS_DISABLED') },
    ]);
    const invitationStatusOptions = computed(() => [
        { value: '', label: t('USERS_FILTER_ALL_STATUSES') },
        { value: 'pending', label: t('USERS_INVITE_PENDING') },
        { value: 'accepted', label: t('USERS_INVITE_ACCEPTED') },
        { value: 'expired', label: t('USERS_INVITE_EXPIRED') },
        { value: 'revoked', label: t('USERS_INVITE_REVOKED') },
    ]);
    const roleFilterOptions = computed(() => [
        { value: '', label: t('USERS_FILTER_ALL_ROLES') },
        ...roles.value.map((role) => ({ value: String(role.id), label: roleLabel(role.name) })),
    ]);
    const sortOptions = computed(() => [
        { value: 'name', label: t('USERS_SORT_NAME_AZ') },
        { value: 'email', label: t('USERS_SORT_EMAIL') },
    ]);
    const invitationSortOptions = computed(() => [
        { value: 'newest', label: t('USERS_SORT_NEWEST') },
        { value: 'oldest', label: t('USERS_SORT_OLDEST') },
        { value: 'expiring', label: t('USERS_SORT_EXPIRING') },
    ]);
    const filtersActive = computed(() => {
        if (segment.value === 'accounts') {
            return accountQuery.value.trim() !== '' || statusFilter.value !== '' || roleFilter.value !== '' || sort.value !== 'name';
        }
        return invitationQuery.value.trim() !== '' || invitationFilter.value !== '' || invitationRole.value !== '' || invitationSort.value !== 'newest';
    });
    const activeFilterCount = computed(() => {
        if (segment.value === 'accounts') {
            return [statusFilter.value, roleFilter.value, sort.value !== 'name' ? 'sort' : ''].filter(Boolean).length;
        }
        return [invitationFilter.value, invitationRole.value, invitationSort.value !== 'newest' ? 'sort' : ''].filter(Boolean).length;
    });

    const visibleUsers = computed(() => {
        const needle = accountQuery.value.trim().toLowerCase();
        return users.value
            .filter((user) => {
                if (statusFilter.value && user.status !== statusFilter.value) return false;
                if (roleFilter.value && String(user.role_id ?? '') !== roleFilter.value) return false;
                if (!needle) return true;
                return [user.name, user.email, user.employee_name ?? ''].join(' ').toLowerCase().includes(needle);
            })
            .slice()
            .sort((left, right) => {
                const key = sort.value === 'email' ? 'email' : 'name';
                return left[key].localeCompare(right[key], locale.value);
            });
    });

    const visibleInvitations = computed(() => {
        const needle = invitationQuery.value.trim().toLowerCase();
        return invitations.value
            .filter((invitation) => {
                if (invitationFilter.value && invitation.status !== invitationFilter.value) return false;
                if (invitationRole.value && String(invitation.role_id ?? '') !== invitationRole.value) return false;
                if (!needle) return true;
                return [invitation.email, invitation.name ?? ''].join(' ').toLowerCase().includes(needle);
            })
            .slice()
            .sort((left, right) => {
                if (invitationSort.value === 'expiring') {
                    const leftExpiry = Date.parse(left.expires_at ?? '') || Number.POSITIVE_INFINITY;
                    const rightExpiry = Date.parse(right.expires_at ?? '') || Number.POSITIVE_INFINITY;
                    return leftExpiry - rightExpiry;
                }
                const leftTime = Date.parse(left.created_at ?? '') || 0;
                const rightTime = Date.parse(right.created_at ?? '') || 0;
                return invitationSort.value === 'oldest' ? leftTime - rightTime : rightTime - leftTime;
            });
    });

    function clearFilters(): void {
        if (segment.value === 'accounts') {
            accountQuery.value = '';
            statusFilter.value = '';
            roleFilter.value = '';
            sort.value = 'name';
            return;
        }
        invitationQuery.value = '';
        invitationFilter.value = '';
        invitationRole.value = '';
        invitationSort.value = 'newest';
    }

    function roleLabel(name?: string | null): string {
        if (!name) return '—';
        const key = `GENERAL_${name.toUpperCase().replace(/-/g, '_')}`;
        return te(key) ? t(key) : name;
    }

    function statusLabel(status: string): string {
        if (status === 'active') return t('USERS_STATUS_ACTIVE');
        if (status === 'invited') return t('USERS_STATUS_INVITED');
        if (status === 'disabled') return t('USERS_STATUS_DISABLED');
        return status;
    }

    function invitationLabel(status: string): string {
        if (status === 'pending') return t('USERS_INVITE_PENDING');
        if (status === 'accepted') return t('USERS_INVITE_ACCEPTED');
        if (status === 'expired') return t('USERS_INVITE_EXPIRED');
        if (status === 'revoked') return t('USERS_INVITE_REVOKED');
        return status;
    }

    function invitationStatusIcon(status: string): string {
        if (status === 'pending') return 'material-symbols:schedule-outline-rounded';
        if (status === 'accepted') return 'material-symbols:check-circle-outline-rounded';
        if (status === 'expired') return 'material-symbols:event-busy-outline-rounded';
        return 'material-symbols:block';
    }

    function invitationStatusClass(status: string): string {
        if (status === 'pending') return 'bg-warning-light text-warning';
        if (status === 'accepted') return 'bg-success-light text-success';
        if (status === 'expired') return 'bg-error/10 text-error';
        return 'bg-list-canvas text-list-text-muted';
    }

    function invitationInitials(invitation: InvitationRow): string {
        const source = invitation.name?.trim() || invitation.email.split('@')[0] || '';
        return initials(source);
    }

    function invitationFacts(invitation: InvitationRow): Array<{ icon: string; text: string }> {
        const facts: Array<{ icon: string; text: string }> = [];
        if (invitation.role_name) {
            facts.push({ icon: 'material-symbols:shield-person-outline-rounded', text: roleLabel(invitation.role_name) });
        }
        if (invitation.status === 'accepted') {
            if (invitation.accepted_at) {
                facts.push({ icon: 'material-symbols:check-circle-outline-rounded', text: `${t('USERS_ACCEPTED_AT')} ${formatWhen(invitation.accepted_at)}` });
            } else if (invitation.created_at) {
                facts.push({ icon: 'material-symbols:calendar-today-outline-rounded', text: `${t('USERS_INVITED_AT')} ${formatWhen(invitation.created_at)}` });
            }
        } else if (invitation.status === 'revoked') {
            if (invitation.revoked_at) {
                facts.push({ icon: 'material-symbols:calendar-clock-outline-rounded', text: `${t('USERS_REVOKED_AT')} ${formatWhen(invitation.revoked_at)}` });
            }
        } else if (invitation.status === 'expired') {
            if (invitation.expires_at) {
                facts.push({ icon: 'material-symbols:event-busy-outline-rounded', text: `${t('USERS_EXPIRES_AT')} ${formatWhen(invitation.expires_at)}` });
            }
        } else {
            if (invitation.created_at) {
                facts.push({ icon: 'material-symbols:calendar-today-outline-rounded', text: `${t('USERS_INVITED_AT')} ${formatWhen(invitation.created_at)}` });
            }
            if (invitation.expires_at) {
                facts.push({ icon: 'material-symbols:calendar-clock-outline-rounded', text: `${t('USERS_EXPIRES_AT')} ${formatWhen(invitation.expires_at)}` });
            }
        }
        if (invitation.invited_by_name) {
            facts.push({ icon: 'material-symbols:person-outline-rounded', text: `${t('USERS_INVITED_BY')} ${invitation.invited_by_name}` });
        }
        return facts;
    }

    function viewAccount(email: string): void {
        segment.value = 'accounts';
        accountQuery.value = email;
    }

    function statusClass(status: string): string {
        if (status === 'active' || status === 'accepted') return 'text-primary';
        if (status === 'disabled' || status === 'revoked' || status === 'expired') return 'text-list-text-muted';
        return 'text-list-text';
    }

    function initials(name: string): string {
        return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]?.toUpperCase() ?? '').join('');
    }

    function formatWhen(value?: string | null): string {
        if (!value) return '';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }).format(date);
    }

    function toggleMenu(id: number): void {
        openMenu.value = openMenu.value === id ? null : id;
    }

    async function load(): Promise<void> {
        const [userResponse, roleResponse, employeeResponse, invitationResponse, summaryResponse] = await Promise.all([
            http.get('users', { params: { per_page: 100 } }),
            http.get('roles'),
            http.get('employees', { params: { per_page: 100 } }).catch(() => ({ data: { data: [] } })),
            http.get('user-invitations'),
            http.get('users/summary'),
        ]);
        users.value = userResponse.data.data ?? [];
        roles.value = roleResponse.data.data ?? [];
        employees.value = employeeResponse.data.data ?? [];
        invitations.value = invitationResponse.data.data ?? [];
        summary.value = summaryResponse.data.data ?? summary.value;
    }

    function openInvite(preset: { email?: string; name?: string; roleId?: string } | null = null): void {
        openMenu.value = null;
        void modalService.open({
            title: 'USERS_INVITE_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: InviteUserModal,
            bare: true,
            disableDefaultPadding: true,
            widthClass: 'w-full max-w-lg',
            panelClass: '!h-auto !rounded-2xl !border-list-border !bg-list-surface !text-list-text',
            props: {
                roles: roles.value,
                employees: employees.value,
                preset,
                onCreated: () => {
                    toast.success('USERS_INVITED');
                    void load();
                },
                onPending: (payload: { email: string; expires_at?: string | null; invitation_id: number; role_name?: string | null }) => {
                    void modalService.open({
                        title: 'USERS_PENDING_TITLE',
                        type: ModalType.SLIDE_IN_TOP_CENTER,
                        component: InvitationConflictModal,
                        bare: true,
                        disableDefaultPadding: true,
                        widthClass: 'w-full max-w-lg',
                        panelClass: '!h-auto !rounded-2xl !border-list-border !bg-list-surface !text-list-text',
                        props: {
                            ...payload,
                            onView: (email: string) => {
                                segment.value = 'invitations';
                                invitationQuery.value = email;
                            },
                            onChanged: () => {
                                void load();
                            },
                        },
                    });
                },
                onAccount: (email: string) => {
                    segment.value = 'accounts';
                    accountQuery.value = email;
                },
            },
        });
    }

    function changeRole(user: Account): void {
        openMenu.value = null;
        void modalService.open({
            title: 'USERS_CHANGE_ROLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: UserRoleModal,
            bare: true,
            disableDefaultPadding: true,
            widthClass: 'w-full max-w-md',
            panelClass: '!h-auto !rounded-2xl !border-list-border !bg-list-surface !text-list-text',
            props: {
                user,
                roles: roles.value,
                onSaved: () => {
                    toast.success('USERS_ROLE_SAVED');
                    void load();
                },
            },
        });
    }

    async function confirmDisable(user: Account): Promise<void> {
        openMenu.value = null;
        const confirmed = await modalService.open({
            title: 'USERS_DISABLE_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: { message: 'USERS_DISABLE_BODY', variant: ModalVariant.WARNING },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'USERS_DISABLE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.CONFIRM },
            ],
        });
        if (confirmed.type !== ModalResultType.ACCEPT) return;
        try {
            await http.put(`users/${user.id}`, { name: user.name, email: user.email, status: 'disabled' });
            toast.success('USERS_DISABLED_DONE');
            await load();
        } catch {
            toast.error('USERS_INVITE_FAILED');
        }
    }

    async function enable(user: Account): Promise<void> {
        openMenu.value = null;
        try {
            await http.put(`users/${user.id}`, { name: user.name, email: user.email, status: 'active' });
            toast.success('USERS_ENABLED');
            await load();
        } catch {
            toast.error('USERS_INVITE_FAILED');
        }
    }

    async function revokeInvitation(invitation: InvitationRow): Promise<void> {
        if (revokingId.value !== null) return;
        const confirmed = await modalService.open({
            title: 'USERS_REVOKE_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: { message: 'USERS_REVOKE_BODY', variant: ModalVariant.WARNING },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'USERS_REVOKE_CONFIRM', variant: ModalActionType.PRIMARY, target: ModalActionTarget.CONFIRM },
            ],
        });
        if (confirmed.type !== ModalResultType.ACCEPT) return;
        revokingId.value = invitation.id;
        try {
            await http.post(`user-invitations/${invitation.id}/revoke`);
            toast.success('USERS_REVOKED');
            await load();
        } catch {
            toast.error('USERS_REVOKE_FAILED');
        } finally {
            revokingId.value = null;
        }
    }

    onMounted(() => {
        void load().finally(() => {
            loading.value = false;
        });
    });
</script>

<style scoped>
    .invite-row-enter-active,
    .invite-row-leave-active {
        transition: opacity 200ms ease, transform 200ms ease;
    }

    .invite-row-enter-from,
    .invite-row-leave-to {
        opacity: 0;
        transform: translateY(4px);
    }

    @media (prefers-reduced-motion: reduce) {
        .invite-row-enter-active,
        .invite-row-leave-active {
            transition: none;
        }
    }
</style>
