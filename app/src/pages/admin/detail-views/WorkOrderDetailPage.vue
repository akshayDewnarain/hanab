<template>
    <DetailView
        background-effect="soft-wave"
        icon="material-symbols:assignment-outline-rounded"
        :description="description"
        :labels="{ loading: t('WORK_ORDER_LOADING'), tabs: t('WORK_ORDER_SECTIONS') }"
        :loading="loading"
        :status="headerStatus"
        :title="order?.number || t('WORK_ORDER')"
    >
        <template v-if="order" #header>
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
                        <Icon icon="material-symbols:assignment-outline-rounded" class="size-7" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="m-0 text-xl leading-tight font-semibold tracking-tight text-list-text">{{ order.number }}</h1>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusBadgeClass">
                                <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
                                {{ t('GENERAL_' + order.status.toUpperCase()) }}
                            </span>
                        </div>
                        <p class="mt-1 max-w-3xl text-sm leading-5 text-list-text">{{ order.title }}</p>
                        <div v-if="headerChips.length" class="mt-3 flex flex-wrap gap-2">
                            <component
                                :is="chip.to ? 'button' : 'span'"
                                v-for="chip in headerChips"
                                :key="chip.id"
                                :type="chip.to ? 'button' : undefined"
                                class="inline-flex items-center gap-1.5 rounded-full border border-list-border bg-list-surface/80 px-2.5 py-1 text-xs font-medium text-list-text"
                                :class="chip.to ? 'cursor-pointer hover:border-primary' : ''"
                                @click="chip.to ? router.push(chip.to) : undefined"
                            >
                                <Icon :icon="chip.icon" class="size-3.5 text-primary" aria-hidden="true" />
                                <span class="text-list-text-muted">{{ chip.label }}:</span>
                                {{ chip.value }}
                            </component>
                        </div>
                    </div>
                </div>
            </header>
        </template>

        <div v-if="order" class="flex w-full flex-col gap-4 pb-8">
            <UiStickySurface v-slot="{ scrolled }" offset="0px">
                <div
                    class="rounded-xl border border-list-border bg-list-surface shadow-sm"
                    :class="scrolled ? 'shadow-[0_10px_24px_-18px_rgba(15,23,42,0.55)]' : ''"
                    :style="scrolled ? frostStyle : undefined"
                >
                    <div v-if="toolbarVisible" class="px-3 py-2 sm:px-4">
                        <div class="flex min-h-10 flex-wrap items-center justify-between gap-2 sm:flex-nowrap">
                            <div class="flex min-w-0 items-center gap-x-3">
                                <p class="m-0 text-sm font-semibold text-list-text sm:truncate">{{ t('WORK_ORDER_ACTIONS_BAR') }}</p>
                                <button type="button" class="hidden w-fit cursor-pointer text-xs font-semibold text-primary lg:inline" @click="router.push({ name: 'admin-work-orders-overview' })">
                                    {{ t('WORK_ORDER_BACK') }}
                                </button>
                            </div>
                            <div class="flex shrink-0 items-center justify-end gap-1.5">
                                <button
                                    v-if="primaryAction"
                                    type="button"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand disabled:opacity-60"
                                    :disabled="busy"
                                    @click="primaryAction.run"
                                >
                                    <Icon :icon="primaryAction.icon" class="size-4 shrink-0" aria-hidden="true" />
                                    {{ primaryAction.label }}
                                </button>
                                <button
                                    v-for="action in desktopSecondaryActions"
                                    :key="action.id"
                                    type="button"
                                    class="hidden h-9 cursor-pointer items-center gap-1.5 rounded-lg border bg-list-surface px-2.5 text-sm font-semibold disabled:opacity-60 2xl:inline-flex"
                                    :class="action.id === 'cancelled' ? 'border-error/40 text-error' : 'border-list-border text-list-text'"
                                    :disabled="busy"
                                    @click="action.run"
                                >
                                    <Icon :icon="action.icon" class="size-4" aria-hidden="true" />
                                    {{ action.label }}
                                </button>
                                <div v-if="overflowActions.length" class="relative 2xl:hidden" data-wo-overflow>
                                    <button
                                        type="button"
                                        class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border bg-list-surface text-list-text disabled:opacity-60"
                                        :disabled="busy"
                                        :aria-expanded="overflowOpen"
                                        :aria-label="t('WORK_ORDER_MORE_ACTIONS')"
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
                                            v-for="action in overflowActions"
                                            :key="action.id"
                                            type="button"
                                            class="flex w-full cursor-pointer items-center gap-2 px-3 py-2 text-left text-sm font-semibold hover:bg-list-canvas disabled:opacity-60"
                                            :class="action.id === 'cancelled' ? 'text-error' : 'text-list-text'"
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
                        <button type="button" class="w-fit cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-overview' })">
                            {{ t('WORK_ORDER_BACK') }}
                        </button>
                    </div>
                    <div class="border-t border-list-border px-1.5">
                        <DetailTabs
                            v-model="section"
                            appearance="subtle"
                            :sticky="false"
                            :label="t('WORK_ORDER_SECTIONS')"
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

            <form v-if="pendingStatus === 'completed'" id="wo-resolution-form" class="flex scroll-mt-36 flex-col gap-2 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm" @submit.prevent="changeStatus('completed')">
                <label class="text-sm font-medium text-list-text" for="work-order-resolution">{{ t('WORK_ORDER_RESOLUTION_PROMPT') }}</label>
                <textarea id="work-order-resolution" v-model="resolution" required class="rounded-lg border px-3 py-2 text-sm" :class="errorContext === 'resolution' ? 'border-error' : 'border-list-border'" rows="3" />
                <button class="inline-flex h-10 w-fit cursor-pointer items-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('WO_TRANSITION_COMPLETED') }}</button>
            </form>

            <div class="grid gap-3 lg:grid-cols-2">
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#d5e4f2] bg-[#f4f8fc] px-4 py-3 text-left shadow-sm transition hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    @click="jumpToPlanning"
                >
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                        <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-list-text">{{ t('WORK_ORDER_CTA_PLANNING') }}</span>
                        <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('WORK_ORDER_CTA_PLANNING_HINT') }}</span>
                    </span>
                    <Icon icon="material-symbols:arrow-forward-rounded" class="size-5 shrink-0 text-primary" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#f0d5d2] bg-[#fdf6f5] px-4 py-3 text-left shadow-sm transition hover:border-secondary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    @click="jumpToTasks"
                >
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[color-mix(in_srgb,var(--color-secondary)_12%,white)] text-secondary" aria-hidden="true">
                        <Icon icon="material-symbols:checklist-rounded" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-list-text">{{ t('WORK_ORDER_CTA_EXECUTION') }}</span>
                        <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('WORK_ORDER_CTA_EXECUTION_HINT') }}</span>
                    </span>
                    <Icon icon="material-symbols:arrow-forward-rounded" class="size-5 shrink-0 text-secondary" aria-hidden="true" />
                </button>
            </div>

            <section v-if="section === 'overview'" class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,1fr)]">
                <div class="flex min-w-0 flex-col gap-4">
                    <DetailCard :title="t('WORK_ORDER_OVERVIEW')">
                        <template #icon>
                            <Icon icon="material-symbols:description-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <p class="m-0 rounded-lg bg-list-canvas px-3 py-2.5 text-sm leading-6 whitespace-pre-wrap text-list-text">{{ order.description || t('WORK_ORDER_NO_DESCRIPTION') }}</p>
                        <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                            <div v-for="fact in overviewFacts" :key="fact.id" class="flex items-start gap-2.5">
                                <Icon :icon="fact.icon" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                                <div class="min-w-0">
                                    <dt class="text-xs font-medium text-list-text-muted">{{ fact.label }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ fact.value }}</dd>
                                </div>
                            </div>
                        </dl>
                        <p v-if="order.resolution" class="mt-4 rounded-lg bg-list-canvas px-3 py-2 text-sm text-list-text">{{ order.resolution }}</p>
                    </DetailCard>

                    <DetailCard :title="t('WORK_ORDER_VISIT_PLANNING')">
                        <template #icon>
                            <Icon icon="material-symbols:event-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <template #actions>
                            <button type="button" class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="jumpToPlanning">
                                {{ t('WORK_ORDER_VIEW_PLANNING') }}
                                <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                            </button>
                        </template>
                        <div v-if="!orderedVisits.length" class="flex flex-col items-center px-2 py-5 text-center">
                            <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-primary-light text-primary" aria-hidden="true">
                                <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-6" />
                            </span>
                            <p class="m-0 text-sm font-semibold text-list-text">{{ t('WORK_ORDER_NO_VISITS_TITLE') }}</p>
                            <p class="m-0 mt-1 max-w-sm text-sm leading-6 text-list-text-muted">{{ t('WORK_ORDER_NO_VISITS_HINT') }}</p>
                            <button
                                v-if="canPlanVisit"
                                type="button"
                                class="mt-4 inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-3 text-sm font-semibold text-list-text disabled:opacity-60"
                                :disabled="busy"
                                @click="openPlanVisit"
                            >
                                <Icon icon="material-symbols:add-rounded" class="size-4" aria-hidden="true" />
                                {{ t('WORK_ORDER_ADD_VISIT') }}
                            </button>
                        </div>
                        <ul v-else class="m-0 flex list-none flex-col gap-2 p-0">
                            <li v-for="visit in orderedVisits" :key="visit.id">
                                <button
                                    type="button"
                                    class="flex w-full cursor-pointer flex-col gap-1.5 rounded-lg border border-list-border bg-list-canvas px-3 py-2.5 text-left hover:border-primary"
                                    @click="jumpToPlanning"
                                >
                                    <span class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-semibold text-list-text">{{ t('WORK_ORDER_VISIT_SEQUENCE', { number: visitSequence(visit.id) }) }}</span>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="visitStatusClass(visit.status)">
                                            <Icon class="size-3.5" :icon="visitStatusIcon(visit.status)" aria-hidden="true" />
                                            {{ t('WO_VISIT_' + visit.status.toUpperCase()) }}
                                        </span>
                                    </span>
                                    <span class="text-sm text-list-text">{{ formatWhen(visit.planned_start) }} – {{ formatWhen(visit.planned_end) }}</span>
                                    <span v-if="visit.actual_start" class="text-xs text-list-text-muted">{{ t('WORK_ORDER_ACTUAL') }}: {{ formatWhen(visit.actual_start) }} – {{ formatWhen(visit.actual_end) }}</span>
                                    <span v-if="activeAssignments(visit).length" class="text-xs text-list-text-muted">
                                        {{ activeAssignments(visit).map((assignment) => assignment.employee?.name).filter(Boolean).join(', ') }}
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </DetailCard>

                    <DetailCard :title="t('WORK_ORDER_EXECUTION_SUMMARY')">
                        <template #icon>
                            <Icon icon="material-symbols:layers-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button
                                v-for="metric in executionMetrics"
                                :key="metric.id"
                                type="button"
                                class="flex cursor-pointer items-center gap-3 rounded-lg border border-list-border bg-list-canvas px-3 py-2.5 text-left hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                @click="section = metric.tab"
                            >
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                                    <Icon :icon="metric.icon" class="size-4" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-medium text-list-text-muted">{{ metric.label }}</span>
                                    <span class="block text-sm font-semibold text-list-text">{{ metric.value }}</span>
                                </span>
                            </button>
                        </div>
                    </DetailCard>
                </div>

                <div class="flex min-w-0 flex-col gap-4">
                    <DetailCard :title="t('WORK_ORDER_CARD_CUSTOMER_SITE')">
                        <template #icon>
                            <Icon icon="material-symbols:apartment-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <div class="flex flex-col gap-3">
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:domain-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_CUSTOMER') }}</p>
                                <p class="m-0 text-sm font-semibold text-list-text">{{ order.customer_name || order.customer?.name || '—' }}</p>
                            </div>
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:location-on-outline-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</p>
                                <div class="min-w-0">
                                    <p class="m-0 text-sm font-semibold text-list-text">{{ order.site_name || '—' }}</p>
                                    <p class="m-0 mt-0.5 text-sm leading-5 text-list-text-muted">{{ siteAddress }}</p>
                                </div>
                            </div>
                            <div v-if="order.service_site?.instructions" class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:info-outline-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_LOCATION_INSTRUCTIONS') }}</p>
                                <p class="m-0 text-sm leading-5 text-list-text">{{ order.service_site.instructions }}</p>
                            </div>
                            <div class="grid grid-cols-[1.25rem_minmax(5.5rem,7rem)_minmax(0,1fr)] items-start gap-2.5">
                                <Icon icon="material-symbols:person-outline-rounded" class="mt-0.5 size-4 text-primary" aria-hidden="true" />
                                <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_CONTACT') }}</p>
                                <div class="min-w-0">
                                    <p class="m-0 text-sm font-semibold text-list-text">{{ order.contact_name || '—' }}</p>
                                    <p v-if="order.contact_email || order.contact_phone" class="m-0 mt-0.5 text-sm leading-5">
                                        <a v-if="order.contact_email" class="text-primary hover:underline" :href="'mailto:' + order.contact_email">{{ order.contact_email }}</a>
                                        <span v-if="order.contact_email && order.contact_phone" class="text-list-text-muted"> · </span>
                                        <a v-if="order.contact_phone" class="text-primary hover:underline" :href="'tel:' + order.contact_phone">{{ order.contact_phone }}</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </DetailCard>

                    <DetailCard v-if="origins.length" :title="originCardTitle">
                        <template #icon>
                            <Icon icon="material-symbols:link-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <div class="flex flex-col gap-2">
                            <button
                                v-for="origin in origins"
                                :key="origin.key"
                                type="button"
                                class="flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border border-list-border bg-list-canvas px-3 py-2.5 text-left hover:border-primary"
                                @click="router.push(origin.to)"
                            >
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-primary">{{ origin.reference }}</span>
                                    <span class="mt-0.5 block text-sm text-list-text">{{ origin.title }}</span>
                                    <span v-if="origin.meta" class="mt-0.5 block text-xs text-list-text-muted">{{ origin.meta }}</span>
                                </span>
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-primary">
                                    {{ origin.action }}
                                    <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                </span>
                            </button>
                        </div>
                    </DetailCard>

                    <DetailCard :title="t('WORK_ORDER_STATUS_NEXT')">
                        <template #icon>
                            <Icon icon="material-symbols:flag-outline-rounded" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        </template>
                        <template #actions>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="statusBadgeClass">
                                <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
                                {{ t('GENERAL_' + order.status.toUpperCase()) }}
                            </span>
                        </template>
                        <p v-if="order.completed_at" class="m-0 text-xs text-list-text-muted">{{ formatWhen(order.completed_at) }}</p>
                        <p class="m-0 mt-2 rounded-lg bg-list-canvas px-3 py-2 text-sm leading-6 text-list-text">{{ statusGuidance }}</p>
                        <p v-if="order.resolution" class="mt-3 text-sm leading-6 text-list-text">{{ order.resolution }}</p>
                    </DetailCard>
                </div>
            </section>

            <section v-else-if="section === 'planning'" id="wo-planning" class="flex scroll-mt-36 flex-col gap-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p v-if="visits.length" class="m-0 text-sm text-list-text-muted">{{ visits.length === 1 ? t('WORK_ORDER_VISIT_COUNT_ONE') : t('WORK_ORDER_VISIT_COUNT', { count: visits.length }) }}</p>
                        <p v-if="visits.length && !closed" class="m-0 mt-1 text-sm text-list-text-muted">{{ t('WORK_ORDER_FOLLOW_UP_HINT') }}</p>
                    </div>
                    <button
                        v-if="canVisits && !closed && visits.length && !showFollowUpForm"
                        type="button"
                        class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60"
                        :disabled="busy"
                        @click="showFollowUpForm = true"
                    >
                        {{ t('WORK_ORDER_FOLLOW_UP_VISIT') }}
                    </button>
                </div>
                <form v-if="canVisits && !closed && (!visits.length || showFollowUpForm)" id="wo-visit-form" class="grid scroll-mt-36 gap-3 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm md:grid-cols-2" @submit.prevent="addVisit">
                    <h2 class="m-0 text-sm font-semibold text-list-text md:col-span-2">{{ visits.length ? t('WORK_ORDER_FOLLOW_UP_VISIT') : t('WORK_ORDER_ADD_VISIT') }}</h2>
                    <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_START') }}<input v-model="visitForm.planned_start" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                    <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_END') }}<input v-model="visitForm.planned_end" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                    <label class="text-sm text-list-text md:col-span-2">{{ t('WORK_ORDER_NOTES') }}<textarea v-model="visitForm.notes" class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" rows="2" /></label>
                    <div class="flex flex-wrap gap-2 md:col-span-2">
                        <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('GENERAL_SAVE') }}</button>
                        <button v-if="visits.length" class="w-fit cursor-pointer rounded-lg border border-list-border px-3 py-2 text-sm font-semibold text-list-text" :disabled="busy" type="button" @click="cancelFollowUpForm">{{ t('GENERAL_CANCEL') }}</button>
                    </div>
                </form>
                <p v-if="!visits.length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_VISITS') }}</p>
                <article
                    v-for="(visit, index) in visits"
                    :key="visit.id"
                    class="rounded-xl border bg-list-surface p-4 shadow-sm"
                    :class="visit.status === 'in_progress' ? 'border-primary' : 'border-list-border'"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="m-0 text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_VISIT_SEQUENCE', { number: index + 1 }) }}</p>
                            <h3 class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ formatWhen(visit.planned_start) }} – {{ formatWhen(visit.planned_end) }}</h3>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="visitStatusClass(visit.status)">
                            <Icon class="size-3.5" :icon="visitStatusIcon(visit.status)" aria-hidden="true" />
                            <span class="font-medium text-list-text-muted">{{ t('WORK_ORDER_VISIT_STATUS') }}</span>
                            {{ t('WO_VISIT_' + visit.status.toUpperCase()) }}
                        </span>
                    </div>
                    <p v-if="visit.notes" class="mt-2 text-sm text-list-text">{{ visit.notes }}</p>
                    <p v-if="visit.actual_start" class="mt-2 text-xs text-list-text-muted">{{ t('WORK_ORDER_ACTUAL') }}: {{ formatWhen(visit.actual_start) }} – {{ formatWhen(visit.actual_end) }}</p>
                    <p v-if="visit.completion_notes" class="mt-2 text-sm text-list-text">{{ visit.completion_notes }}</p>
                    <div class="mt-3 rounded-lg bg-list-canvas px-3 py-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="m-0 text-xs font-semibold text-list-text">{{ t('WORK_ORDER_FINDING_COUNT', { count: visit.finding_count || 0 }) }}</p>
                            <button v-if="canFindings && !closed" type="button" class="cursor-pointer text-sm font-semibold text-primary" :disabled="busy" @click="openFindingDrawer(visit.id)">{{ t('WORK_ORDER_ADD_FINDING') }}</button>
                        </div>
                        <ul v-if="(visit.findings || []).length" class="m-0 mt-2 list-none p-0">
                            <li v-for="finding in visit.findings" :key="finding.id" class="border-t border-list-border py-2 first:border-t-0">
                                <p class="m-0 text-sm font-semibold text-list-text">{{ finding.title }}</p>
                                <p v-if="finding.description" class="m-0 mt-1 text-sm text-list-text">{{ finding.description }}</p>
                            </li>
                        </ul>
                    </div>
                    <div v-if="visitTasks(visit.id).length" class="mt-3 rounded-lg bg-list-canvas px-3 py-2">
                        <p class="m-0 text-xs font-semibold text-list-text">{{ t('WORK_ORDER_VISIT_TASKS') }}</p>
                        <ul class="m-0 mt-2 list-none p-0">
                            <li v-for="task in visitTasks(visit.id)" :key="task.id" class="border-t border-list-border py-2 first:border-t-0">
                                <p class="m-0 text-sm text-list-text" :class="task.status === 'completed' ? 'line-through' : ''">{{ task.title }}</p>
                            </li>
                        </ul>
                    </div>
                    <div v-if="visitMaterials(visit.id).length || (canMaterials && !closed)" class="mt-3 rounded-lg bg-list-canvas px-3 py-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="m-0 text-xs font-semibold text-list-text">{{ t('WORK_ORDER_VISIT_MATERIALS') }}</p>
                            <button v-if="canMaterials && !closed" type="button" class="cursor-pointer text-sm font-semibold text-primary" :disabled="busy" @click="prepareMaterialForVisit(visit.id)">{{ t('WORK_ORDER_ADD_MATERIAL') }}</button>
                        </div>
                        <ul v-if="visitMaterials(visit.id).length" class="m-0 mt-2 list-none p-0">
                            <li v-for="material in visitMaterials(visit.id)" :key="material.id" class="border-t border-list-border py-2 first:border-t-0">
                                <p class="m-0 text-sm text-list-text">{{ material.name }} · {{ material.used_quantity }} {{ material.unit }}</p>
                            </li>
                        </ul>
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-2 p-0">
                        <li v-for="assignment in activeAssignments(visit)" :key="assignment.id" class="flex items-center gap-2 rounded-full border border-list-border px-2 py-1 text-sm">
                            <span class="grid size-7 place-items-center rounded-full bg-primary-light text-xs font-semibold text-primary">{{ assignment.employee?.initials }}</span>
                            <span>{{ assignment.employee?.name }}</span>
                            <span class="text-list-text-muted">{{ t('WO_ROLE_' + assignment.role.toUpperCase()) }}</span>
                            <button v-if="canAssign && !closed && !visitClosed(visit)" type="button" class="cursor-pointer text-list-text-muted" :aria-label="t('WORK_ORDER_REMOVE_ASSIGNMENT')" @click="removeAssignment(assignment.id)">×</button>
                        </li>
                    </ul>
                    <form v-if="canAssign && !closed && !visitClosed(visit)" class="mt-3 flex flex-wrap gap-2" @submit.prevent="assign(visit.id)">
                        <select v-model="assignmentDraft.employee_id" class="rounded-lg border px-2 py-2 text-sm" :class="errorContext === 'assignment' ? 'border-error' : 'border-list-border'" required>
                            <option disabled value="">{{ t('WORK_ORDER_SELECT_EMPLOYEE') }}</option>
                            <option v-for="person in employees" :key="person.id" :value="person.id">{{ person.name }}</option>
                        </select>
                        <select v-model="assignmentDraft.role" class="rounded-lg border border-list-border px-2 py-2 text-sm">
                            <option v-for="role in roles" :key="role" :value="role">{{ t('WO_ROLE_' + role.toUpperCase()) }}</option>
                        </select>
                        <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand" :disabled="busy" type="submit">{{ t('WORK_ORDER_ASSIGN') }}</button>
                    </form>
                    <div v-if="canVisits && !closed && !visitClosed(visit)" class="mt-3 flex flex-col gap-2">
                        <form v-if="editingVisit === visit.id" class="grid gap-2 md:grid-cols-2" @submit.prevent="saveReschedule(visit.id)">
                            <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_START') }}<input v-model="reschedule.planned_start" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                            <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_END') }}<input v-model="reschedule.planned_end" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                            <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand md:col-span-2" :disabled="busy" type="submit">{{ t('GENERAL_SAVE') }}</button>
                        </form>
                        <label v-if="visit.status === 'in_progress'" class="flex flex-col gap-1 text-sm text-list-text">
                            {{ t('WORK_ORDER_VISIT_NOTES_PROMPT') }}
                            <textarea v-model="completionNotes[visit.id]" class="rounded-lg border border-list-border px-3 py-2" rows="2" />
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="startReschedule(visit)">{{ t('WORK_ORDER_RESCHEDULE') }}</button>
                            <button v-if="visit.status === 'scheduled'" type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'in_progress')">{{ t('WO_VISIT_START') }}</button>
                            <button v-if="visit.status === 'in_progress'" type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'completed')">{{ t('WO_VISIT_COMPLETE') }}</button>
                            <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'cancelled')">{{ t('WORK_ORDER_CANCEL_VISIT') }}</button>
                        </div>
                    </div>
                </article>
            </section>

            <section v-else-if="section === 'tasks'" id="wo-tasks" class="scroll-mt-36 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <p class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_TASK_PROGRESS', progress) }}</p>
                <form v-if="canTasks && !closed" class="mt-3 flex flex-wrap gap-2" @submit.prevent="addTask">
                    <input v-model="taskTitle" required class="min-w-0 flex-1 rounded-lg border border-list-border px-3 py-2 text-sm" :placeholder="t('WORK_ORDER_TASK_PLACEHOLDER')" />
                    <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand" :disabled="busy" type="submit">{{ t('WORK_ORDER_ADD_TASK') }}</button>
                </form>
                <ul class="m-0 mt-3 list-none p-0">
                    <li v-for="task in tasks" :key="task.id" class="flex items-start gap-3 border-b border-list-border py-3 last:border-b-0">
                        <input :checked="task.status === 'completed'" :disabled="!canTasks || closed || task.status === 'completed' || busy" type="checkbox" @change="completeTask(task.id)" />
                        <div class="min-w-0 flex-1">
                            <p class="m-0 text-sm font-semibold text-list-text" :class="task.status === 'completed' ? 'line-through' : ''">{{ task.title }}</p>
                            <p class="m-0 mt-1 text-xs text-list-text-muted">{{ visitContext(task.service_visit_id) }}</p>
                            <p v-if="task.completed_by_name" class="m-0 mt-1 text-xs text-list-text-muted">{{ task.completed_by_name }} · {{ formatWhen(task.completed_at) }}</p>
                        </div>
                        <div v-if="canTasks && !closed" class="flex gap-1">
                            <button type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_MOVE_UP')" @click="moveTask(task, -1)">↑</button>
                            <button type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_MOVE_DOWN')" @click="moveTask(task, 1)">↓</button>
                            <button v-if="task.status !== 'completed'" type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_REMOVE')" @click="removeTask(task.id)">×</button>
                        </div>
                    </li>
                </ul>
            </section>

            <section v-else-if="section === 'materials'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <form v-if="canMaterials && !closed" class="grid gap-2 md:grid-cols-4" @submit.prevent="addMaterial">
                    <input v-model="materialForm.name" required class="rounded-lg border border-list-border px-3 py-2 text-sm md:col-span-2" :placeholder="t('WORK_ORDER_MATERIAL_NAME')" />
                    <input v-model="materialForm.unit" class="rounded-lg border border-list-border px-3 py-2 text-sm" :placeholder="t('WORK_ORDER_UNIT')" />
                    <input v-model.number="materialForm.planned_quantity" min="0" step="0.01" class="rounded-lg border border-list-border px-3 py-2 text-sm" type="number" />
                    <label class="text-sm text-list-text md:col-span-4">{{ t('WORK_ORDER_FINDING_VISIT') }}
                        <select v-model="materialForm.service_visit_id" class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'">
                            <option value="">{{ t('WORK_ORDER_MATERIAL_GENERAL') }}</option>
                            <option v-for="(visit, index) in visits" :key="visit.id" :value="String(visit.id)">
                                {{ t('WORK_ORDER_VISIT_SEQUENCE', { number: index + 1 }) }} · {{ formatWhen(visit.planned_start) }}
                            </option>
                        </select>
                    </label>
                    <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand md:col-span-4" :disabled="busy" type="submit">{{ t('WORK_ORDER_ADD_MATERIAL') }}</button>
                </form>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[42rem] border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-list-border text-left text-xs font-medium text-list-text-muted">
                                <th class="px-2 py-2 font-medium">{{ t('WORK_ORDER_MATERIAL_NAME') }}</th>
                                <th class="px-2 py-2 font-medium">{{ t('WORK_ORDER_FINDING_VISIT') }}</th>
                                <th class="px-2 py-2 font-medium">{{ t('WORK_ORDER_UNIT') }}</th>
                                <th class="px-2 py-2 text-right font-medium">{{ t('WORK_ORDER_PLANNED_QUANTITY') }}</th>
                                <th class="px-2 py-2 text-right font-medium">{{ t('WORK_ORDER_USED_QUANTITY') }}</th>
                                <th v-if="canMaterials && !closed" class="px-2 py-2 font-medium"><span class="sr-only">{{ t('WORK_ORDER_REMOVE') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in materials" :key="row.id" class="border-b border-list-border">
                                <td class="px-2 py-2">{{ row.name }}</td>
                                <td class="px-2 py-2 text-list-text-muted">{{ visitContext(row.service_visit_id) }}</td>
                                <td class="px-2 py-2">{{ row.unit }}</td>
                                <td class="px-2 py-2 text-right">
                                    <input v-if="canMaterials && !closed" :value="row.planned_quantity" class="w-24 rounded-lg border border-list-border px-2 py-1 text-right tabular-nums" min="0" step="0.01" type="number" @change="updateMaterial(row.id, 'planned_quantity', ($event.target as HTMLInputElement).value)" />
                                    <span v-else class="tabular-nums">{{ row.planned_quantity }}</span>
                                </td>
                                <td class="px-2 py-2 text-right">
                                    <input v-if="canMaterials && !closed" :value="row.used_quantity" class="w-24 rounded-lg border border-list-border px-2 py-1 text-right tabular-nums" min="0" step="0.01" type="number" @change="updateMaterial(row.id, 'used_quantity', ($event.target as HTMLInputElement).value)" />
                                    <span v-else class="tabular-nums">{{ row.used_quantity }}</span>
                                </td>
                                <td v-if="canMaterials && !closed" class="px-2 py-2 text-right">
                                    <button type="button" class="cursor-pointer text-list-text-muted" @click="removeMaterial(row.id)">{{ t('WORK_ORDER_REMOVE') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-for="total in order.material_totals || []" :key="total.unit" class="mt-2 text-sm text-list-text-muted">
                    {{ t('WORK_ORDER_MATERIAL_TOTAL', total) }}
                </p>
            </section>

            <section v-else-if="section === 'findings'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_FINDING_HINT') }}</p>
                    <button v-if="canFindings && !closed" type="button" class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" @click="openFindingDrawer()">{{ t('WORK_ORDER_ADD_FINDING') }}</button>
                </div>
                <ul class="m-0 mt-3 list-none p-0">
                    <li v-for="finding in findings" :key="finding.id" class="border-b border-list-border py-3 last:border-b-0">
                        <p class="m-0 text-sm font-semibold text-list-text">{{ finding.title }}</p>
                        <p v-if="finding.description" class="mt-1 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ finding.description }}</p>
                        <p class="m-0 mt-1 text-xs text-list-text-muted">
                            {{ finding.created_by_name || t('WORK_ORDER_SYSTEM') }} · {{ formatWhen(finding.created_at) }}
                            · {{ visitContext(finding.service_visit_id) }}
                        </p>
                    </li>
                </ul>
                <p v-if="!findings.length" class="m-0 mt-3 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_FINDINGS') }}</p>
            </section>

            <section v-else-if="section === 'attachments'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <form v-if="canUpdate && !closed" class="flex flex-wrap items-center gap-2" @submit.prevent="upload">
                    <input ref="fileInput" accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.doc,.docx,application/pdf,image/jpeg,image/png,image/webp,text/plain" class="text-sm" :class="errorContext === 'file' ? 'text-error' : ''" type="file" @change="onFile" />
                    <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy || !selectedFile" type="submit">{{ t('WORK_ORDER_UPLOAD') }}</button>
                </form>
                <ul class="m-0 mt-3 list-none p-0">
                    <li v-for="file in order.attachments || []" :key="file.id" class="flex items-center justify-between gap-3 border-b border-list-border py-2 text-sm">
                        <button type="button" class="cursor-pointer truncate text-left font-semibold text-primary" @click="download(file)">{{ file.name }}</button>
                        <button v-if="canUpdate && !closed" type="button" class="cursor-pointer text-list-text-muted" @click="removeFile(file.id)">{{ t('WORK_ORDER_REMOVE') }}</button>
                    </li>
                </ul>
                <p v-if="!(order.attachments || []).length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_ATTACHMENTS') }}</p>
            </section>

            <section v-else-if="section === 'report'" id="service-report" class="rounded-xl border border-list-border bg-list-surface p-5 text-list-text shadow-sm">
                <div class="print-hide flex flex-wrap items-center justify-between gap-3">
                    <p class="m-0 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_INTERNAL') }}</p>
                    <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand" @click="printReport">
                        <Icon class="size-4" icon="material-symbols:print-outline-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_PRINT') }}
                    </button>
                </div>

                <header class="mt-4 border-b border-list-border pb-4">
                    <p class="m-0 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('SERVICE_REPORT') }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <h2 class="m-0 text-xl font-semibold">{{ order.number }}</h2>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="reportTone">{{ reportLabel }}</span>
                    </div>
                    <p class="m-0 mt-2 text-base font-semibold">{{ order.title }}</p>
                    <p class="m-0 mt-2 text-sm leading-6">{{ reportNote }}</p>
                </header>

                <section class="mt-5">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:assignment-outline-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_ORDER') }}
                    </h3>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6">{{ order.description || t('WORK_ORDER_NO_DESCRIPTION') }}</p>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_SECTION_CUSTOMER') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold">{{ order.customer_name || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_STATUS') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold">{{ t('GENERAL_' + order.status.toUpperCase()) }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm leading-6">
                                {{ order.site_name || '—' }}<br />
                                {{ order.site_street }}<br />
                                {{ order.site_postal_code }} {{ order.site_city }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_TYPE') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold">{{ t('WO_TYPE_' + order.type.toUpperCase()) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('WORK_ORDER_PRIORITY') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold">{{ t('GENERAL_' + order.priority.toUpperCase()) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="mt-6">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:event-outline-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_VISITS') }}
                    </h3>
                    <p v-if="hasScheduledVisit" class="mt-2 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_SCHEDULED_REMAINS') }}</p>
                    <p v-if="!visits.length" class="mt-3 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_NO_VISITS') }}</p>
                    <article v-for="(visit, index) in visits" :key="visit.id" class="mt-3 rounded-lg border border-list-border p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="m-0 text-sm font-semibold">{{ t('WORK_ORDER_VISIT_SEQUENCE', { number: index + 1 }) }}</p>
                            <span class="inline-flex items-center gap-1 rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold">
                                <Icon class="size-3.5" :icon="visitStatusIcon(visit.status)" aria-hidden="true" />
                                {{ t('WO_VISIT_' + visit.status.toUpperCase()) }}
                            </span>
                        </div>
                        <p class="m-0 mt-2 text-sm">{{ t('SERVICE_REPORT_PLANNED') }}: {{ formatWhen(visit.planned_start) }} – {{ formatWhen(visit.planned_end) }}</p>
                        <p class="m-0 mt-1 text-sm">{{ t('SERVICE_REPORT_ACTUAL') }}: {{ visit.actual_start ? formatWhen(visit.actual_start) + ' – ' + formatWhen(visit.actual_end) : '—' }}</p>
                        <p class="m-0 mt-2 text-sm">{{ activeAssignments(visit).length ? activeAssignments(visit).map((assignment) => assignment.employee?.name + ' · ' + t('WO_ROLE_' + assignment.role.toUpperCase())).join(', ') : t('SERVICE_REPORT_NO_ASSIGNMENT') }}</p>
                        <p v-if="visit.notes" class="mt-2 whitespace-pre-wrap text-sm leading-6">{{ visit.notes }}</p>
                        <p v-if="visit.completion_notes" class="mt-2 whitespace-pre-wrap text-sm leading-6">{{ visit.completion_notes }}</p>
                    </article>
                </section>

                <section class="mt-6">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:checklist-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_TASKS') }}
                    </h3>
                    <p v-if="!tasks.length" class="mt-3 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_NO_TASKS') }}</p>
                    <ul v-else class="m-0 mt-3 list-none p-0">
                        <li v-for="task in tasks" :key="task.id" class="border-t border-list-border py-2 first:border-t-0">
                            <p class="m-0 text-sm font-semibold">{{ task.title }}</p>
                            <p class="m-0 mt-1 text-xs text-list-text-muted">
                                {{ task.status === 'completed' ? t('GENERAL_COMPLETED') : t('SERVICE_REPORT_TASK_OPEN') }}
                                · {{ visitContext(task.service_visit_id) }}
                            </p>
                            <p v-if="task.completed_by_name || task.completed_at" class="m-0 mt-1 text-xs text-list-text-muted">
                                <span v-if="task.completed_by_name">{{ task.completed_by_name }}</span>
                                <span v-if="task.completed_by_name && task.completed_at"> · </span>
                                <span v-if="task.completed_at">{{ formatWhen(task.completed_at) }}</span>
                            </p>
                        </li>
                    </ul>
                </section>

                <section class="mt-6">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:inventory-2-outline-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_MATERIALS') }}
                    </h3>
                    <p v-if="!materials.length" class="mt-3 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_NO_MATERIALS') }}</p>
                    <template v-else>
                        <div v-for="(visit, index) in visits" :key="'materials-' + visit.id">
                            <template v-if="visitMaterials(visit.id).length">
                                <p class="mb-1 mt-3 text-xs font-semibold text-list-text-muted">{{ t('WORK_ORDER_VISIT_SEQUENCE', { number: index + 1 }) }}</p>
                                <ul class="m-0 list-none p-0">
                                    <li v-for="material in visitMaterials(visit.id)" :key="material.id" class="border-t border-list-border py-2 text-sm first:border-t-0">
                                        {{ material.name }} · {{ material.unit }} · {{ t('WORK_ORDER_PLANNED_QUANTITY') }} {{ material.planned_quantity }} · {{ t('WORK_ORDER_USED_QUANTITY') }} {{ material.used_quantity }}
                                    </li>
                                </ul>
                            </template>
                        </div>
                        <div v-if="unassignedMaterials.length">
                            <p class="mb-1 mt-3 text-xs font-semibold text-list-text-muted">{{ t('SERVICE_REPORT_UNASSIGNED_MATERIALS') }}</p>
                            <ul class="m-0 list-none p-0">
                                <li v-for="material in unassignedMaterials" :key="material.id" class="border-t border-list-border py-2 text-sm first:border-t-0">
                                    {{ material.name }} · {{ material.unit }} · {{ t('WORK_ORDER_PLANNED_QUANTITY') }} {{ material.planned_quantity }} · {{ t('WORK_ORDER_USED_QUANTITY') }} {{ material.used_quantity }}
                                </li>
                            </ul>
                        </div>
                    </template>
                </section>

                <section class="mt-6">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:troubleshoot-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_FINDINGS') }}
                    </h3>
                    <p v-if="!findings.length" class="mt-3 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_NO_FINDINGS') }}</p>
                    <ul v-else class="m-0 mt-3 list-none p-0">
                        <li v-for="finding in findings" :key="finding.id" class="border-t border-list-border py-2 first:border-t-0">
                            <p class="m-0 text-sm font-semibold">{{ finding.title }}</p>
                            <p v-if="finding.description" class="mt-1 whitespace-pre-wrap text-sm leading-6">{{ finding.description }}</p>
                            <p class="m-0 mt-1 text-xs text-list-text-muted">{{ formatWhen(finding.created_at) }} · {{ visitContext(finding.service_visit_id) }}</p>
                        </li>
                    </ul>
                </section>

                <section class="mt-6">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:attach-file-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_ATTACHMENTS') }}
                    </h3>
                    <p v-if="!(order.attachments || []).length" class="mt-3 text-sm text-list-text-muted">{{ t('SERVICE_REPORT_NO_ATTACHMENTS') }}</p>
                    <ul v-else class="m-0 mt-3 list-none p-0">
                        <li v-for="file in order.attachments" :key="file.id" class="flex flex-wrap items-center justify-between gap-2 border-t border-list-border py-2 text-sm first:border-t-0">
                            <span>{{ file.name }} · {{ visitContext(file.service_visit_id) }} · {{ formatWhen(file.created_at) }}</span>
                            <button type="button" class="print-hide cursor-pointer font-semibold text-primary" @click="download(file)">{{ t('SERVICE_REPORT_DOWNLOAD') }}</button>
                        </li>
                    </ul>
                </section>

                <section class="mt-6 border-t border-list-border pt-4">
                    <h3 class="m-0 flex items-center gap-2 text-sm font-semibold">
                        <Icon class="size-4 text-primary" icon="material-symbols:task-alt-rounded" aria-hidden="true" />
                        {{ t('SERVICE_REPORT_COMPLETION') }}
                    </h3>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6">{{ order.resolution || t('SERVICE_REPORT_NO_RESOLUTION') }}</p>
                    <p class="m-0 mt-2 text-sm">{{ t('SERVICE_REPORT_COMPLETED_AT') }}: {{ order.completed_at ? formatWhen(order.completed_at) : '—' }}</p>
                    <p class="m-0 mt-1 text-sm">{{ t('WORK_ORDER_STATUS') }}: {{ t('GENERAL_' + order.status.toUpperCase()) }}</p>
                </section>
            </section>

            <section v-else class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <ol class="m-0 list-none p-0">
                    <li v-for="event in activity" :key="event.id" class="border-b border-list-border py-3 last:border-b-0">
                        <p class="m-0 text-sm font-semibold text-list-text">{{ t('WO_EVENT_' + event.event.toUpperCase()) }}</p>
                        <p class="m-0 mt-1 text-xs text-list-text-muted">{{ event.actor || t('WORK_ORDER_SYSTEM') }} · {{ formatWhen(event.created_at) }}</p>
                    </li>
                </ol>
                <p v-if="!activity.length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_ACTIVITY') }}</p>
            </section>

        </div>
        <p v-else-if="!loading" class="m-0 text-sm text-list-text">{{ t('WORK_ORDER_UNAVAILABLE') }}</p>
    </DetailView>
</template>

<script setup lang="ts">
    import { computed, nextTick, onBeforeUnmount, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { AxiosError } from 'axios';
    import { DetailCard, DetailTabs, DetailView, UiStickySurface, type DetailStatus, type DetailTab } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { fieldServiceErrorContext, fieldServiceErrorKey } from '@/modules/field-service/validation';
    import type { ServiceVisitRecord, WorkOrderActivityRecord, WorkOrderAttachmentRecord, WorkOrderMaterialRecord, WorkOrderRecord, WorkOrderTaskRecord } from '@/modules/types/field-service/records.ts';
    import EntityModal from '@/components/modals/content-modals/EntityModal.vue';
    import WorkOrderFinding from '@/models/field-service/WorkOrderFinding.ts';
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

    type HeaderChip = {
        id: string;
        icon: string;
        label: string;
        value: string;
        to?: { name: string; params: { id: string } };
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
    const order = ref<WorkOrderRecord | null>(null);
    const section = ref('overview');
    const activity = ref<WorkOrderActivityRecord[]>([]);
    const employees = ref<{ id: number; name: string }[]>([]);
    const selectedFile = ref<File | null>(null);
    const fileInput = ref<HTMLInputElement | null>(null);
    const taskTitle = ref('');
    const pendingStatus = ref('');
    const resolution = ref('');
    const overflowOpen = ref(false);
    const visitForm = reactive({ planned_start: '', planned_end: '', notes: '' });
    const showFollowUpForm = ref(false);
    const editingVisit = ref<number | null>(null);
    const reschedule = reactive({ planned_start: '', planned_end: '' });
    const completionNotes = reactive<Record<number, string>>({});
    const materialForm = reactive({ name: '', unit: 'stuks', planned_quantity: 1, service_visit_id: '' });
    const assignmentDraft = reactive({ employee_id: '' as number | '', role: 'technician' });
    const roles = ['lead', 'technician', 'inspector', 'assistant'];

    const canUpdate = computed(() => auth.hasPermission('update work_orders'));
    const canVisits = computed(() => auth.hasPermission('manage work order visits'));
    const canAssign = computed(() => auth.hasPermission('assign work order employees'));
    const canTasks = computed(() => auth.hasPermission('manage work order tasks'));
    const canMaterials = computed(() => auth.hasPermission('manage work order materials'));
    const canFindings = computed(() => auth.hasPermission('manage work order findings'));
    const closed = computed(() => order.value?.status === 'completed' || order.value?.status === 'cancelled');
    const canPlanVisit = computed(() => canVisits.value && !closed.value);
    const origins = computed(() => {
        const items: { key: string; reference: string; title: string; meta: string; action: string; to: { name: string; params: { id: string } } }[] = [];
        for (const request of order.value?.service_requests ?? []) {
            items.push({
                key: 'request-' + request.id,
                reference: request.reference,
                title: request.title,
                meta: '',
                action: t('WORK_ORDER_VIEW_REQUEST'),
                to: { name: 'admin-service-requests-detail', params: { id: String(request.id) } },
            });
        }
        for (const maintenance of order.value?.planned_maintenances ?? []) {
            items.push({
                key: 'maintenance-' + maintenance.id,
                reference: maintenance.title,
                title: maintenance.planned_date ? formatDay(maintenance.planned_date) : t('WORK_ORDER_LINKED_MAINTENANCE'),
                meta: '',
                action: t('WORK_ORDER_VIEW_MAINTENANCE'),
                to: { name: 'admin-planned-maintenances-detail', params: { id: String(maintenance.id) } },
            });
        }
        return items;
    });
    const originCardTitle = computed(() => {
        if ((order.value?.service_requests?.length ?? 0) > 0) return t('WORK_ORDER_LINKED_REQUEST');
        return t('WORK_ORDER_LINKED_MAINTENANCE');
    });

    const lifecycleNote = computed(() => {
        if (order.value?.status === 'completed') return t('WORK_ORDER_COMPLETED_NOTE');
        if (order.value?.status === 'cancelled') return t('WORK_ORDER_CANCELLED_NOTE');
        return '';
    });
    const errorContext = computed(() => (formError.value ? fieldServiceErrorContext(errorField.value) : ''));
    const visits = computed(() => order.value?.visits ?? []);
    const orderedVisits = computed(() =>
        [...visits.value].sort((left, right) => (left.planned_start || '').localeCompare(right.planned_start || '')),
    );
    const tasks = computed(() => order.value?.tasks ?? []);
    const materials = computed(() => order.value?.materials ?? []);
    const findings = computed(() => order.value?.findings ?? []);
    const unassignedMaterials = computed(() => materials.value.filter((material) => !material.service_visit_id));
    const hasScheduledVisit = computed(() => visits.value.some((visit) => visit.status === 'scheduled'));
    const reportLabel = computed(() => {
        if (order.value?.status === 'completed') return t('SERVICE_REPORT_COMPLETED');
        if (order.value?.status === 'cancelled') return t('GENERAL_CANCELLED');
        return t('SERVICE_REPORT_DRAFT');
    });
    const reportNote = computed(() => {
        if (order.value?.status === 'completed') return t('SERVICE_REPORT_COMPLETED_NOTE');
        if (order.value?.status === 'cancelled') return t('SERVICE_REPORT_CANCELLED_NOTE');
        return t('SERVICE_REPORT_DRAFT_NOTE');
    });
    const reportTone = computed(() => {
        if (order.value?.status === 'completed') return 'bg-primary-light text-primary';
        if (order.value?.status === 'cancelled') return 'bg-list-canvas text-list-text-muted';
        return 'bg-list-canvas text-list-text';
    });
    const progress = computed(() => order.value?.task_summary ?? { total: tasks.value.length, completed: tasks.value.filter((task) => task.status === 'completed').length });
    const description = computed(() => order.value?.title ?? '');
    const headerStatus = computed((): DetailStatus | undefined => {
        if (!order.value) return undefined;
        const tone = order.value.status === 'cancelled' ? 'negative' : order.value.status === 'completed' ? 'positive' : 'neutral';
        return { label: t('GENERAL_' + order.value.status.toUpperCase()), tone };
    });
    const statusBadgeClass = computed(() => {
        if (order.value?.status === 'completed') return 'bg-success-light text-success';
        if (order.value?.status === 'cancelled') return 'bg-list-canvas text-list-text-muted';
        if (order.value?.status === 'in_progress') return 'bg-primary-light text-primary';
        return 'bg-[color-mix(in_srgb,var(--color-primary)_10%,var(--color-list-surface))] text-primary';
    });
    const tabs = computed<DetailTab[]>(() => [
        { id: 'overview', label: t('WORK_ORDER_TAB_OVERVIEW'), icon: 'material-symbols:grid-view-outline-rounded' },
        { id: 'planning', label: t('WORK_ORDER_TAB_PLANNING'), icon: 'material-symbols:event-outline-rounded' },
        { id: 'tasks', label: t('WORK_ORDER_TAB_TASKS'), icon: 'material-symbols:checklist-rounded' },
        { id: 'materials', label: t('WORK_ORDER_TAB_MATERIALS'), icon: 'material-symbols:inventory-2-outline-rounded' },
        { id: 'findings', label: t('WORK_ORDER_TAB_FINDINGS'), icon: 'material-symbols:search-rounded' },
        { id: 'attachments', label: t('WORK_ORDER_TAB_ATTACHMENTS'), icon: 'material-symbols:attach-file-rounded' },
        { id: 'report', label: t('SERVICE_REPORT'), icon: 'material-symbols:description-outline-rounded' },
        { id: 'activity', label: t('WORK_ORDER_TAB_ACTIVITY'), icon: 'material-symbols:history-rounded' },
    ]);
    const headerChips = computed<HeaderChip[]>(() => {
        if (!order.value) return [];
        const chips: HeaderChip[] = [
            {
                id: 'priority',
                icon: 'material-symbols:flag-outline-rounded',
                label: t('WORK_ORDER_PRIORITY'),
                value: t('GENERAL_' + order.value.priority.toUpperCase()),
            },
            {
                id: 'source',
                icon: 'material-symbols:settings-outline-rounded',
                label: t('WORK_ORDER_SOURCE'),
                value: t('WO_SOURCE_' + order.value.source.toUpperCase()),
            },
        ];
        for (const request of order.value.service_requests ?? []) {
            chips.push({
                id: 'request-' + request.id,
                icon: 'material-symbols:link-rounded',
                label: t('SERVICE_REQUEST'),
                value: request.reference,
                to: { name: 'admin-service-requests-detail', params: { id: String(request.id) } },
            });
        }
        for (const maintenance of order.value.planned_maintenances ?? []) {
            chips.push({
                id: 'maintenance-' + maintenance.id,
                icon: 'material-symbols:event-repeat-rounded',
                label: t('WORK_ORDER_LINKED_MAINTENANCE'),
                value: maintenance.title,
                to: { name: 'admin-planned-maintenances-detail', params: { id: String(maintenance.id) } },
            });
        }
        return chips;
    });
    const overviewFacts = computed(() => {
        const current = order.value;
        if (!current) return [];
        return [
            { id: 'type', icon: 'material-symbols:sell-outline-rounded', label: t('WORK_ORDER_TYPE'), value: t('WO_TYPE_' + current.type.toUpperCase()) },
            { id: 'priority', icon: 'material-symbols:flag-outline-rounded', label: t('WORK_ORDER_PRIORITY'), value: t('GENERAL_' + current.priority.toUpperCase()) },
            { id: 'source', icon: 'material-symbols:settings-outline-rounded', label: t('WORK_ORDER_SOURCE'), value: t('WO_SOURCE_' + current.source.toUpperCase()) },
            { id: 'requested', icon: 'material-symbols:calendar-month-outline-rounded', label: t('WORK_ORDER_REQUESTED_DATE'), value: current.requested_date ? formatDay(current.requested_date) : '—' },
            { id: 'due', icon: 'material-symbols:event-outline-rounded', label: t('WORK_ORDER_DUE_DATE'), value: current.due_date ? formatDay(current.due_date) : '—' },
            { id: 'reference', icon: 'material-symbols:tag-rounded', label: t('WORK_ORDER_EXTERNAL_REFERENCE'), value: current.customer_reference || '—' },
        ];
    });
    const siteAddress = computed(() => {
        const current = order.value;
        if (!current) return '—';
        const parts = [current.site_street, [current.site_postal_code, current.site_city].filter(Boolean).join(' ')].filter(Boolean);
        return parts.join(', ') || '—';
    });
    const executionMetrics = computed(() => [
        {
            id: 'tasks',
            tab: 'tasks',
            icon: 'material-symbols:checklist-rounded',
            label: t('WORK_ORDER_TASKS_COUNT'),
            value: progress.value.total ? `${progress.value.completed}/${progress.value.total}` : '0',
        },
        {
            id: 'materials',
            tab: 'materials',
            icon: 'material-symbols:inventory-2-outline-rounded',
            label: t('WORK_ORDER_MATERIALS_COUNT'),
            value: String(materials.value.length),
        },
        {
            id: 'findings',
            tab: 'findings',
            icon: 'material-symbols:search-rounded',
            label: t('WORK_ORDER_FINDINGS_COUNT'),
            value: String(findings.value.length),
        },
    ]);
    const statusGuidance = computed(() => {
        if (!order.value) return '';
        if (order.value.status === 'completed') return t('WORK_ORDER_NEXT_COMPLETED');
        if (order.value.status === 'cancelled') return t('WORK_ORDER_NEXT_CANCELLED');
        if (order.value.status === 'on_hold') return t('WORK_ORDER_NEXT_ON_HOLD');
        if (order.value.status === 'in_progress') return t('WORK_ORDER_NEXT_IN_PROGRESS');
        if (order.value.status === 'planned') return t('WORK_ORDER_NEXT_PLANNED');
        return t('WORK_ORDER_NEXT_DRAFT');
    });
    const statusActions = computed(() =>
        (order.value?.allowed_transitions ?? []).filter((status) => {
            if (status === 'completed') return auth.hasPermission('complete work orders');
            if (status === 'cancelled') return auth.hasPermission('cancel work orders');
            return canUpdate.value;
        }),
    );
    const statusToolbarActions = computed<ToolbarAction[]>(() =>
        statusActions.value.map((status) => ({
            id: status,
            label: t('WO_TRANSITION_' + status.toUpperCase()),
            icon: statusIcon(status),
            run: () => beginStatus(status),
        })),
    );
    const primaryAction = computed<ToolbarAction | null>(() => {
        if (canPlanVisit.value) {
            return {
                id: 'plan-visit',
                label: t('WORK_ORDER_ADD_VISIT'),
                icon: 'material-symbols:add-rounded',
                run: () => {
                    void openPlanVisit();
                },
            };
        }
        return statusToolbarActions.value.find((action) => action.id !== 'cancelled') ?? null;
    });
    const secondaryActions = computed(() => statusToolbarActions.value.filter((action) => action.id !== primaryAction.value?.id));
    const desktopSecondaryActions = computed(() => secondaryActions.value);
    const overflowActions = computed(() => secondaryActions.value);
    const toolbarVisible = computed(() => Boolean(primaryAction.value) || secondaryActions.value.length > 0);

    function statusIcon(status: string): string {
        if (status === 'planned') return 'material-symbols:event-available-outline-rounded';
        if (status === 'in_progress') return 'material-symbols:play-arrow-rounded';
        if (status === 'on_hold') return 'material-symbols:pause-rounded';
        if (status === 'completed') return 'material-symbols:check-circle-outline-rounded';
        if (status === 'cancelled') return 'material-symbols:cancel-outline-rounded';
        return 'material-symbols:flag-outline-rounded';
    }

    function visitSequence(visitId: number): number {
        const index = orderedVisits.value.findIndex((visit) => visit.id === visitId);
        return index < 0 ? 1 : index + 1;
    }

    function fromLocalInput(value: string): string {
        if (!value) return value;
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toISOString();
    }

    function toLocalInput(value?: string | null): string {
        if (!value) return '';
        const date = new Date(value);
        const pad = (part: number) => String(part).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }

    function startReschedule(visit: ServiceVisitRecord): void {
        editingVisit.value = visit.id;
        reschedule.planned_start = toLocalInput(visit.planned_start);
        reschedule.planned_end = toLocalInput(visit.planned_end);
    }

    async function saveReschedule(visitId: number): Promise<void> {
        await run(async () => {
            const response = await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}`, {
                planned_start: fromLocalInput(reschedule.planned_start),
                planned_end: fromLocalInput(reschedule.planned_end),
            });
            editingVisit.value = null;
            return response.data.data;
        });
    }

    function formatWhen(value?: string | null): string {
        if (!value) return '—';
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
    }

    function formatDay(value: string): string {
        const [year = 1970, month = 1, day = 1] = value.slice(0, 10).split('-').map(Number);
        return new Intl.DateTimeFormat(locale.value || 'nl', { dateStyle: 'medium' }).format(new Date(year, month - 1, day));
    }

    function activeAssignments(visit: ServiceVisitRecord) {
        return visit.assignments.filter((assignment) => !assignment.removed_at);
    }

    function visitClosed(visit: ServiceVisitRecord): boolean {
        return visit.status === 'completed' || visit.status === 'cancelled';
    }

    function visitStatusClass(status: string): string {
        if (status === 'completed') return 'bg-primary-light text-primary';
        if (status === 'in_progress') return 'bg-primary text-on-brand';
        if (status === 'cancelled') return 'bg-list-canvas text-list-text-muted';
        return 'bg-list-canvas text-list-text';
    }

    function visitStatusIcon(status: string): string {
        if (status === 'completed') return 'material-symbols:check-circle-outline-rounded';
        if (status === 'in_progress') return 'material-symbols:play-circle-outline-rounded';
        if (status === 'cancelled') return 'material-symbols:cancel-outline-rounded';
        return 'material-symbols:event-outline-rounded';
    }

    function visitTasks(visitId: number): WorkOrderTaskRecord[] {
        return tasks.value.filter((task) => task.service_visit_id === visitId);
    }

    function visitMaterials(visitId: number): WorkOrderMaterialRecord[] {
        return materials.value.filter((material) => material.service_visit_id === visitId);
    }

    function visitContext(visitId: number | null): string {
        if (!visitId) return t('WORK_ORDER_NO_VISIT_LINK');
        const index = visits.value.findIndex((visit) => visit.id === visitId);
        if (index < 0) return t('WORK_ORDER_NO_VISIT_LINK');
        return t('WORK_ORDER_VISIT_SEQUENCE', { number: index + 1 }) + ' · ' + formatWhen(visits.value[index].planned_start);
    }

    function printReport(): void {
        document.body.classList.add('print-service-report');
        window.addEventListener('afterprint', clearPrintReport, { once: true });
        window.print();
    }

    function clearPrintReport(): void {
        document.body.classList.remove('print-service-report');
    }

    function cancelFollowUpForm(): void {
        showFollowUpForm.value = false;
        visitForm.planned_start = '';
        visitForm.planned_end = '';
        visitForm.notes = '';
    }

    function prepareMaterialForVisit(visitId: number): void {
        materialForm.service_visit_id = String(visitId);
        section.value = 'materials';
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

    async function jumpToPlanning(): Promise<void> {
        section.value = 'planning';
        await scrollToId('wo-planning');
    }

    async function jumpToTasks(): Promise<void> {
        section.value = 'tasks';
        await scrollToId('wo-tasks');
    }

    async function openPlanVisit(): Promise<void> {
        if (!canPlanVisit.value) return;
        section.value = 'planning';
        if (visits.value.length) showFollowUpForm.value = true;
        await scrollToId(visits.value.length ? 'wo-visit-form' : 'wo-planning');
    }

    function onDocumentClick(event: MouseEvent): void {
        const target = event.target as HTMLElement | null;
        if (!target?.closest('[data-wo-overflow]')) overflowOpen.value = false;
    }

    function onDocumentKey(event: KeyboardEvent): void {
        if (event.key === 'Escape') overflowOpen.value = false;
    }

    function runOverflow(action: ToolbarAction): void {
        overflowOpen.value = false;
        action.run();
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
        formError.value = key && te(key) ? t(key) : message || t('WORK_ORDER_SAVE_FAILED');
    }

    async function load(): Promise<void> {
        loading.value = true;
        formError.value = '';
        try {
            const response = await http.get<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}`);
            order.value = response.data.data;
        } catch {
            order.value = null;
        } finally {
            loading.value = false;
        }
    }

    async function run(action: () => Promise<WorkOrderRecord | void>): Promise<void> {
        if (busy.value) return;
        busy.value = true;
        formError.value = '';
        errorField.value = '';
        try {
            const next = await action();
            if (next) order.value = next;
        } catch (error) {
            failure(error);
        } finally {
            busy.value = false;
        }
    }

    function beginStatus(status: string): void {
        if (status === 'completed') {
            pendingStatus.value = 'completed';
            void scrollToId('wo-resolution-form');
            return;
        }
        pendingStatus.value = '';
        void changeStatus(status);
    }

    async function changeStatus(status: string): Promise<void> {
        const note = status === 'completed' ? resolution.value.trim() : undefined;
        if (status === 'completed' && !note) return;
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/status`, { status, resolution: note });
            pendingStatus.value = '';
            resolution.value = '';
            return response.data.data;
        });
    }

    async function addVisit(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits`, {
                planned_start: fromLocalInput(visitForm.planned_start),
                planned_end: fromLocalInput(visitForm.planned_end),
                notes: visitForm.notes || null,
            });
            visitForm.planned_start = '';
            visitForm.planned_end = '';
            visitForm.notes = '';
            showFollowUpForm.value = false;
            return response.data.data;
        });
    }

    async function visitStatus(visitId: number, status: string): Promise<void> {
        await run(async () => (await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}/status`, {
            status,
            completion_notes: status === 'completed' ? completionNotes[visitId] || null : undefined,
        })).data.data);
    }

    async function assign(visitId: number): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}/assignments`, assignmentDraft);
            assignmentDraft.employee_id = '';
            return response.data.data;
        });
    }

    async function removeAssignment(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/assignments/${id}`)).data.data);
    }

    function openFindingDrawer(visitId?: number): void {
        if (!order.value || busy.value || closed.value || !canFindings.value) return;
        const current = order.value;
        const visitOptions = (current.visits ?? []).map((visit) => ({
            value: String(visit.id),
            label: formatWhen(visit.planned_start),
        }));
        WorkOrderFinding.visitOptions = visitOptions;
        const drawer = new WorkOrderFinding().createDrawer();
        busy.value = true;
        modal.open({
            title: 'WORK_ORDER_ADD_FINDING',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: 'work-order-findings',
                model: WorkOrderFinding,
                record: {
                    title: '',
                    description: '',
                    service_visit_id: visitId ? String(visitId) : '',
                },
            },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'GENERAL_SAVE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.SAVE },
            ],
            onBeforeClose: async (data, component) => {
                const payload = data as EntityModalDataResult;
                try {
                    const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${current.id}/findings`, payload.record);
                    order.value = response.data.data;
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
                busy.value = false;
                toast.success('WORK_ORDER_FINDING_SAVED');
            },
            onDismiss() {
                busy.value = false;
            },
        });
    }

    async function addTask(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks`, { title: taskTitle.value });
            taskTitle.value = '';
            return response.data.data;
        });
    }

    async function removeTask(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${id}`)).data.data);
    }

    async function completeTask(id: number): Promise<void> {
        await run(async () => (await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${id}/complete`)).data.data);
    }

    async function moveTask(task: { id: number; sort_order: number }, direction: number): Promise<void> {
        const ordered = [...tasks.value];
        const index = ordered.findIndex((item) => item.id === task.id);
        const swap = ordered[index + direction];
        if (!swap) return;
        await run(async () => {
            await http.put(`work-orders/${route.params.id}/tasks/${task.id}`, { sort_order: swap.sort_order });
            const response = await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${swap.id}`, { sort_order: task.sort_order });
            return response.data.data;
        });
    }

    async function addMaterial(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials`, {
                name: materialForm.name,
                unit: materialForm.unit,
                planned_quantity: materialForm.planned_quantity,
                service_visit_id: materialForm.service_visit_id ? Number(materialForm.service_visit_id) : null,
            });
            materialForm.name = '';
            materialForm.planned_quantity = 1;
            materialForm.service_visit_id = '';
            return response.data.data;
        });
    }

    async function updateMaterial(id: number, field: 'planned_quantity' | 'used_quantity', value: string): Promise<void> {
        await run(async () => (await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials/${id}`, { [field]: value })).data.data);
    }

    async function removeMaterial(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials/${id}`)).data.data);
    }

    function onFile(event: Event): void {
        selectedFile.value = (event.target as HTMLInputElement).files?.[0] ?? null;
    }

    async function upload(): Promise<void> {
        if (!selectedFile.value) return;
        const body = new FormData();
        body.append('file', selectedFile.value);
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/attachments`, body);
            selectedFile.value = null;
            if (fileInput.value) fileInput.value.value = '';
            return response.data.data;
        });
    }

    async function download(file: WorkOrderAttachmentRecord): Promise<void> {
        const response = await http.get(`work-orders/${route.params.id}/attachments/${file.id}`, { responseType: 'blob' });
        const url = URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = file.name;
        link.click();
        URL.revokeObjectURL(url);
    }

    async function removeFile(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/attachments/${id}`)).data.data);
    }

    async function loadActivity(): Promise<void> {
        const response = await http.get<{ data: WorkOrderActivityRecord[] }>(`work-orders/${route.params.id}/activity`);
        activity.value = response.data.data;
    }

    async function loadEmployees(): Promise<void> {
        const response = await http.get<{ data: { id: number; first_name: string; last_name: string; is_active?: boolean }[] }>('employees', { params: { per_page: 200 } });
        employees.value = response.data.data
            .filter((person) => person.is_active !== false)
            .map((person) => ({ id: person.id, name: `${person.first_name} ${person.last_name}` }));
    }

    const workOrderTabs = ['overview', 'planning', 'tasks', 'materials', 'findings', 'attachments', 'report', 'activity'];

    function sectionFromQuery(): string {
        const tab = typeof route.query.tab === 'string' ? route.query.tab : '';
        return workOrderTabs.includes(tab) ? tab : 'overview';
    }

    watch(() => [route.params.id, route.query.tab], () => {
        section.value = sectionFromQuery();
        pendingStatus.value = '';
        resolution.value = '';
        overflowOpen.value = false;
        showFollowUpForm.value = false;
        activity.value = [];
        void load().then(() => {
            if (section.value === 'planning') void scrollToId('wo-planning');
            if (section.value === 'tasks') void scrollToId('wo-tasks');
        });
    }, { immediate: true });

    watch(section, (value) => {
        overflowOpen.value = false;
        if (value === 'activity') void loadActivity().catch(failure);
    });

    onMounted(() => {
        document.addEventListener('click', onDocumentClick);
        document.addEventListener('keydown', onDocumentKey);
        void loadEmployees().catch(() => undefined);
    });

    onUnmounted(() => {
        document.removeEventListener('click', onDocumentClick);
        document.removeEventListener('keydown', onDocumentKey);
    });

    onBeforeUnmount(clearPrintReport);
</script>

<style>
    @media print {
        body.print-service-report,
        body.print-service-report #app,
        body.print-service-report main,
        body.print-service-report main * {
            overflow: visible !important;
            height: auto !important;
            max-height: none !important;
            background: #fff !important;
        }

        body.print-service-report * {
            visibility: hidden;
        }

        body.print-service-report #service-report,
        body.print-service-report #service-report * {
            visibility: visible;
            color: #111;
        }

        body.print-service-report #service-report {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: 0;
            box-shadow: none;
            background: #fff;
        }

        body.print-service-report #service-report .print-hide {
            display: none !important;
        }

        body.print-service-report #service-report article,
        body.print-service-report #service-report section {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>
