<template>
    <section class="rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
        <h2 class="m-0 flex items-center gap-2 text-base font-semibold text-list-text">
            <Icon class="size-5 text-primary" icon="material-symbols:work-outline" />
            {{ t('EMPLOYEE_BUSINESS_INFORMATION') }}
        </h2>
        <dl class="m-0 mt-3 divide-y divide-list-border">
            <div v-if="role" class="grid grid-cols-[8.5rem_minmax(0,1fr)] items-center gap-3 py-2.5">
                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_PROFILE_ROLE') }}</dt>
                <dd class="m-0 text-sm font-semibold text-list-text">{{ role }}</dd>
            </div>
            <div v-if="location" class="grid grid-cols-[8.5rem_minmax(0,1fr)] items-center gap-3 py-2.5">
                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_PROFILE_LOCATION') }}</dt>
                <dd class="m-0 text-sm font-semibold text-list-text">{{ location }}</dd>
            </div>
            <div v-if="organizationLevel" class="grid grid-cols-[8.5rem_minmax(0,1fr)] items-center gap-3 py-2.5">
                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_ORGANIZATION_LEVEL') }}</dt>
                <dd class="m-0 text-sm font-semibold text-list-text">{{ organizationLevel }}</dd>
            </div>
            <div class="grid grid-cols-[8.5rem_minmax(0,1fr)] items-center gap-3 py-2.5">
                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_MANAGER') }}</dt>
                <dd class="m-0 text-sm font-semibold">
                    <router-link
                        v-if="manager"
                        class="text-list-text hover:text-emphasis"
                        :to="{ name: 'admin-employees-detail', params: { id: String(manager.id) } }"
                    >
                        {{ manager.name }}
                        <span v-if="manager.role" class="block text-xs font-medium text-list-text-muted">{{ manager.role }}</span>
                    </router-link>
                    <span v-else class="font-medium text-list-text-muted">{{ t('EMPLOYEE_MANAGER_PLACEHOLDER') }}</span>
                </dd>
            </div>
        </dl>
    </section>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'EmployeeBusinessInformation' });

    defineProps<{
        role: string | null;
        location: string | null;
        organizationLevel: string | null;
        manager: { id: number; name: string; role: string | null } | null;
    }>();

    const { t } = useI18n();
</script>
