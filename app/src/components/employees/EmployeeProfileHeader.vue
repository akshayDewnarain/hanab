<template>
    <header class="relative isolate overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_42%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
        <svg class="pointer-events-none absolute inset-y-0 right-0 z-0 h-full w-[58%] max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true">
            <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
            <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
        </svg>
        <div class="relative z-[1]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button
                    type="button"
                    class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-lg text-sm font-medium text-list-text hover:text-emphasis"
                    @click="emit('back')"
                >
                    <Icon class="size-4" icon="material-symbols:arrow-back-rounded" />
                    {{ t('EMPLOYEE_BACK') }}
                </button>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <HelpTrigger context="employees.profile" />
                    <router-link
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text hover:bg-list-row-hover"
                        :to="{ name: 'admin-organogram', query: { view: 'management', focus: `employee-${employeeId}` } }"
                    >
                        <Icon class="size-4" icon="material-symbols:account-tree-outline-rounded" />
                        {{ t('EMPLOYEE_VIEW_ORGANOGRAM') }}
                    </router-link>
                    <a
                        v-if="businessEmail"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text hover:bg-list-row-hover"
                        :href="`mailto:${businessEmail}`"
                    >
                        <Icon class="size-4" icon="material-symbols:mail-outline-rounded" />
                        {{ t('EMPLOYEE_EMAIL_ACTION') }}
                    </a>
                    <a
                        v-if="businessPhone"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text hover:bg-list-row-hover"
                        :href="`tel:${businessPhone}`"
                    >
                        <Icon class="size-4" icon="material-symbols:call-outline-rounded" />
                        {{ t('EMPLOYEE_CALL') }}
                    </a>
                    <router-link
                        v-if="canEdit"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-primary px-3 text-sm font-semibold text-on-brand hover:bg-highlight-dark"
                        :to="{ name: 'admin-employees-edit', params: { id: String(employeeId) } }"
                    >
                        <Icon class="size-4" icon="material-symbols:edit-outline-rounded" />
                        {{ t('EMPLOYEE_PROFILE_EDIT') }}
                    </router-link>
                </div>
            </div>
            <div class="mt-4 flex min-w-0 items-center gap-4">
                <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-full border border-list-border bg-primary-light text-xl font-semibold text-emphasis sm:size-24">
                    <img v-if="shownPhoto" :alt="name" :src="shownPhoto" class="size-full object-cover" @error="failed = true" />
                    <Icon v-else-if="!initials" class="size-8" icon="material-symbols:person-rounded" aria-hidden="true" />
                    <span v-else>{{ initials }}</span>
                </div>
                <div class="min-w-0">
                    <h1 class="m-0 text-2xl font-semibold tracking-tight break-words text-list-text">{{ name }}</h1>
                    <p v-if="role" class="m-0 mt-0.5 text-sm text-list-text-muted">{{ role }}</p>
                    <p class="m-0 mt-2 flex flex-wrap items-center gap-2 text-sm text-list-text">
                        <span v-if="location" class="inline-flex min-w-0 items-center gap-1">
                            <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:location-on-outline-rounded" />
                            <span class="break-words">{{ location }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold" :class="active ? 'bg-success-light text-success' : 'bg-list-canvas text-list-text-muted'">
                            <span class="size-1.5 rounded-full" :class="active ? 'bg-success' : 'bg-list-text-muted'" aria-hidden="true" />
                            {{ active ? t('GENERAL_ACTIVE') : t('EMPLOYEE_STATUS_INACTIVE') }}
                        </span>
                        <span v-if="organizationLevel" class="inline-flex items-center gap-1 rounded-full bg-list-canvas px-2 py-0.5 text-xs font-medium text-list-text">
                            <Icon class="size-3.5" icon="material-symbols:account-tree-outline-rounded" aria-hidden="true" />
                            {{ organizationLevel }}
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </header>
</template>

<script lang="ts" setup>
    import { computed, ref, watch } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import HelpTrigger from '@/components/help/HelpTrigger.vue';

    defineOptions({ name: 'EmployeeProfileHeader' });

    const props = defineProps<{
        employeeId: number;
        name: string;
        initials: string;
        photo: string | null;
        role: string | null;
        location: string | null;
        organizationLevel: string | null;
        businessEmail: string | null;
        businessPhone: string | null;
        active: boolean;
        canEdit: boolean;
    }>();

    const emit = defineEmits<{
        back: [];
    }>();

    const { t } = useI18n();
    const failed = ref(false);
    const shownPhoto = computed(() => (failed.value ? '' : props.photo || ''));

    watch(() => props.photo, () => {
        failed.value = false;
    });
</script>
