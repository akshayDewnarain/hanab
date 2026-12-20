<template>
    <PageLayout :label="t('PORTAL_CREATE_TITLE')">
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-1 pt-3 pb-4">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
                <PortalPageHeader
                    :title="t('PORTAL_CREATE_TITLE')"
                    :subtitle="t('PORTAL_CREATE_HINT')"
                    icon="material-symbols:assignment-outline-rounded"
                />

                <p v-if="loadError" class="m-0 text-sm font-medium text-error" role="alert">{{ loadError }}</p>
                <div v-else-if="loading" class="grid gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(16rem,0.8fr)]">
                    <Skeleton class="h-80 rounded-2xl" />
                    <Skeleton class="h-56 rounded-2xl" />
                </div>

                <form v-else class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(16rem,0.8fr)]" @submit.prevent="onPrimary">
                    <div class="flex min-w-0 flex-col gap-4">
                        <WizardStepper
                            :steps="steps"
                            :current="step"
                            :max-reached="maxReached"
                            :label="t('PORTAL_CREATE_STEPS')"
                            :compact-label="t('PORTAL_CREATE_STEP_COMPACT', { current: step, total: steps.length, label: steps[step - 1]?.label })"
                            :current-status="t('PORTAL_CREATE_STEP_STATUS', { current: step, total: steps.length, label: steps[step - 1]?.label })"
                            @select="goToStep"
                        />

                        <section class="rounded-2xl border border-list-border bg-list-surface p-4 sm:p-5">
                            <div v-if="step === 1" class="grid gap-5">
                                <div>
                                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PORTAL_CREATE_TYPE_TITLE') }}</h2>
                                    <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('PORTAL_CREATE_TYPE_HINT') }}</p>
                                </div>
                                <fieldset class="grid gap-3 md:grid-cols-3">
                                    <legend class="sr-only">{{ t('PORTAL_TYPE_LABEL') }}</legend>
                                    <SelectableOptionCard
                                        v-for="option in typeOptions"
                                        :key="option.value"
                                        name="request_type"
                                        :value="option.value"
                                        :title="t(option.label)"
                                        :description="t(option.hint)"
                                        :icon="option.icon"
                                        :selected="form.request_type === option.value"
                                        @select="selectType"
                                    />
                                </fieldset>
                                <p v-if="errors.request_type" class="m-0 text-sm text-error" role="alert">{{ errors.request_type }}</p>

                                <div>
                                    <label class="text-sm font-medium text-list-text" for="portal-site">
                                        {{ t('SERVICE_SITE') }}
                                        <span class="text-error" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        v-if="sites.length > 5"
                                        id="portal-site-search"
                                        v-model="siteQuery"
                                        class="mt-1 h-10 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm"
                                        type="search"
                                        :placeholder="t('PORTAL_SITE_SEARCH')"
                                    />
                                    <select
                                        id="portal-site"
                                        v-model="form.service_site_id"
                                        class="mt-1 h-10 w-full rounded-lg border bg-list-surface px-3 text-sm"
                                        :class="errors.service_site_id ? 'border-error' : 'border-list-border'"
                                        :aria-invalid="Boolean(errors.service_site_id)"
                                        :aria-describedby="errors.service_site_id ? 'portal-site-error' : undefined"
                                    >
                                        <option value="">{{ t('PORTAL_SITE_PLACEHOLDER') }}</option>
                                        <option v-for="site in filteredSites" :key="site.id" :value="String(site.id)">
                                            {{ siteLabel(site) }}
                                        </option>
                                    </select>
                                    <p v-if="!sites.length" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('PORTAL_NO_SITES') }}</p>
                                    <p v-if="errors.service_site_id" id="portal-site-error" class="m-0 mt-1 text-sm text-error" role="alert">{{ errors.service_site_id }}</p>
                                </div>

                                <div v-if="selectedSite" class="rounded-xl border border-list-border bg-list-canvas px-3.5 py-3">
                                    <p class="m-0 text-sm font-semibold text-list-text">{{ selectedSite.name }}</p>
                                    <p class="m-0 mt-0.5 text-sm text-list-text-muted">{{ portalSiteAddress(selectedSite) || t('SERVICE_REQUEST_SITE_UNKNOWN') }}</p>
                                </div>
                            </div>

                            <div v-else-if="step === 2" class="grid gap-6">
                                <section class="grid gap-4">
                                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PORTAL_CREATE_DETAILS_TITLE') }}</h2>
                                    <label class="text-sm font-medium text-list-text">
                                        {{ t('SERVICE_REQUEST_SUBJECT') }}
                                        <span class="text-error" aria-hidden="true">*</span>
                                        <input
                                            v-model="form.title"
                                            maxlength="255"
                                            class="mt-1 h-10 w-full rounded-lg border bg-list-surface px-3 text-sm"
                                            :class="errors.title ? 'border-error' : 'border-list-border'"
                                            :placeholder="t('PORTAL_CREATE_SUBJECT_PLACEHOLDER')"
                                            :aria-invalid="Boolean(errors.title)"
                                        />
                                        <span v-if="errors.title" class="mt-1 block text-sm font-normal text-error" role="alert">{{ errors.title }}</span>
                                    </label>
                                    <label class="text-sm font-medium text-list-text">
                                        {{ descriptionLabel }}
                                        <span class="text-error" aria-hidden="true">*</span>
                                        <textarea
                                            v-model="form.description"
                                            maxlength="5000"
                                            rows="6"
                                            class="mt-1 w-full rounded-lg border bg-list-surface px-3 py-2 text-sm"
                                            :class="errors.description ? 'border-error' : 'border-list-border'"
                                            :placeholder="t('PORTAL_CREATE_DESCRIPTION_PLACEHOLDER')"
                                            :aria-invalid="Boolean(errors.description)"
                                        />
                                        <span class="mt-1 block text-xs font-normal text-list-text-muted">{{ t('PORTAL_CREATE_DESCRIPTION_HINT') }}</span>
                                        <span v-if="errors.description" class="mt-1 block text-sm font-normal text-error" role="alert">{{ errors.description }}</span>
                                    </label>
                                </section>

                                <section v-if="showPlanning" class="grid gap-3">
                                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PORTAL_CREATE_PLANNING_TITLE') }}</h2>
                                    <p class="m-0 text-sm text-list-text-muted">{{ t('PORTAL_CREATE_PLANNING_HINT') }}</p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="text-sm font-medium text-list-text">
                                            {{ t('PORTAL_PREFERRED_DATE') }}
                                            <span class="font-normal text-list-text-muted">{{ t('PORTAL_OPTIONAL') }}</span>
                                            <input
                                                v-model="form.preferred_service_date"
                                                type="date"
                                                :min="today"
                                                class="mt-1 h-10 w-full rounded-lg border bg-list-surface px-3 text-sm"
                                                :class="errors.preferred_service_date ? 'border-error' : 'border-list-border'"
                                            />
                                            <span v-if="errors.preferred_service_date" class="mt-1 block text-sm font-normal text-error" role="alert">{{ errors.preferred_service_date }}</span>
                                        </label>
                                        <label class="text-sm font-medium text-list-text">
                                            {{ t('PORTAL_PREFERRED_WINDOW') }}
                                            <span class="font-normal text-list-text-muted">{{ t('PORTAL_OPTIONAL') }}</span>
                                            <select v-model="form.preferred_time_window" class="mt-1 h-10 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm">
                                                <option value="">{{ t('PORTAL_WINDOW_NONE') }}</option>
                                                <option value="morning">{{ t('PORTAL_WINDOW_MORNING') }}</option>
                                                <option value="afternoon">{{ t('PORTAL_WINDOW_AFTERNOON') }}</option>
                                                <option value="evening">{{ t('PORTAL_WINDOW_EVENING') }}</option>
                                                <option value="flexible">{{ t('PORTAL_WINDOW_FLEXIBLE') }}</option>
                                            </select>
                                        </label>
                                    </div>
                                </section>

                                <section class="grid gap-3">
                                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PORTAL_CONTACT') }}</h2>
                                    <p class="m-0 text-sm text-list-text-muted">{{ t('PORTAL_CREATE_CONTACT_HINT') }}</p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="text-sm font-medium text-list-text sm:col-span-2">
                                            {{ t('PORTAL_CREATE_REPORTER') }}
                                            <span class="text-error" aria-hidden="true">*</span>
                                            <input
                                                v-model="form.reporter_name"
                                                maxlength="255"
                                                class="mt-1 h-10 w-full rounded-lg border bg-list-surface px-3 text-sm"
                                                :class="errors.reporter_name ? 'border-error' : 'border-list-border'"
                                            />
                                            <span v-if="errors.reporter_name" class="mt-1 block text-sm font-normal text-error" role="alert">{{ errors.reporter_name }}</span>
                                        </label>
                                        <label class="text-sm font-medium text-list-text">
                                            {{ t('PORTAL_CREATE_EMAIL') }}
                                            <input
                                                v-model="form.reporter_email"
                                                type="email"
                                                maxlength="255"
                                                class="mt-1 h-10 w-full rounded-lg border bg-list-surface px-3 text-sm"
                                                :class="errors.reporter_email ? 'border-error' : 'border-list-border'"
                                            />
                                            <span v-if="errors.reporter_email" class="mt-1 block text-sm font-normal text-error" role="alert">{{ errors.reporter_email }}</span>
                                        </label>
                                        <label class="text-sm font-medium text-list-text">
                                            {{ t('PORTAL_CREATE_PHONE') }}
                                            <input v-model="form.reporter_phone" maxlength="50" class="mt-1 h-10 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm" />
                                        </label>
                                    </div>
                                </section>
                            </div>

                            <div v-else class="grid gap-4">
                                <div>
                                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PORTAL_CREATE_REVIEW_TITLE') }}</h2>
                                    <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('PORTAL_CREATE_REVIEW_HINT') }}</p>
                                </div>
                                <ReviewSection
                                    :title="t('PORTAL_CREATE_REVIEW_TYPE')"
                                    icon="material-symbols:location-on-outline-rounded"
                                    :edit-label="t('PORTAL_CREATE_EDIT')"
                                    :items="reviewTypeItems"
                                    @edit="goToStep(1)"
                                />
                                <ReviewSection
                                    :title="t('PORTAL_CREATE_REVIEW_DETAILS')"
                                    icon="material-symbols:assignment-outline-rounded"
                                    :edit-label="t('PORTAL_CREATE_EDIT')"
                                    :items="reviewDetailItems"
                                    @edit="goToStep(2)"
                                />
                                <ReviewSection
                                    :title="t('PORTAL_CONTACT')"
                                    icon="material-symbols:person-outline-rounded"
                                    :edit-label="t('PORTAL_CREATE_EDIT')"
                                    :items="reviewContactItems"
                                    @edit="goToStep(2)"
                                />
                            </div>

                            <p v-if="formError" class="m-0 mt-4 text-sm font-medium text-error" role="alert">{{ formError }}</p>

                            <WizardActionFooter
                                :secondary-label="step === 1 ? t('GENERAL_CANCEL') : t('PORTAL_CREATE_PREVIOUS')"
                                :primary-label="primaryLabel"
                                :secondary-icon="step === 1 ? undefined : 'material-symbols:arrow-back-rounded'"
                                :primary-icon="step < 3 ? 'material-symbols:arrow-forward-rounded' : 'material-symbols:send-rounded'"
                                :primary-disabled="busy || (step === 3 && sites.length === 0)"
                                :busy="busy"
                                @secondary="onSecondary"
                                @primary="onPrimary"
                            />
                        </section>
                    </div>

                    <div class="flex min-w-0 flex-col gap-4">
                        <RequestSummary :title="t('PORTAL_CREATE_SUMMARY')" :items="summaryItems" />
                        <ContextualHelp
                            v-if="step < 3"
                            :title="t('PORTAL_CREATE_HELP_TITLE')"
                            :body="helpBody"
                        />
                        <ContextualHelp
                            v-else
                            :title="t('PORTAL_CREATE_NEXT_TITLE')"
                            :steps="nextSteps"
                        />
                    </div>
                </form>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, onMounted, reactive, ref, watch } from 'vue';
    import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalPageHeader from '@/components/portal/PortalPageHeader.vue';
    import WizardStepper from '@/components/portal/WizardStepper.vue';
    import SelectableOptionCard from '@/components/portal/SelectableOptionCard.vue';
    import RequestSummary from '@/components/portal/RequestSummary.vue';
    import ContextualHelp from '@/components/portal/ContextualHelp.vue';
    import WizardActionFooter from '@/components/portal/WizardActionFooter.vue';
    import ReviewSection from '@/components/portal/ReviewSection.vue';
    import { useModalService } from '@/composables/useModalService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant.ts';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { portalDate, portalRequestTypeKey, portalSiteAddress, portalTodayIso, portalWindowKey } from '@/modules/utils/portalUi';
    import type { PortalMe, PortalRequestType, PortalServiceRequest, PortalSite } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-request-create-page' });

    const { t, locale } = useI18n();
    const route = useRoute();
    const router = useRouter();
    const modalService = useModalService();
    const loading = ref(true);
    const customerName = ref('');
    const sites = ref<PortalSite[]>([]);
    const siteQuery = ref('');
    const loadError = ref('');
    const formError = ref('');
    const busy = ref(false);
    const submitted = ref(false);
    const step = ref(1);
    const maxReached = ref(1);
    const today = portalTodayIso();
    const initialType = route.query.type === 'maintenance' || route.query.type === 'general' || route.query.type === 'fault'
        ? route.query.type
        : 'fault';
    const form = reactive({
        request_type: initialType as PortalRequestType,
        service_site_id: '',
        title: '',
        description: '',
        preferred_service_date: '',
        preferred_time_window: '',
        reporter_name: '',
        reporter_email: '',
        reporter_phone: '',
    });
    const errors = reactive<Record<string, string>>({});
    const steps = computed(() => [
        { id: 1, label: t('PORTAL_STEP_LOCATION') },
        { id: 2, label: t('PORTAL_STEP_DETAILS') },
        { id: 3, label: t('PORTAL_STEP_REVIEW') },
    ]);
    const typeOptions = [
        { value: 'fault', label: 'PORTAL_TYPE_FAULT', hint: 'PORTAL_TYPE_FAULT_HINT', icon: 'material-symbols:handyman-outline-rounded' },
        { value: 'maintenance', label: 'PORTAL_TYPE_MAINTENANCE', hint: 'PORTAL_CREATE_MAINTENANCE_HINT', icon: 'material-symbols:calendar-month-outline-rounded' },
        { value: 'general', label: 'PORTAL_TYPE_GENERAL', hint: 'PORTAL_CREATE_GENERAL_HINT', icon: 'material-symbols:chat-outline-rounded' },
    ];

    const selectedSite = computed(() => sites.value.find((site) => String(site.id) === form.service_site_id) ?? null);
    const filteredSites = computed(() => {
        const query = siteQuery.value.trim().toLowerCase();
        if (!query) return sites.value;
        return sites.value.filter((site) => siteLabel(site).toLowerCase().includes(query));
    });
    const showPlanning = computed(() => form.request_type !== 'general');
    const descriptionLabel = computed(() => form.request_type === 'general' ? t('PORTAL_CREATE_QUESTION') : t('SERVICE_REQUEST_DESCRIPTION'));
    const dirty = computed(() => Boolean(
        form.title
        || form.description
        || form.preferred_service_date
        || form.preferred_time_window
        || form.reporter_phone
        || (form.service_site_id && sites.value.length !== 1),
    ));
    const primaryLabel = computed(() => {
        if (busy.value) return t('PORTAL_CREATE_SENDING');
        if (step.value < 3) return t('PORTAL_CREATE_NEXT');
        return t('PORTAL_SUBMIT');
    });
    const helpBody = computed(() => {
        if (form.request_type === 'maintenance') return t('PORTAL_CREATE_HELP_MAINTENANCE');
        if (form.request_type === 'general') return t('PORTAL_CREATE_HELP_GENERAL');
        return t('PORTAL_CREATE_HELP_FAULT');
    });
    const nextSteps = computed(() => [
        t('PORTAL_CREATE_NEXT_1'),
        t('PORTAL_CREATE_NEXT_2'),
        t('PORTAL_CREATE_NEXT_3'),
        t('PORTAL_CREATE_NEXT_4'),
    ]);
    const summaryItems = computed(() => [
        { label: t('GENERAL_CUSTOMER'), value: customerName.value || '—' },
        { label: t('PORTAL_TYPE_LABEL'), value: t(portalRequestTypeKey(form.request_type)) },
        { label: t('SERVICE_SITE'), value: selectedSite.value?.name || t('PORTAL_CREATE_SUMMARY_EMPTY') },
        { label: t('SERVICE_REQUEST_SUBJECT'), value: form.title.trim() || t('PORTAL_CREATE_SUMMARY_EMPTY') },
        ...(showPlanning.value ? [
            { label: t('PORTAL_PREFERRED_DATE'), value: form.preferred_service_date ? portalDate(form.preferred_service_date, locale.value) : t('PORTAL_CREATE_SUMMARY_EMPTY') },
            { label: t('PORTAL_PREFERRED_WINDOW'), value: form.preferred_time_window ? t(portalWindowKey(form.preferred_time_window)) : t('PORTAL_CREATE_SUMMARY_EMPTY') },
        ] : []),
    ]);
    const reviewTypeItems = computed(() => [
        { label: t('GENERAL_CUSTOMER'), value: customerName.value || '—' },
        { label: t('PORTAL_TYPE_LABEL'), value: t(portalRequestTypeKey(form.request_type)) },
        { label: t('SERVICE_SITE'), value: selectedSite.value?.name || '—' },
        ...(selectedSite.value && portalSiteAddress(selectedSite.value) ? [{ label: t('PORTAL_CREATE_ADDRESS'), value: portalSiteAddress(selectedSite.value) }] : []),
    ]);
    const reviewDetailItems = computed(() => [
        { label: t('SERVICE_REQUEST_SUBJECT'), value: form.title },
        { label: descriptionLabel.value, value: form.description, wide: true },
        ...(showPlanning.value && form.preferred_service_date ? [{ label: t('PORTAL_PREFERRED_DATE'), value: portalDate(form.preferred_service_date, locale.value) }] : []),
        ...(showPlanning.value && form.preferred_time_window ? [{ label: t('PORTAL_PREFERRED_WINDOW'), value: t(portalWindowKey(form.preferred_time_window)) }] : []),
    ]);
    const reviewContactItems = computed(() => [
        { label: t('PORTAL_CREATE_REPORTER'), value: form.reporter_name },
        ...(form.reporter_email ? [{ label: t('PORTAL_CREATE_EMAIL'), value: form.reporter_email }] : []),
        ...(form.reporter_phone ? [{ label: t('PORTAL_CREATE_PHONE'), value: form.reporter_phone }] : []),
    ]);

    function siteLabel(site: PortalSite): string {
        const address = portalSiteAddress(site);
        return address ? `${site.name} · ${address}` : site.name;
    }

    function clearErrors(): void {
        Object.keys(errors).forEach((key) => {
            delete errors[key];
        });
        formError.value = '';
    }

    function selectType(value: string): void {
        if (value !== 'fault' && value !== 'maintenance' && value !== 'general') return;
        form.request_type = value;
        if (value === 'general') {
            form.preferred_service_date = '';
            form.preferred_time_window = '';
        }
    }

    function validateStep(target: number): boolean {
        clearErrors();
        if (target >= 1) {
            if (!form.request_type) errors.request_type = t('PORTAL_CREATE_REQUIRED');
            if (!form.service_site_id) errors.service_site_id = t('PORTAL_CREATE_SITE_REQUIRED');
        }
        if (target >= 2) {
            if (!form.title.trim()) errors.title = t('PORTAL_CREATE_REQUIRED');
            if (!form.description.trim()) errors.description = t('PORTAL_CREATE_REQUIRED');
            if (!form.reporter_name.trim()) errors.reporter_name = t('PORTAL_CREATE_REQUIRED');
            if (form.reporter_email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.reporter_email)) {
                errors.reporter_email = t('PORTAL_CREATE_EMAIL_INVALID');
            }
            if (showPlanning.value && form.preferred_service_date && form.preferred_service_date < today) {
                errors.preferred_service_date = t('PORTAL_CREATE_DATE_INVALID');
            }
        }
        return Object.keys(errors).length === 0;
    }

    function goToStep(target: number): void {
        if (target < step.value) {
            formError.value = '';
            step.value = target;
            return;
        }
        if (target > maxReached.value) return;
        if (target > 1 && !validateStep(target - 1)) return;
        formError.value = '';
        step.value = target;
    }

    function onSecondary(): void {
        if (step.value === 1) {
            void router.push({ name: 'portal-home' });
            return;
        }
        formError.value = '';
        step.value -= 1;
    }

    function onPrimary(): void {
        if (step.value < 3) {
            if (!validateStep(step.value)) return;
            step.value += 1;
            maxReached.value = Math.max(maxReached.value, step.value);
            return;
        }
        void submit();
    }

    function confirmLeave(): Promise<boolean> {
        return new Promise((resolve) => {
            modalService.open({
                title: 'PORTAL_CREATE_LEAVE_TITLE',
                type: ModalType.SLIDE_IN_TOP_CENTER,
                component: ConfirmationModal,
                props: {
                    message: 'PORTAL_CREATE_LEAVE_MESSAGE',
                    variant: ModalVariant.WARNING,
                },
                actions: [
                    {
                        type: ModalResultType.DISMISS,
                        name: 'GENERAL_CANCEL',
                        variant: ModalActionType.DISMISS,
                        target: ModalActionTarget.CANCEL,
                    },
                    {
                        type: ModalResultType.ACCEPT,
                        name: 'GENERAL_ACCEPT',
                        variant: ModalActionType.PRIMARY,
                        target: ModalActionTarget.CONFIRM,
                    },
                ],
                onAccept: () => resolve(true),
                onDismiss: () => resolve(false),
            });
        });
    }

    onMounted(async () => {
        try {
            const response = await http.get<{ data: PortalMe }>('portal/me');
            customerName.value = response.data.data.customer.name;
            sites.value = response.data.data.service_sites;
            form.reporter_name = response.data.data.user.name;
            form.reporter_email = response.data.data.user.email;
            const onlySite = sites.value[0];
            if (sites.value.length === 1 && onlySite) {
                form.service_site_id = String(onlySite.id);
            }
        } catch {
            loadError.value = t('PORTAL_UNAVAILABLE');
        } finally {
            loading.value = false;
        }
    });

    watch(() => form.request_type, (value) => {
        if (value === 'general') {
            form.preferred_service_date = '';
            form.preferred_time_window = '';
        }
    });

    onBeforeRouteLeave(async () => {
        if (submitted.value || !dirty.value) return true;
        return confirmLeave();
    });

    async function submit(): Promise<void> {
        if (busy.value || submitted.value) return;
        if (!validateStep(2) || !validateStep(1)) {
            step.value = errors.service_site_id || errors.request_type ? 1 : 2;
            return;
        }
        busy.value = true;
        formError.value = '';
        try {
            const response = await http.post<{ data: PortalServiceRequest }>('portal/service-requests', {
                title: form.title,
                description: form.description,
                service_site_id: Number(form.service_site_id),
                request_type: form.request_type,
                preferred_service_date: showPlanning.value ? (form.preferred_service_date || null) : null,
                preferred_time_window: showPlanning.value ? (form.preferred_time_window || null) : null,
                reporter_name: form.reporter_name,
                reporter_email: form.reporter_email || null,
                reporter_phone: form.reporter_phone || null,
            });
            submitted.value = true;
            await router.replace({
                name: 'portal-request-created',
                params: { id: String(response.data.data.id) },
            });
        } catch (error) {
            const payload = (error as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }).response?.data;
            const fieldErrors = payload?.errors ?? {};
            Object.entries(fieldErrors).forEach(([field, messages]) => {
                errors[field] = messages[0] ?? '';
            });
            const firstField = Object.keys(fieldErrors)[0] ?? '';
            formError.value = fieldErrors[firstField]?.[0] || payload?.message || t('SERVICE_REQUEST_SAVE_FAILED');
            step.value = ['service_site_id', 'request_type'].includes(firstField) ? 1 : 2;
        } finally {
            busy.value = false;
        }
    }
</script>
