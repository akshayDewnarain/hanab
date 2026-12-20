<template>
    <DetailView
        background-effect="soft-wave"
        icon="material-symbols:report-outline-rounded"
        :description="request?.title || ''"
        :labels="{ loading: t('SERVICE_REQUEST_LOADING'), tabs: t('SERVICE_REQUEST_SECTIONS') }"
        :loading="loading"
        :status="headerStatus"
        :title="request?.reference || t('SERVICE_REQUEST')"
    >
        <template v-if="request" #header>
            <header class="relative isolate mb-4 overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
                <svg
                    class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75"
                    viewBox="0 0 800 150"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                    focusable="false"
                >
                    <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                    <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                </svg>
                <div class="relative z-[1] flex items-start gap-3.5">
                    <div class="grid size-14 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                        <Icon icon="material-symbols:report-outline-rounded" class="size-7" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="m-0 text-xl leading-tight font-semibold tracking-tight text-list-text">{{ request.reference }}</h1>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusBadgeClass">
                                <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
                                {{ t('GENERAL_' + request.status.toUpperCase()) }}
                            </span>
                        </div>
                        <p class="mt-1 max-w-3xl text-sm leading-5 text-list-text">{{ request.title }}</p>
                        <div v-if="headerChips.length" class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="chip in headerChips"
                                :key="chip.id"
                                class="inline-flex items-center gap-1.5 rounded-full border border-list-border bg-list-surface/80 px-2.5 py-1 text-xs font-medium text-list-text"
                            >
                                <Icon :icon="chip.icon" class="size-3.5 text-primary" aria-hidden="true" />
                                <span class="text-list-text-muted">{{ chip.label }}:</span>
                                {{ chip.value }}
                            </span>
                        </div>
                    </div>
                </div>
            </header>
        </template>

        <div v-if="request" class="flex w-full flex-col gap-4 pb-8">
            <UiStickySurface v-slot="{ scrolled }" offset="0px">
                <div
                    class="rounded-xl border border-list-border bg-list-surface shadow-sm"
                    :class="scrolled ? 'shadow-[0_10px_24px_-18px_rgba(15,23,42,0.55)]' : ''"
                    :style="scrolled ? frostStyle : undefined"
                >
                    <div v-if="toolbarVisible" class="px-3 py-2 sm:px-4">
                        <div class="flex min-h-10 flex-wrap items-center justify-between gap-2 sm:flex-nowrap">
                            <div class="flex min-w-0 items-center gap-x-3">
                                <p class="m-0 text-sm font-semibold text-list-text sm:truncate">{{ t('SERVICE_REQUEST_ACTIONS_BAR') }}</p>
                                <button type="button" class="hidden w-fit cursor-pointer text-xs font-semibold text-primary lg:inline" @click="router.push({ name: 'admin-service-requests-overview' })">
                                    {{ t('SERVICE_REQUEST_BACK') }}
                                </button>
                            </div>
                            <div class="flex shrink-0 items-center justify-end gap-1.5">
                                <button
                                    v-for="action in desktopSecondaryBefore"
                                    :key="action.id"
                                    type="button"
                                    class="hidden h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-2.5 text-sm font-semibold text-list-text disabled:opacity-60 2xl:inline-flex"
                                    :disabled="busy"
                                    @click="action.run"
                                >
                                    <Icon :icon="action.icon" class="size-4" aria-hidden="true" />
                                    {{ action.label }}
                                </button>
                                <button
                                    v-if="canCreateWorkOrder"
                                    type="button"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand disabled:opacity-60"
                                    :disabled="busy"
                                    @click="openWorkOrderDrawer(false)"
                                >
                                    <Icon icon="material-symbols:add-rounded" class="size-4 shrink-0" aria-hidden="true" />
                                    {{ t('WORK_ORDER_MODAL_CREATE') }}
                                </button>
                                <button
                                    v-for="action in desktopSecondaryAfter"
                                    :key="action.id"
                                    type="button"
                                    class="hidden h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-2.5 text-sm font-semibold text-list-text disabled:opacity-60 2xl:inline-flex"
                                    :disabled="busy"
                                    @click="action.run"
                                >
                                    <Icon :icon="action.icon" class="size-4" aria-hidden="true" />
                                    {{ action.label }}
                                </button>
                                <div v-if="mobileOverflowActions.length" class="relative 2xl:hidden" data-sr-overflow>
                                    <button
                                        type="button"
                                        class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border bg-list-surface text-list-text disabled:opacity-60"
                                        :disabled="busy"
                                        :aria-expanded="overflowOpen"
                                        :aria-label="t('SERVICE_REQUEST_MORE_ACTIONS')"
                                        aria-haspopup="menu"
                                        @click="overflowOpen = !overflowOpen"
                                    >
                                        <Icon icon="material-symbols:more-horiz" class="size-5" aria-hidden="true" />
                                    </button>
                                    <div
                                        v-if="overflowOpen"
                                        class="absolute top-full right-0 z-40 mt-1 min-w-56 rounded-xl border border-list-border bg-list-surface py-1 shadow-lg"
                                        role="menu"
                                    >
                                        <button
                                            v-for="action in mobileOverflowActions"
                                            :key="action.id"
                                            type="button"
                                            class="flex w-full cursor-pointer items-center gap-2 px-3 py-2 text-left text-sm font-semibold text-list-text hover:bg-list-canvas disabled:opacity-60"
                                            role="menuitem"
                                            :disabled="busy"
                                            @click="runOverflow(action)"
                                        >
                                            <Icon :icon="action.icon" class="size-4" aria-hidden="true" />
                                            {{ action.label }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex justify-end px-3 py-2 sm:px-4">
                        <button type="button" class="w-fit cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-service-requests-overview' })">
                            {{ t('SERVICE_REQUEST_BACK') }}
                        </button>
                    </div>
                    <div class="border-t border-list-border px-1.5">
                        <DetailTabs
                            v-model="section"
                            appearance="subtle"
                            :sticky="false"
                            :label="t('SERVICE_REQUEST_SECTIONS')"
                            :tabs="tabs"
                            class="border-b-0! bg-transparent! py-0.5"
                        />
                    </div>
                </div>
            </UiStickySurface>

            <div v-if="lifecycleNote" class="flex items-start gap-3 rounded-xl border border-list-border bg-list-canvas px-4 py-3" role="status">
                <Icon class="mt-0.5 size-5 shrink-0 text-primary" icon="material-symbols:info-outline-rounded" aria-hidden="true" />
                <p class="m-0 text-sm leading-6 text-list-text">{{ lifecycleNote }}</p>
            </div>

            <p v-if="formError" class="m-0 text-sm font-medium text-error" role="alert">{{ formError }}</p>

            <form v-if="showUpdateForm" id="sr-update-form" class="flex scroll-mt-36 flex-col gap-2 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm" @submit.prevent="publishUpdate">
                <p class="m-0 text-sm leading-6 text-list-text">{{ t('SERVICE_REQUEST_UPDATE_VISIBLE') }}</p>
                <label class="text-sm font-medium text-list-text" for="customer-update-message">{{ t('SERVICE_REQUEST_UPDATE_MESSAGE') }}</label>
                <textarea id="customer-update-message" v-model="updateMessage" required maxlength="5000" rows="4" class="rounded-lg border px-3 py-2 text-sm" :class="errorContext === 'message' ? 'border-error' : 'border-list-border'" />
                <button class="inline-flex h-10 w-fit cursor-pointer items-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('SERVICE_REQUEST_PUBLISH_UPDATE') }}</button>
            </form>
            <form v-if="pendingStatus === 'handled'" id="sr-resolution-form" class="flex scroll-mt-36 flex-col gap-2 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm" @submit.prevent="changeStatus('handled')">
                <label class="text-sm font-medium text-list-text" for="service-request-resolution">{{ t('SERVICE_REQUEST_RESOLUTION_PROMPT') }}</label>
                <textarea id="service-request-resolution" v-model="resolution" required class="rounded-lg border px-3 py-2 text-sm" :class="errorContext === 'resolution' ? 'border-error' : 'border-list-border'" rows="3" />
                <p v-if="errorContext === 'resolution'" class="m-0 text-sm text-error">{{ formError }}</p>
                <button class="inline-flex h-10 w-fit cursor-pointer items-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('SR_TRANSITION_HANDLED') }}</button>
            </form>

            <div class="grid gap-3 lg:grid-cols-2">
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#d5e4f2] bg-[#f4f8fc] px-4 py-3 text-left shadow-sm transition hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    @click="jumpToWorkOrders"
                >
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                        <Icon icon="material-symbols:assignment-outline-rounded" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-list-text">{{ t('SERVICE_REQUEST_CTA_WORK_ORDERS') }}</span>
                        <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('SERVICE_REQUEST_CTA_WORK_ORDERS_HINT') }}</span>
                    </span>
                    <Icon icon="material-symbols:arrow-forward-rounded" class="size-5 shrink-0 text-primary" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#f0d5d2] bg-[#fdf6f5] px-4 py-3 text-left shadow-sm transition hover:border-secondary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    @click="jumpToCustomerUpdates"
                >
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[color-mix(in_srgb,var(--color-secondary)_12%,white)] text-secondary" aria-hidden="true">
                        <Icon icon="material-symbols:forum-outline-rounded" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-list-text">{{ t('SERVICE_REQUEST_CTA_UPDATES') }}</span>
                        <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('SERVICE_REQUEST_CTA_UPDATES_HINT') }}</span>
                    </span>
                    <Icon icon="material-symbols:arrow-forward-rounded" class="size-5 shrink-0 text-secondary" aria-hidden="true" />
                </button>
            </div>

            <section v-if="section === 'overview'" class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,1fr)]">
                <div class="flex min-w-0 flex-col gap-4">
                    <DetailCard :title="t('SERVICE_REQUEST_OVERVIEW')">
                        <template #icon>
                            <Icon icon="material-symbols:description-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <p class="m-0 rounded-lg bg-list-canvas px-3 py-2.5 text-sm leading-6 whitespace-pre-wrap text-list-text">{{ request.description }}</p>
                        <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                            <div v-for="fact in overviewFacts" :key="fact.id" class="flex items-start gap-2.5">
                                <Icon :icon="fact.icon" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                                <div class="min-w-0">
                                    <dt class="text-xs font-medium text-list-text-muted">{{ fact.label }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">
                                        <span v-if="fact.id === 'status'" class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="statusBadgeClass">
                                            <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
                                            {{ fact.value }}
                                        </span>
                                        <template v-else>{{ fact.value }}</template>
                                    </dd>
                                </div>
                            </div>
                        </dl>
                        <p v-if="request.preferred_service_date" class="mt-3 text-xs leading-5 text-list-text-muted">{{ t('PORTAL_PREFERRED_DATE_HINT') }}</p>
                        <p v-if="request.resolution" class="mt-4 rounded-lg bg-list-canvas px-3 py-2 text-sm text-list-text">{{ request.resolution }}</p>
                    </DetailCard>

                    <div id="sr-customer-updates" class="scroll-mt-36">
                        <DetailCard :title="t('SERVICE_REQUEST_CUSTOMER_UPDATES')" :description="t('SERVICE_REQUEST_CUSTOMER_UPDATES_HINT')">
                            <template #icon>
                                <Icon icon="material-symbols:chat-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                            </template>
                            <div v-if="!customerUpdates.length" class="flex flex-col items-center px-2 py-6 text-center">
                                <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-primary-light text-primary" aria-hidden="true">
                                    <Icon icon="material-symbols:forum-outline-rounded" class="size-6" />
                                </span>
                                <p class="m-0 text-sm font-semibold text-list-text">{{ t('SERVICE_REQUEST_NO_CUSTOMER_UPDATES_TITLE') }}</p>
                                <p class="m-0 mt-1 max-w-sm text-sm leading-6 text-list-text-muted">{{ t('SERVICE_REQUEST_NO_CUSTOMER_UPDATES_HINT') }}</p>
                                <button
                                    v-if="canPublishUpdate"
                                    type="button"
                                    class="mt-4 inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-3 text-sm font-semibold text-list-text disabled:opacity-60"
                                    :disabled="busy"
                                    @click="openUpdateForm"
                                >
                                    <Icon icon="material-symbols:add-rounded" class="size-4" aria-hidden="true" />
                                    {{ t('SERVICE_REQUEST_PUBLISH_UPDATE') }}
                                </button>
                            </div>
                            <ol v-else class="m-0 list-none p-0">
                                <li v-for="update in customerUpdates" :key="update.id" class="border-t border-list-border py-3 first:border-t-0 first:pt-0">
                                    <p class="m-0 text-xs font-semibold tracking-wide text-primary uppercase">{{ t('SERVICE_REQUEST_CUSTOMER_VISIBLE') }}</p>
                                    <p class="m-0 mt-1 text-sm leading-6 whitespace-pre-wrap text-list-text">{{ update.message }}</p>
                                    <p class="m-0 mt-1 text-xs text-list-text-muted">{{ update.author_name || t('WORK_ORDER_SYSTEM') }} · {{ formatWhen(update.created_at) }}</p>
                                </li>
                            </ol>
                        </DetailCard>
                    </div>
                </div>

                <div class="flex min-w-0 flex-col gap-4">
                    <DetailCard :title="t('SERVICE_REQUEST_CARD_CUSTOMER_SITE')">
                        <template #icon>
                            <Icon icon="material-symbols:apartment-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <div class="flex flex-col gap-3">
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:domain-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_CUSTOMER') }}</p>
                                <p class="m-0 text-sm font-semibold text-list-text">{{ request.customer?.name || '—' }}</p>
                            </div>
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:location-on-outline-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</p>
                                <div class="min-w-0">
                                    <template v-if="request.service_site">
                                        <p class="m-0 text-sm font-semibold text-list-text">{{ request.service_site.name }}</p>
                                        <p class="m-0 mt-0.5 text-sm leading-5 text-list-text-muted">{{ request.service_site.street }}, {{ request.service_site.postal_code }} {{ request.service_site.city }}</p>
                                    </template>
                                    <p v-else class="m-0 text-sm text-list-text-muted">{{ t('SERVICE_REQUEST_SITE_UNKNOWN') }}</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:person-outline-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_REPORTER') }}</p>
                                <div class="min-w-0">
                                    <p class="m-0 text-sm font-semibold text-list-text">{{ request.reporter_name || '—' }}</p>
                                    <p v-if="request.reporter_email" class="m-0 mt-0.5 text-sm">
                                        <a class="text-primary hover:underline" :href="'mailto:' + request.reporter_email">{{ request.reporter_email }}</a>
                                    </p>
                                    <p v-if="request.reporter_phone" class="m-0 mt-0.5 text-sm">
                                        <a class="text-primary hover:underline" :href="'tel:' + request.reporter_phone">{{ request.reporter_phone }}</a>
                                    </p>
                                    <p v-if="!request.reporter_email && !request.reporter_phone" class="m-0 mt-0.5 text-sm text-list-text-muted">{{ t('SERVICE_REQUEST_NO_CONTACT') }}</p>
                                </div>
                            </div>
                        </div>
                    </DetailCard>

                    <DetailCard :title="t('SERVICE_REQUEST_TAB_ASSESSMENT')">
                        <template #icon>
                            <Icon icon="material-symbols:fact-check-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <template #actions>
                            <button type="button" class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="section = 'assessment'">
                                {{ t('SERVICE_REQUEST_OPEN_ASSESSMENT') }}
                                <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                            </button>
                        </template>
                        <dl class="m-0 grid gap-3">
                            <div>
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_ASSESSMENT_STATUS') }}</dt>
                                <dd class="m-0 mt-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="statusBadgeClass">
                                        <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
                                        {{ assessmentStatusLabel }}
                                    </span>
                                </dd>
                            </div>
                            <div v-if="request.internal_notes">
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_NOTES') }}</dt>
                                <dd class="m-0 mt-0.5 text-sm leading-6 whitespace-pre-wrap text-list-text">{{ request.internal_notes }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_NEXT_STEP') }}</dt>
                                <dd class="m-0 mt-1 rounded-lg bg-list-canvas px-3 py-2 text-sm leading-6 text-list-text">{{ assessmentNextStep }}</dd>
                            </div>
                        </dl>
                    </DetailCard>

                    <DetailCard :title="t('SERVICE_REQUEST_CARD_WORK_ORDERS')">
                        <template #icon>
                            <Icon icon="material-symbols:assignment-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <template #actions>
                            <button type="button" class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="jumpToWorkOrders">
                                {{ t('SERVICE_REQUEST_VIEW_ALL') }}
                                <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                            </button>
                        </template>
                        <div v-if="!request.work_orders.length" class="flex flex-col items-center px-2 py-5 text-center">
                            <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-primary-light text-primary" aria-hidden="true">
                                <Icon icon="material-symbols:assignment-outline-rounded" class="size-6" />
                            </span>
                            <p class="m-0 text-sm font-semibold text-list-text">{{ t('SERVICE_REQUEST_NO_WORK_ORDERS_TITLE') }}</p>
                            <p class="m-0 mt-1 max-w-xs text-sm leading-6 text-list-text-muted">{{ t('SERVICE_REQUEST_NO_WORK_ORDERS_HINT') }}</p>
                            <button
                                v-if="canCreateWorkOrder"
                                type="button"
                                class="mt-4 inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-3 text-sm font-semibold text-list-text disabled:opacity-60"
                                :disabled="busy"
                                @click="openWorkOrderDrawer(false)"
                            >
                                <Icon icon="material-symbols:add-rounded" class="size-4" aria-hidden="true" />
                                {{ t('WORK_ORDER_MODAL_CREATE') }}
                            </button>
                        </div>
                        <ul v-else class="m-0 flex list-none flex-col gap-2 p-0">
                            <li v-for="order in request.work_orders" :key="order.id">
                                <button
                                    type="button"
                                    class="flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border border-list-border bg-list-canvas px-3 py-2.5 text-left hover:border-primary"
                                    @click="router.push({ name: 'admin-work-orders-detail', params: { id: String(order.id) } })"
                                >
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-primary">{{ order.number }}</span>
                                        <span class="mt-0.5 block text-sm text-list-text">{{ order.title }}</span>
                                    </span>
                                    <span class="shrink-0 rounded-full bg-list-surface px-2 py-0.5 text-xs font-semibold text-list-text">{{ t('GENERAL_' + order.status.toUpperCase()) }}</span>
                                </button>
                            </li>
                        </ul>
                    </DetailCard>
                </div>
            </section>

            <section v-else-if="section === 'assessment'" id="sr-assessment" class="scroll-mt-36">
                <DetailCard :title="t('SERVICE_REQUEST_TAB_ASSESSMENT')" :description="t('SERVICE_REQUEST_ASSESSMENT_HINT')">
                    <template #icon>
                        <Icon icon="material-symbols:fact-check-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                    </template>
                    <form v-if="canUpdate && !handled" class="grid gap-3 md:grid-cols-2" @submit.prevent="saveIntake">
                        <label class="text-sm text-list-text md:col-span-2">{{ t('SERVICE_REQUEST_SUBJECT') }}<input v-model="intake.title" required class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" maxlength="255" /></label>
                        <label class="text-sm text-list-text md:col-span-2">{{ t('SERVICE_REQUEST_DESCRIPTION') }}<textarea v-model="intake.description" required class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" rows="4" /></label>
                        <label class="text-sm text-list-text">{{ t('SERVICE_REQUEST_CHANNEL') }}
                            <select v-model="intake.channel" class="mt-1 w-full rounded-lg border border-list-border bg-list-surface px-3 py-2">
                                <option v-for="channel in channels" :key="channel" :value="channel">{{ t('SR_CHANNEL_' + channel.toUpperCase()) }}</option>
                            </select>
                        </label>
                        <label class="text-sm text-list-text">{{ t('SERVICE_SITE') }}
                            <select v-model="intake.service_site_id" class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'site' ? 'border-error' : 'border-list-border'" :disabled="contextLocked">
                                <option value="">{{ t('SERVICE_REQUEST_SITE_UNKNOWN') }}</option>
                                <option v-for="site in sites" :key="site.id" :value="String(site.id)">{{ site.label }}</option>
                            </select>
                        </label>
                        <label class="text-sm text-list-text">{{ t('SERVICE_REQUEST_REPORTER') }}<input v-model="intake.reporter_name" required class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" maxlength="255" /></label>
                        <label class="text-sm text-list-text">{{ t('GENERAL_EMAIL') }}<input v-model="intake.reporter_email" class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" type="email" /></label>
                        <label class="text-sm text-list-text">{{ t('GENERAL_PHONE') }}<input v-model="intake.reporter_phone" class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" /></label>
                        <label class="text-sm text-list-text md:col-span-2">{{ t('SERVICE_REQUEST_NOTES') }}<textarea v-model="intake.internal_notes" class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" rows="3" /></label>
                        <button class="inline-flex h-10 w-fit cursor-pointer items-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('GENERAL_SAVE') }}</button>
                    </form>
                    <p v-else class="m-0 text-sm leading-6 whitespace-pre-wrap text-list-text">{{ request.internal_notes || t('SERVICE_REQUEST_NO_NOTES') }}</p>
                </DetailCard>
            </section>

            <section v-else-if="section === 'work_orders'" id="sr-work-orders" class="flex scroll-mt-36 flex-col gap-3">
                <p class="m-0 text-sm leading-6 text-list-text-muted">{{ t('SERVICE_REQUEST_WORK_ORDERS_HINT') }}</p>
                <article v-for="order in request.work_orders" :key="order.id" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="m-0 text-sm font-semibold text-list-text">{{ order.number }}</h2>
                            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ order.title }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold text-list-text">{{ t('GENERAL_' + order.status.toUpperCase()) }}</span>
                            <button type="button" class="cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-detail', params: { id: String(order.id) } })">
                                {{ t('SERVICE_REQUEST_OPEN_WORK_ORDER') }}
                            </button>
                        </div>
                    </div>
                </article>
                <DetailCard v-if="!request.work_orders.length">
                    <div class="flex flex-col items-center px-2 py-6 text-center">
                        <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-primary-light text-primary" aria-hidden="true">
                            <Icon icon="material-symbols:assignment-outline-rounded" class="size-6" />
                        </span>
                        <p class="m-0 text-sm font-semibold text-list-text">{{ t('SERVICE_REQUEST_NO_WORK_ORDERS_TITLE') }}</p>
                        <p class="m-0 mt-1 text-sm leading-6 text-list-text-muted">{{ t('SERVICE_REQUEST_NO_WORK_ORDERS_HINT') }}</p>
                    </div>
                </DetailCard>
            </section>

            <section v-else id="sr-activity" class="scroll-mt-36">
                <DetailCard>
                    <UiActivityTimeline
                        :groups="activityGroups"
                        :empty-title="t('WORK_ORDER_NO_ACTIVITY')"
                    />
                </DetailCard>
            </section>
        </div>
        <p v-else-if="!loading" class="m-0 text-sm text-list-text">{{ t('SERVICE_REQUEST_UNAVAILABLE') }}</p>
    </DetailView>
</template>

<script setup lang="ts">
    import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { AxiosError } from 'axios';
    import { DetailCard, DetailTabs, DetailView, UiActivityTimeline, UiStickySurface, type DetailStatus, type DetailTab, type UiTimelineGroup } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { fieldServiceErrorContext, fieldServiceErrorKey } from '@/modules/field-service/validation';
    import type { ServiceRequestRecord, WorkOrderActivityRecord } from '@/modules/types/field-service/records.ts';
    import EntityModal from '@/components/modals/content-modals/EntityModal.vue';
    import WorkOrder from '@/models/field-service/WorkOrder.ts';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import type { EntityModalDataResult } from '@/modules/types/support/inputs/EntityModalDataResult.ts';

    type ToolbarAction = {
        id: string;
        label: string;
        icon: string;
        run: () => void;
    };

    const route = useRoute();
    const router = useRouter();
    const { t, te, locale } = useI18n();
    const auth = useAuthStore();
    const modal = useModalService();
    const toast = useToastService();
    const frostStyle = {
        backgroundColor: 'var(--color-list-surface)',
        backdropFilter: 'blur(12px)',
    };

    const loading = ref(true);
    const busy = ref(false);
    const formError = ref('');
    const errorField = ref('');
    const request = ref<ServiceRequestRecord | null>(null);
    const section = ref('overview');
    const activity = ref<WorkOrderActivityRecord[]>([]);
    const pendingStatus = ref('');
    const resolution = ref('');
    const showUpdateForm = ref(false);
    const updateMessage = ref('');
    const overflowOpen = ref(false);
    const sites = ref<{ id: number; label: string }[]>([]);
    const channels = ['phone', 'email', 'internal', 'other', 'portal'];
    const intake = reactive({
        title: '',
        description: '',
        channel: 'phone',
        service_site_id: '',
        reporter_name: '',
        reporter_email: '',
        reporter_phone: '',
        internal_notes: '',
    });

    const canUpdate = computed(() => auth.hasPermission('update service_requests'));
    const canResolve = computed(() => auth.hasPermission('resolve service requests'));
    const canLink = computed(() => auth.hasPermission('link service request work orders') && auth.hasPermission('create work_orders'));
    const canPublishUpdate = computed(() => auth.hasPermission('publish service request updates'));
    const handled = computed(() => request.value?.status === 'handled');
    const contextLocked = computed(() => (request.value?.work_orders.length ?? 0) > 0);
    const canCreateWorkOrder = computed(() => canLink.value && !handled.value && !contextLocked.value);
    const errorContext = computed(() => (formError.value ? fieldServiceErrorContext(errorField.value) : ''));
    const lifecycleNote = computed(() => {
        if (!request.value) return '';
        if (request.value.status === 'handled') return t('SERVICE_REQUEST_HANDLED_NOTE');
        if (request.value.work_orders.length) return t('SERVICE_REQUEST_LINKED_NOTE');
        return '';
    });
    const headerStatus = computed((): DetailStatus | undefined => {
        if (!request.value) return undefined;
        return { label: t('GENERAL_' + request.value.status.toUpperCase()), tone: request.value.status === 'handled' ? 'positive' : 'neutral' };
    });
    const statusBadgeClass = computed(() => {
        if (request.value?.status === 'handled') return 'bg-success-light text-success';
        if (request.value?.status === 'in_review') return 'bg-primary-light text-primary';
        return 'bg-[color-mix(in_srgb,var(--color-primary)_10%,var(--color-list-surface))] text-primary';
    });
    const statusActions = computed(() => {
        const allowed = request.value?.allowed_transitions ?? [];
        return allowed.filter((status) => {
            if (status === 'handled' && (request.value?.work_orders.length ?? 0) > 0) return false;
            return status === 'handled' ? canResolve.value : canUpdate.value;
        });
    });
    const secondaryActions = computed<ToolbarAction[]>(() => {
        const actions: ToolbarAction[] = statusActions.value.map((status) => ({
            id: status,
            label: t('SR_TRANSITION_' + status.toUpperCase()),
            icon: status === 'handled' ? 'material-symbols:check-circle-outline-rounded' : 'material-symbols:play-arrow-rounded',
            run: () => beginStatus(status),
        }));
        if (canCreateWorkOrder.value) {
            actions.push({
                id: 'urgent',
                label: t('SERVICE_REQUEST_URGENT_WORK_ORDER'),
                icon: 'material-symbols:bolt-outline-rounded',
                run: () => openWorkOrderDrawer(true),
            });
        }
        if (canPublishUpdate.value) {
            actions.push({
                id: 'update',
                label: t('SERVICE_REQUEST_PUBLISH_UPDATE'),
                icon: 'material-symbols:chat-outline-rounded',
                run: () => {
                    void openUpdateForm();
                },
            });
        }
        return actions;
    });
    const desktopSecondaryBefore = computed(() => secondaryActions.value.filter((action) => action.id === 'in_review' || action.id === 'handled'));
    const desktopSecondaryAfter = computed(() => secondaryActions.value.filter((action) => action.id !== 'in_review' && action.id !== 'handled'));
    const mobileOverflowActions = computed(() => secondaryActions.value);
    const toolbarVisible = computed(() => statusActions.value.length > 0 || canCreateWorkOrder.value || canPublishUpdate.value);
    const tabs = computed<DetailTab[]>(() => [
        { id: 'overview', label: t('SERVICE_REQUEST_TAB_OVERVIEW'), icon: 'material-symbols:grid-view-outline-rounded' },
        { id: 'assessment', label: t('SERVICE_REQUEST_TAB_ASSESSMENT'), icon: 'material-symbols:fact-check-outline-rounded' },
        { id: 'work_orders', label: t('SERVICE_REQUEST_TAB_WORK_ORDERS'), icon: 'material-symbols:assignment-outline-rounded' },
        { id: 'activity', label: t('SERVICE_REQUEST_TAB_ACTIVITY'), icon: 'material-symbols:history-rounded' },
    ]);
    const headerChips = computed(() => {
        if (!request.value) return [];
        const chips = [
            {
                id: 'channel',
                icon: 'material-symbols:forum-outline-rounded',
                label: t('SERVICE_REQUEST_CHANNEL'),
                value: t('SR_CHANNEL_' + request.value.channel.toUpperCase()),
            },
        ];
        if (request.value.request_type) {
            chips.push({
                id: 'type',
                icon: 'material-symbols:sell-outline-rounded',
                label: t('SERVICE_REQUEST_TYPE'),
                value: t('PORTAL_TYPE_' + request.value.request_type.toUpperCase()),
            });
        }
        return chips;
    });
    const overviewFacts = computed(() => {
        if (!request.value) return [];
        return [
            { id: 'received', icon: 'material-symbols:calendar-month-outline-rounded', label: t('SERVICE_REQUEST_RECEIVED'), value: formatWhen(request.value.received_at) },
            { id: 'window', icon: 'material-symbols:schedule-outline-rounded', label: t('SERVICE_REQUEST_PREFERRED_WINDOW'), value: request.value.preferred_time_window ? t('PORTAL_WINDOW_' + request.value.preferred_time_window.toUpperCase()) : '—' },
            { id: 'preferred', icon: 'material-symbols:event-outline-rounded', label: t('SERVICE_REQUEST_PREFERRED_DATE'), value: request.value.preferred_service_date ? formatDay(request.value.preferred_service_date) : '—' },
            { id: 'type', icon: 'material-symbols:sell-outline-rounded', label: t('SERVICE_REQUEST_TYPE'), value: request.value.request_type ? t('PORTAL_TYPE_' + request.value.request_type.toUpperCase()) : t('PORTAL_TYPE_UNKNOWN') },
            { id: 'status', icon: 'material-symbols:flag-outline-rounded', label: t('SERVICE_REQUEST_STATUS'), value: t('GENERAL_' + request.value.status.toUpperCase()) },
            { id: 'channel', icon: 'material-symbols:forum-outline-rounded', label: t('SERVICE_REQUEST_CHANNEL'), value: t('SR_CHANNEL_' + request.value.channel.toUpperCase()) },
        ];
    });
    const customerUpdates = computed(() => request.value?.customer_updates ?? []);
    const assessmentStatusLabel = computed(() => {
        if (!request.value) return '—';
        if (request.value.status === 'new') return t('SERVICE_REQUEST_ASSESSMENT_NOT_STARTED');
        if (request.value.status === 'in_review') return t('GENERAL_IN_REVIEW');
        return t('GENERAL_HANDLED');
    });
    const assessmentNextStep = computed(() => {
        if (!request.value) return '';
        if (request.value.status === 'handled') return t('SERVICE_REQUEST_NEXT_HANDLED');
        if (request.value.work_orders.length) return t('SERVICE_REQUEST_LINKED_NOTE');
        if (request.value.status === 'in_review') return t('SERVICE_REQUEST_NEXT_REVIEW');
        return t('SERVICE_REQUEST_NEXT_NEW');
    });
    const activityGroups = computed<UiTimelineGroup[]>(() => {
        if (!activity.value.length) return [];
        return [
            {
                id: 'activity',
                label: t('SERVICE_REQUEST_TAB_ACTIVITY'),
                items: activity.value.map((event) => ({
                    id: String(event.id),
                    title: t('SR_EVENT_' + event.event.toUpperCase()),
                    description: event.actor || t('WORK_ORDER_SYSTEM'),
                    timeLabel: formatWhen(event.created_at),
                    icon: 'material-symbols:history-rounded',
                    tone: 'primary',
                })),
            },
        ];
    });

    watch(() => route.params.id, () => void load(), { immediate: true });

    onMounted(() => {
        document.addEventListener('click', onDocumentClick);
        document.addEventListener('keydown', onDocumentKey);
    });
    onUnmounted(() => {
        document.removeEventListener('click', onDocumentClick);
        document.removeEventListener('keydown', onDocumentKey);
    });

    function onDocumentClick(event: MouseEvent): void {
        const target = event.target as HTMLElement | null;
        if (!target?.closest('[data-sr-overflow]')) overflowOpen.value = false;
    }

    function onDocumentKey(event: KeyboardEvent): void {
        if (event.key === 'Escape') overflowOpen.value = false;
    }

    function runOverflow(action: ToolbarAction): void {
        overflowOpen.value = false;
        action.run();
    }

    function prefersReducedMotion(): boolean {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    async function scrollToId(id: string): Promise<void> {
        await nextTick();
        const target = document.getElementById(id);
        if (!target) return;
        target.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
    }

    async function jumpToWorkOrders(): Promise<void> {
        section.value = 'work_orders';
        await scrollToId('sr-work-orders');
    }

    async function jumpToCustomerUpdates(): Promise<void> {
        section.value = 'overview';
        await scrollToId('sr-customer-updates');
    }

    async function openUpdateForm(): Promise<void> {
        showUpdateForm.value = !showUpdateForm.value;
        if (showUpdateForm.value) await scrollToId('sr-update-form');
    }

    function formatWhen(value: string | null): string {
        if (!value) return '—';
        return new Intl.DateTimeFormat(locale.value || 'nl', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
    }

    function formatDay(value: string): string {
        const [year = 1970, month = 1, day = 1] = value.slice(0, 10).split('-').map(Number);
        return new Intl.DateTimeFormat(locale.value || 'nl', { dateStyle: 'medium' }).format(new Date(year, month - 1, day));
    }

    function failure(error: unknown): void {
        const response = (error as { response?: { status?: number; data?: { message?: string; errors?: Record<string, string[]> } } }).response;
        if (response?.status === 401 || response?.status === 403) {
            errorField.value = '';
            formError.value = t('ACTION_NOT_ALLOWED');
            return;
        }
        const data = response?.data;
        const field = data?.errors ? Object.keys(data.errors)[0] : undefined;
        const message = field ? data?.errors?.[field]?.[0] : data?.message;
        const key = fieldServiceErrorKey(field, message);
        errorField.value = field ?? '';
        formError.value = key && te(key) ? t(key) : message || t('SERVICE_REQUEST_SAVE_FAILED');
    }

    function applyIntake(record: ServiceRequestRecord): void {
        intake.title = record.title;
        intake.description = record.description;
        intake.channel = record.channel;
        intake.service_site_id = record.service_site_id ? String(record.service_site_id) : '';
        intake.reporter_name = record.reporter_name;
        intake.reporter_email = record.reporter_email ?? '';
        intake.reporter_phone = record.reporter_phone ?? '';
        intake.internal_notes = record.internal_notes ?? '';
    }

    async function load(): Promise<void> {
        loading.value = true;
        formError.value = '';
        try {
            const response = await http.get<{ data: ServiceRequestRecord }>(`service-requests/${route.params.id}`);
            request.value = response.data.data;
            applyIntake(response.data.data);
            const events = await http.get<{ data: WorkOrderActivityRecord[] }>(`service-requests/${route.params.id}/activity`);
            activity.value = events.data.data;
        } catch {
            request.value = null;
        } finally {
            loading.value = false;
        }
    }

    async function loadSites(): Promise<void> {
        if (sites.value.length) return;
        const response = await http.get<{ data: { id: number; name: string; city: string; customer?: { name?: string } | null }[] }>('service-sites', { params: { per_page: 100 } });
        sites.value = response.data.data.map((site) => ({
            id: site.id,
            label: `${site.name}, ${site.city}${site.customer?.name ? ` · ${site.customer.name}` : ''}`,
        }));
    }

    watch(section, (value) => {
        overflowOpen.value = false;
        if (value === 'assessment') void loadSites();
    });

    async function run(action: () => Promise<ServiceRequestRecord | void>): Promise<void> {
        if (busy.value) return;
        busy.value = true;
        formError.value = '';
        errorField.value = '';
        try {
            const next = await action();
            if (next) {
                request.value = next;
                applyIntake(next);
            }
            const events = await http.get<{ data: WorkOrderActivityRecord[] }>(`service-requests/${route.params.id}/activity`);
            activity.value = events.data.data;
        } catch (error) {
            failure(error);
        } finally {
            busy.value = false;
        }
    }

    async function publishUpdate(): Promise<void> {
        const message = updateMessage.value.trim();
        if (!message) return;
        await run(async () => {
            const response = await http.post<{ data: ServiceRequestRecord }>(`service-requests/${route.params.id}/customer-updates`, { message });
            updateMessage.value = '';
            showUpdateForm.value = false;
            toast.success('SERVICE_REQUEST_UPDATE_PUBLISHED');
            return response.data.data;
        });
    }

    function beginStatus(status: string): void {
        if (status === 'handled') {
            pendingStatus.value = 'handled';
            void scrollToId('sr-resolution-form');
            return;
        }
        pendingStatus.value = '';
        void changeStatus(status);
    }

    async function changeStatus(status: string): Promise<void> {
        const note = status === 'handled' ? resolution.value.trim() : undefined;
        if (status === 'handled' && !note) return;
        await run(async () => {
            const response = await http.post<{ data: ServiceRequestRecord }>(`service-requests/${route.params.id}/status`, { status, resolution: note });
            pendingStatus.value = '';
            resolution.value = '';
            if (status === 'handled') toast.success('SERVICE_REQUEST_RESOLVED');
            return response.data.data;
        });
    }

    async function saveIntake(): Promise<void> {
        if (!request.value) return;
        await run(async () => {
            const response = await http.put<{ data: ServiceRequestRecord }>(`service-requests/${route.params.id}`, {
                title: intake.title,
                description: intake.description,
                customer_id: request.value?.customer_id,
                service_site_id: intake.service_site_id || null,
                reporter_name: intake.reporter_name,
                reporter_email: intake.reporter_email || null,
                reporter_phone: intake.reporter_phone || null,
                channel: intake.channel,
                internal_notes: intake.internal_notes || null,
            });
            toast.success('SERVICE_REQUEST_SAVED');
            return response.data.data;
        });
    }

    function openWorkOrderDrawer(urgent = false): void {
        if (!request.value || busy.value) return;
        const current = request.value;
        const drawer = new WorkOrder().createDrawer();
        busy.value = true;
        modal.open({
            title: urgent ? 'SERVICE_REQUEST_URGENT_WORK_ORDER' : 'WORK_ORDER_MODAL_CREATE',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: 'work-orders',
                model: WorkOrder,
                record: {
                    title: current.title,
                    description: current.description,
                    customer_id: current.customer_id,
                    service_site_id: current.service_site_id ?? '',
                    contact_name: current.reporter_name,
                    contact_email: current.reporter_email ?? '',
                    contact_phone: current.reporter_phone ?? '',
                    source: current.channel,
                    type: 'repair',
                    priority: urgent ? 'urgent' : 'normal',
                },
            },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'GENERAL_SAVE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.SAVE },
            ],
            onBeforeClose: async (data, component) => {
                const payload = data as EntityModalDataResult;
                try {
                    await http.post(`service-requests/${current.id}/work-orders`, payload.record);
                    return true;
                } catch (error) {
                    const applied = component.applyServerErrors?.(error) ?? false;
                    if (!applied) {
                        const status = (error as AxiosError).response?.status;
                        toast.error(status === 403 ? 'ACTION_NOT_ALLOWED' : 'WORK_ORDER_SAVE_FAILED');
                    }
                    return false;
                }
            },
            async onAccept() {
                await load();
                busy.value = false;
                toast.success('SERVICE_REQUEST_LINKED');
                section.value = 'work_orders';
            },
            onDismiss() {
                busy.value = false;
            },
        });
    }
</script>
