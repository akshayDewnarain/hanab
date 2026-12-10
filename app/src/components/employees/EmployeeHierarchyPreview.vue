<template>
    <section class="rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
        <h2 class="m-0 flex items-center gap-2 text-base font-semibold text-list-text">
            <Icon class="size-5 text-primary" icon="material-symbols:account-tree-outline-rounded" />
            {{ t('EMPLOYEE_PROFILE_POSITION') }}
        </h2>
        <div class="mt-4 flex flex-col items-center">
            <router-link
                v-if="manager"
                class="flex w-full max-w-xs items-center gap-3 rounded-xl border border-list-border bg-list-surface px-3 py-2.5 hover:bg-list-row-hover"
                :to="{ name: 'admin-employees-detail', params: { id: String(manager.id) } }"
            >
                <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-light text-xs font-bold text-emphasis">
                    <img v-if="manager.photo" :alt="manager.name" class="size-full object-cover" :src="manager.photo" />
                    <span v-else>{{ manager.initials }}</span>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-list-text">{{ manager.name }}</span>
                    <span v-if="manager.role" class="block truncate text-xs text-list-text-muted">{{ manager.role }}</span>
                </span>
            </router-link>
            <p v-else class="m-0 text-sm text-list-text-muted">{{ t('EMPLOYEE_MANAGER_PLACEHOLDER') }}</p>
            <span v-if="manager" class="my-1 h-6 w-px bg-list-border" aria-hidden="true" />
            <div class="flex w-full max-w-xs items-center gap-3 rounded-xl border border-primary bg-primary-light/40 px-3 py-2.5">
                <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-light text-xs font-bold text-emphasis">
                    <img v-if="photo" :alt="name" class="size-full object-cover" :src="photo" />
                    <span v-else>{{ initials }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold text-list-text">{{ name }}</span>
                    <span v-if="role" class="block truncate text-xs text-list-text-muted">{{ role }}</span>
                </span>
                <span class="shrink-0 rounded-full bg-list-surface px-2 py-0.5 text-[11px] font-semibold text-emphasis">{{ t('EMPLOYEE_PROFILE_CURRENT') }}</span>
            </div>
        </div>
    </section>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'EmployeeHierarchyPreview' });

    defineProps<{
        name: string;
        initials: string;
        photo: string | null;
        role: string | null;
        manager: { id: number; name: string; role: string | null; initials: string; photo: string | null } | null;
    }>();

    const { t } = useI18n();
</script>
