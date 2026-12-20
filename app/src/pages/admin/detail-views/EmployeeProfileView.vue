<template>
    <section class="relative h-full overflow-hidden bg-list-canvas" :aria-label="t('EMPLOYEE_PROFILE')">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 z-30 h-4 bg-gradient-to-b from-list-canvas to-transparent"></div>
        <div class="h-full overflow-y-auto px-4 pt-4 pb-4 xl:px-6">
        <div v-if="loading" class="flex min-h-64 items-center justify-center">
            <span
                class="size-10 animate-spin rounded-full border-2 border-list-border border-t-primary motion-reduce:animate-none"
                role="status"
                :aria-label="t('EMPLOYEE_PROFILE_LOADING')"
            />
        </div>
        <p v-else-if="!employee" class="m-0 text-sm font-medium text-list-text">{{ t('EMPLOYEE_PROFILE_UNAVAILABLE') }}</p>
        <div v-else class="mx-auto flex w-full max-w-6xl flex-col gap-4">
            <EmployeeProfileHeader
                :active="employee.is_active"
                :business-email="employee.business_email"
                :business-phone="employee.business_phone"
                :can-edit="canEdit"
                :employee-id="employee.id"
                :initials="initials"
                :location="employee.employee_location?.name ?? null"
                :name="name"
                :organization-level="employee.organization_level?.name ?? null"
                :photo="photo"
                :role="employee.employee_role?.name ?? null"
                @back="goBack"
            />
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1.55fr)_minmax(18rem,1fr)]">
                <div class="flex min-w-0 flex-col gap-4">
                    <section v-if="employee.introduction" class="rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
                        <h2 class="m-0 flex items-center gap-2 text-base font-semibold text-list-text">
                            <Icon class="size-5 text-primary" icon="material-symbols:person-outline-rounded" />
                            {{ t('EMPLOYEE_PROFILE_ABOUT', { name: employee.first_name }) }}
                        </h2>
                        <p class="m-0 mt-3 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ employee.introduction }}</p>
                    </section>
                    <EmployeeExpertiseSection :can-edit="canEdit" :employee-id="employee.id" :skills="employee.skills ?? []" />
                    <EmployeeCertificatesSection :can-edit="canEdit" :certificates="employee.certificates ?? []" :employee-id="employee.id" />
                </div>
                <div class="flex min-w-0 flex-col gap-4">
                    <EmployeeBusinessInformation
                        :location="employee.employee_location?.name ?? null"
                        :manager="manager"
                        :organization-level="employee.organization_level?.name ?? null"
                        :role="employee.employee_role?.name ?? null"
                    />
                    <EmployeeHierarchyPreview
                        :initials="initials"
                        :manager="hierarchyManager"
                        :name="name"
                        :photo="photo"
                        :role="employee.employee_role?.name ?? null"
                    />
                    <EmployeeDirectReports v-if="reports.length" :reports="reports" />
                    <section v-if="employee.business_email || employee.business_phone || employee.employee_location?.name" class="rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
                        <h2 class="m-0 flex items-center gap-2 text-base font-semibold text-list-text">
                            <Icon class="size-5 text-primary" icon="material-symbols:call-outline-rounded" />
                            {{ t('EMPLOYEE_PROFILE_CONTACT') }}
                        </h2>
                        <dl class="m-0 mt-3 divide-y divide-list-border">
                            <div v-if="employee.business_email" class="grid grid-cols-[7.5rem_minmax(0,1fr)_auto] items-center gap-2 py-2.5">
                                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_EMAIL_ACTION') }}</dt>
                                <dd class="m-0 truncate text-sm font-semibold">
                                    <a class="text-list-text hover:text-emphasis" :href="`mailto:${employee.business_email}`">{{ employee.business_email }}</a>
                                </dd>
                                <button type="button" class="cursor-pointer text-list-text-muted hover:text-list-text" :aria-label="t('EMPLOYEE_PROFILE_COPY')" @click="copy(employee.business_email)">
                                    <Icon class="size-4" icon="material-symbols:content-copy-outline-rounded" />
                                </button>
                            </div>
                            <div v-if="employee.business_phone" class="grid grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-2.5">
                                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_CALL') }}</dt>
                                <dd class="m-0 text-sm font-semibold">
                                    <a class="text-list-text hover:text-emphasis" :href="`tel:${employee.business_phone}`">{{ employee.business_phone }}</a>
                                </dd>
                            </div>
                            <div v-if="employee.employee_location?.name" class="grid grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-2.5">
                                <dt class="text-sm text-list-text-muted">{{ t('EMPLOYEE_PROFILE_LOCATION') }}</dt>
                                <dd class="m-0 text-sm font-semibold text-list-text">{{ employee.employee_location.name }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>
        </div>
        </div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-4 bg-gradient-to-t from-list-canvas to-transparent"></div>
    </section>
</template>

<script lang="ts" setup>
    import { computed, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import type { EmployeeDirectReport, EmployeeRecord } from '@/modules/types/support/models/EmployeeRecord.ts';
    import EmployeeProfileHeader from '@/components/employees/EmployeeProfileHeader.vue';
    import EmployeeBusinessInformation from '@/components/employees/EmployeeBusinessInformation.vue';
    import EmployeeDirectReports from '@/components/employees/EmployeeDirectReports.vue';
    import EmployeeExpertiseSection from '@/components/employees/EmployeeExpertiseSection.vue';
    import EmployeeCertificatesSection from '@/components/employees/EmployeeCertificatesSection.vue';
    import EmployeeHierarchyPreview from '@/components/employees/EmployeeHierarchyPreview.vue';

    defineOptions({ name: 'EmployeeProfileView' });

    const { t } = useI18n();
    const route = useRoute();
    const router = useRouter();
    const auth = useAuthStore();
    const employee = ref<EmployeeRecord | null>(null);
    const loading = ref(true);

    const canEdit = computed(() => auth.hasPermission('update employees'));
    const name = computed(() => (employee.value ? `${employee.value.first_name} ${employee.value.last_name}` : ''));
    const initials = computed(() => {
        if (employee.value?.initials) return employee.value.initials;
        const person = employee.value;
        if (!person) return '';
        return `${person.first_name.charAt(0)}${person.last_name.charAt(0)}`.toUpperCase();
    });
    const photo = computed(() => employee.value?.image?.thumb_url || employee.value?.image?.url || null);
    const manager = computed(() => {
        const person = employee.value?.manager;
        if (!person) return null;
        return {
            id: person.id,
            name: `${person.first_name} ${person.last_name}`,
            role: person.role,
        };
    });
    const hierarchyManager = computed(() => {
        const person = employee.value?.manager;
        if (!person) return null;
        const stored = person.initials?.trim() ?? '';
        return {
            id: person.id,
            name: `${person.first_name} ${person.last_name}`.trim(),
            role: person.role,
            initials: stored || `${person.first_name.charAt(0)}${person.last_name.charAt(0)}`.toUpperCase(),
            photo: person.photo_url ?? null,
        };
    });
    const reports = computed<EmployeeDirectReport[]>(() => employee.value?.direct_reports ?? []);
    async function copy(value: string): Promise<void> {
        try {
            await navigator.clipboard.writeText(value);
        } catch {
            return;
        }
    }

    async function load(id: number): Promise<void> {
        loading.value = true;
        employee.value = null;
        try {
            const response = await http.get<{ data: EmployeeRecord }>(`employees/${id}`);
            employee.value = response.data.data;
        } catch {
            employee.value = null;
        } finally {
            loading.value = false;
        }
    }

    function goBack(): void {
        if (window.history.state?.back) {
            router.back();
            return;
        }
        void router.push({ name: 'admin-employees-overview' });
    }

    watch(
        () => Number(route.params.id),
        (id) => {
            if (Number.isFinite(id)) void load(id);
        },
        { immediate: true },
    );
</script>
