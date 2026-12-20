<template>
    <PageLayout :label="pageLabel">
        <div class="relative flex min-h-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 overflow-y-auto pt-3">
                <div class="flex min-h-full flex-col gap-3.5 px-1 pb-4">
                    <header class="relative isolate overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-3 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
                        <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                            <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                            <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                        </svg>
                        <img class="pointer-events-none absolute inset-y-0 right-0 hidden h-full w-[min(42%,22rem)] object-cover object-left opacity-80 [mask-image:linear-gradient(90deg,transparent,black_32%)] md:block" src="/workspace-hero.svg" alt="" />
                        <div class="relative z-[1] flex min-w-0 items-center gap-3.5">
                            <div class="grid size-12 shrink-0 place-items-center rounded-xl bg-primary-light text-primary sm:size-14" aria-hidden="true">
                                <Icon icon="material-symbols:handyman-outline-rounded" class="size-6 sm:size-7" />
                            </div>
                            <div class="min-w-0">
                                <h1 class="m-0 text-xl leading-tight font-semibold tracking-tight text-list-text sm:text-2xl">{{ greeting }}</h1>
                                <p class="mt-0.5 max-w-2xl text-sm leading-5 text-list-text-muted">{{ intro }}</p>
                            </div>
                        </div>
                    </header>

                    <div v-if="error" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-list-border bg-list-surface px-4 py-3">
                        <p class="m-0 text-sm text-list-text">{{ t('FS_DASHBOARD_ERROR') }}</p>
                        <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand" @click="load">
                            {{ t('FS_DASHBOARD_RETRY') }}
                        </button>
                    </div>

                    <section v-else-if="limitedAccess" class="rounded-2xl border border-list-border bg-list-surface px-5 py-6 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                        <h2 class="m-0 text-lg font-semibold text-list-text">{{ t('FS_DASHBOARD_LIMITED_TITLE') }}</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-list-text-muted">{{ t('FS_DASHBOARD_LIMITED_BODY') }}</p>
                    </section>

                    <template v-else>
                        <div v-if="dashboard?.missing_employee" class="flex items-center gap-2 rounded-lg border border-sky-100 bg-sky-50/70 px-3 py-1.5">
                            <Icon icon="material-symbols:info-outline-rounded" class="size-4 shrink-0 text-sky-700" aria-hidden="true" />
                            <p class="m-0 min-w-0 text-xs leading-5 text-list-text">
                                <span class="font-semibold">{{ t('FS_DASHBOARD_GENERAL_TITLE') }}</span>
                                <span class="text-list-text-muted"> · {{ t('FS_DASHBOARD_NO_EMPLOYEE_NOTICE') }}</span>
                            </p>
                        </div>

                        <section class="grid grid-cols-2 items-stretch gap-3.5 xl:grid-cols-4" :aria-label="pageLabel">
                            <template v-if="loading">
                                <Skeleton v-for="index in 4" :key="index" class="h-[5.5rem] rounded-2xl" />
                            </template>
                            <template v-else>
                                <button
                                    v-for="card in kpiCards"
                                    :key="card.id"
                                    type="button"
                                    class="flex min-h-[5.5rem] w-full cursor-pointer items-center gap-3 rounded-2xl border px-3.5 py-3 text-left shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] transition hover:-translate-y-px hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:px-4"
                                    :class="card.cardClass || 'border-list-border bg-list-surface'"
                                    @click="card.go"
                                >
                                    <span class="grid size-12 shrink-0 place-items-center rounded-xl sm:size-[3.25rem]" :class="card.iconClass" aria-hidden="true">
                                        <Icon :icon="card.icon" class="size-6" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-3xl font-semibold tabular-nums leading-none text-list-text">{{ card.value }}</span>
                                        <span class="mt-1.5 block text-xs font-medium leading-4 text-list-text-muted sm:text-sm">{{ card.label }}</span>
                                    </span>
                                </button>
                            </template>
                        </section>

                        <section v-if="isGeneral" class="grid min-w-0 items-start gap-3.5 lg:grid-cols-2 2xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1.05fr)_minmax(15.5rem,0.75fr)]">
                            <article id="fs-upcoming" class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-2.5 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                            {{ t('FS_DASHBOARD_UPCOMING') }}
                                        </h2>
                                        <p class="m-0 mt-0.5 text-xs text-list-text-muted">{{ t('FS_DASHBOARD_NEXT_7_DAYS') }}</p>
                                    </div>
                                    <button v-if="canOpenPlanning" type="button" class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="router.push({ name: 'admin-planned-maintenances-overview' })">
                                        {{ t('FS_DASHBOARD_VIEW_CALENDAR') }}
                                        <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                    </button>
                                    <button v-else type="button" class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-overview' })">
                                        {{ t('FS_DASHBOARD_VIEW_ALL_ORDERS') }}
                                        <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                                <div v-if="loading" class="flex flex-col gap-2">
                                    <Skeleton v-for="index in 3" :key="index" class="h-12 rounded-xl" />
                                </div>
                                <ol v-else-if="upcomingVisitGroups.length" class="relative m-0 list-none p-0">
                                    <li v-for="(group, groupIndex) in upcomingVisitGroups" :key="group.date || groupIndex" class="relative flex gap-2.5 pb-2 last:pb-0">
                                        <div class="relative flex w-14 shrink-0 flex-col items-center pt-1 text-center">
                                            <span v-if="groupIndex < upcomingVisitGroups.length - 1" class="absolute top-8 bottom-[-0.5rem] w-px bg-list-border" aria-hidden="true" />
                                            <span class="text-[11px] font-semibold uppercase tracking-wide text-list-text">{{ visitWeekday(group.visits[0]) }}</span>
                                            <span class="text-[11px] font-medium uppercase tabular-nums text-list-text-muted">{{ visitDayMonth(group.visits[0]) }}</span>
                                        </div>
                                        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                                            <button
                                                v-for="visit in group.visits"
                                                :key="visit.id"
                                                type="button"
                                                class="flex min-w-0 cursor-pointer items-start gap-2 rounded-xl border border-l-4 px-2.5 py-1.5 text-left hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                                :class="visitStatusTone(visit.status).card"
                                                @click="openWorkOrder(visit.work_order?.id, 'planning')"
                                            >
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                                                        <span class="min-w-0 text-sm font-semibold text-list-text">{{ visit.work_order?.number }}</span>
                                                        <span class="flex shrink-0 flex-wrap items-center gap-1">
                                                            <span v-if="visit.unassigned" class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">{{ t('FS_DASHBOARD_UNASSIGNED') }}</span>
                                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="visitStatusTone(visit.status).badge">{{ visitStatusLabel(visit.status) }}</span>
                                                        </span>
                                                    </span>
                                                    <span class="mt-0.5 block truncate text-sm text-list-text">{{ visit.work_order?.title }}</span>
                                                    <span class="mt-0.5 flex min-w-0 items-center gap-2 text-xs text-list-text-muted">
                                                        <span class="min-w-0 truncate">{{ visit.service_site?.name || visit.customer?.name || t('FS_DASHBOARD_NO_PLACE') }}</span>
                                                        <span class="inline-flex shrink-0 items-center gap-1 tabular-nums">
                                                            <Icon icon="material-symbols:schedule-outline-rounded" class="size-3.5" aria-hidden="true" />
                                                            {{ visitTimeRange(visit) }}
                                                        </span>
                                                    </span>
                                                </span>
                                            </button>
                                        </div>
                                    </li>
                                </ol>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_UPCOMING_EMPTY') }}</p>
                            </article>

                            <article id="fs-orders" class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-2.5 flex items-start justify-between gap-3">
                                    <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                        <Icon icon="material-symbols:layers-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                        {{ t('FS_DASHBOARD_OPEN_ORDERS') }}
                                    </h2>
                                    <button type="button" class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-overview' })">
                                        {{ t('FS_DASHBOARD_ALL_ORDERS_SHORT') }}
                                        <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    <button
                                        v-for="filter in generalOrderFilters"
                                        :key="filter.id"
                                        type="button"
                                        class="inline-flex h-7 cursor-pointer items-center rounded-full px-2.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        :class="orderFilter === filter.id ? 'bg-primary text-on-brand' : 'bg-list-canvas text-list-text-muted hover:text-list-text'"
                                        @click="orderFilter = filter.id"
                                    >
                                        {{ filter.label }}
                                    </button>
                                </div>
                                <div v-if="loading" class="flex flex-col gap-2">
                                    <Skeleton v-for="index in 4" :key="index" class="h-12 rounded-xl" />
                                </div>
                                <ul v-else-if="visibleGeneralOrders.length" class="m-0 flex list-none flex-col p-0">
                                    <li v-for="order in visibleGeneralOrders" :key="order.id" class="border-t border-list-border first:border-t-0">
                                        <button type="button" class="flex w-full min-w-0 cursor-pointer items-center gap-2.5 rounded-lg px-1 py-1.5 text-left hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" @click="openWorkOrder(order.id)">
                                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                                                <Icon icon="material-symbols:handyman-outline-rounded" class="size-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-list-text">{{ order.number }}</span>
                                                <span class="mt-0.5 block truncate text-xs text-list-text">{{ order.title }}</span>
                                                <span class="mt-0.5 block truncate text-xs text-list-text-muted">{{ placeLabel(order.customer?.name, order.service_site?.name) }}</span>
                                            </span>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="orderStatusClass(order.status)">{{ t('GENERAL_' + order.status.toUpperCase()) }}</span>
                                            <Icon icon="material-symbols:chevron-right-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                        </button>
                                    </li>
                                </ul>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_OPEN_ORDERS_EMPTY') }}</p>
                            </article>

                            <div class="flex min-w-0 flex-col gap-3.5 lg:col-span-2 2xl:col-span-1">
                                <article class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                    <h2 class="m-0 mb-2.5 flex items-center gap-2 text-sm font-semibold text-list-text">
                                        <Icon icon="material-symbols:bolt-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                        {{ t('FS_DASHBOARD_QUICK_ACTIONS') }}
                                    </h2>
                                    <div v-if="loading">
                                        <Skeleton class="h-32 rounded-xl" />
                                    </div>
                                    <div v-else-if="generalQuickActions.length" class="flex flex-col gap-1.5">
                                        <button
                                            v-for="action in generalQuickActions"
                                            :key="action.id"
                                            type="button"
                                            class="inline-flex h-9 w-full cursor-pointer items-center gap-2 rounded-lg px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                            :class="action.primary ? 'bg-primary text-on-brand' : 'border border-list-border bg-list-surface text-list-text hover:border-primary'"
                                            @click="action.run"
                                        >
                                            <Icon :icon="action.icon" class="size-4 shrink-0" aria-hidden="true" />
                                            {{ action.label }}
                                        </button>
                                    </div>
                                    <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_GENERAL_ACTIONS_EMPTY') }}</p>
                                </article>

                                <article id="fs-unassigned" class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                    <div class="mb-2 flex items-start justify-between gap-3">
                                        <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:group-outline-rounded" class="size-4 text-amber-700" aria-hidden="true" />
                                            {{ t('FS_DASHBOARD_UNASSIGNED') }}
                                        </h2>
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">{{ dashboard?.stats.unassigned_visits ?? 0 }}</span>
                                    </div>
                                    <div v-if="loading">
                                        <Skeleton class="h-24 rounded-xl" />
                                    </div>
                                    <ul v-else-if="unassignedVisits.length" class="m-0 flex list-none flex-col p-0">
                                        <li v-for="visit in unassignedVisits" :key="visit.id" class="border-t border-list-border first:border-t-0">
                                            <button type="button" class="flex w-full min-w-0 cursor-pointer flex-col gap-0.5 rounded-lg px-1 py-1.5 text-left hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" @click="openWorkOrder(visit.work_order?.id, 'planning')">
                                                <span class="flex items-center justify-between gap-2">
                                                    <span class="truncate text-sm font-semibold text-list-text">{{ visit.work_order?.number }}</span>
                                                    <span class="shrink-0 text-xs font-semibold text-primary">{{ t('FS_DASHBOARD_VIEW_PLANNING') }}</span>
                                                </span>
                                                <span class="truncate text-xs text-list-text-muted">{{ visitStamp(visit) }} · {{ visit.service_site?.name || visit.customer?.name || t('FS_DASHBOARD_NO_PLACE') }}</span>
                                            </button>
                                        </li>
                                    </ul>
                                    <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_UNASSIGNED_EMPTY') }}</p>
                                </article>
                            </div>
                        </section>

                        <section v-else class="grid min-w-0 items-start gap-4 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)_minmax(15.5rem,0.72fr)]">
                            <article id="fs-today" class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                            {{ t('FS_DASHBOARD_TODAY') }}
                                        </h2>
                                        <p class="m-0 mt-1 text-xs text-list-text-muted">{{ todayLabel }}</p>
                                    </div>
                                    <button v-if="canOpenPlanning" type="button" class="shrink-0 cursor-pointer text-xs font-semibold text-primary" @click="router.push({ name: 'admin-planned-maintenances-overview' })">
                                        {{ t('FS_DASHBOARD_FULL_PLANNING') }}
                                    </button>
                                </div>
                                <div v-if="loading" class="flex flex-col gap-2">
                                    <Skeleton v-for="index in 3" :key="index" class="h-16 rounded-xl" />
                                </div>
                                <ol v-else-if="todayVisits.length" class="relative m-0 list-none p-0">
                                    <li v-for="(visit, index) in todayVisits" :key="visit.id" class="relative flex gap-3 pb-3 last:pb-0">
                                        <div class="flex w-12 shrink-0 flex-col items-end pt-2 text-right">
                                            <span class="text-xs font-semibold tabular-nums text-list-text">{{ amsterdamTime(visit.planned_start, locale) }}</span>
                                            <span class="text-[11px] tabular-nums text-list-text-muted">{{ amsterdamTime(visit.planned_end, locale) }}</span>
                                        </div>
                                        <div class="relative flex w-4 shrink-0 justify-center">
                                            <span v-if="index < todayVisits.length - 1" class="absolute top-4 bottom-[-0.75rem] w-px bg-list-border" aria-hidden="true" />
                                            <span class="relative z-[1] mt-2 size-2.5 rounded-full" :class="visitStatusTone(visit.status).dot" aria-hidden="true" />
                                        </div>
                                        <button
                                            type="button"
                                            class="min-w-0 flex-1 cursor-pointer rounded-xl border border-l-4 px-3 py-2.5 text-left"
                                            :class="visitStatusTone(visit.status).card"
                                            @click="openWorkOrder(visit.work_order?.id, 'planning')"
                                        >
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="m-0 truncate text-sm font-semibold text-list-text">{{ visit.work_order?.number }}</p>
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="visitStatusTone(visit.status).badge">{{ visitStatusLabel(visit.status) }}</span>
                                            </div>
                                            <p class="m-0 mt-0.5 truncate text-sm text-list-text">{{ visit.work_order?.title }}</p>
                                            <p class="m-0 mt-1 truncate text-xs text-list-text-muted">{{ placeLabel(visit.customer?.name, visit.service_site?.name) }}</p>
                                            <p class="m-0 mt-1 text-xs tabular-nums text-list-text-muted">{{ amsterdamTime(visit.planned_start, locale) }} – {{ amsterdamTime(visit.planned_end, locale) }}</p>
                                        </button>
                                    </li>
                                </ol>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-4 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_TODAY_EMPTY') }}</p>
                            </article>

                            <article id="fs-orders" class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-3 flex items-start justify-between gap-3">
                                    <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                        <Icon icon="material-symbols:assignment-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                        {{ t('FS_DASHBOARD_MY_ORDERS') }}
                                    </h2>
                                    <button type="button" class="shrink-0 cursor-pointer text-xs font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-overview' })">
                                        {{ t('FS_DASHBOARD_ALL_ORDERS') }}
                                    </button>
                                </div>
                                <div class="mb-3 flex flex-wrap gap-1.5">
                                    <button
                                        v-for="filter in orderFilters"
                                        :key="filter.id"
                                        type="button"
                                        class="inline-flex h-8 cursor-pointer items-center rounded-full px-2.5 text-xs font-semibold"
                                        :class="orderFilter === filter.id ? 'bg-primary-light text-primary' : 'bg-list-canvas text-list-text-muted hover:text-list-text'"
                                        @click="orderFilter = filter.id"
                                    >
                                        {{ filter.label }}
                                    </button>
                                </div>
                                <div v-if="loading" class="flex flex-col gap-2">
                                    <Skeleton v-for="index in 3" :key="index" class="h-16 rounded-xl" />
                                </div>
                                <ul v-else-if="filteredOrders.length" class="m-0 flex list-none flex-col gap-2 p-0">
                                    <li v-for="order in filteredOrders" :key="order.id">
                                        <button type="button" class="flex w-full cursor-pointer items-start gap-3 rounded-xl border border-list-border px-3 py-2.5 text-left hover:border-primary" @click="openWorkOrder(order.id)">
                                            <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                                                <Icon icon="material-symbols:handyman-outline-rounded" class="size-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-start justify-between gap-2">
                                                    <span class="truncate text-sm font-semibold text-list-text">{{ order.number }}</span>
                                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="orderStatusClass(order.status)">{{ t('GENERAL_' + order.status.toUpperCase()) }}</span>
                                                </span>
                                                <span class="mt-0.5 block truncate text-sm text-list-text">{{ order.title }}</span>
                                                <span class="mt-1 block truncate text-xs text-list-text-muted">{{ placeLabel(order.customer?.name, order.service_site?.name) }}</span>
                                            </span>
                                            <Icon icon="material-symbols:chevron-right-rounded" class="mt-2 size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                        </button>
                                    </li>
                                </ul>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-4 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_ORDERS_EMPTY') }}</p>
                            </article>

                            <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <h2 class="m-0 mb-3 flex items-center gap-2 text-sm font-semibold text-list-text">
                                    <Icon icon="material-symbols:bolt-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                    {{ t('FS_DASHBOARD_QUICK_ACTIONS') }}
                                </h2>
                                <div v-if="loading">
                                    <Skeleton class="h-40 rounded-xl" />
                                </div>
                                <template v-else-if="eligibleOrders.length">
                                    <label v-if="eligibleOrders.length > 1" class="mb-3 block">
                                        <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('FS_DASHBOARD_ACTION_ORDER') }}</span>
                                        <select v-model.number="selectedOrderId" class="h-10 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text">
                                            <option v-for="order in eligibleOrders" :key="order.id" :value="order.id">{{ order.number }} · {{ order.title }}</option>
                                        </select>
                                    </label>
                                    <div class="flex flex-col gap-2">
                                        <button
                                            v-for="action in quickActions"
                                            :key="action.id"
                                            type="button"
                                            class="inline-flex h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-3 text-sm font-semibold"
                                            :class="action.primary ? 'bg-primary text-on-brand' : 'border border-list-border bg-list-surface text-list-text hover:border-primary'"
                                            @click="action.run"
                                        >
                                            <Icon :icon="action.icon" class="size-4 shrink-0" aria-hidden="true" />
                                            {{ action.label }}
                                        </button>
                                    </div>
                                </template>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-4 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_ACTIONS_EMPTY') }}</p>
                            </article>
                        </section>

                        <section v-if="isGeneral" class="grid min-w-0 items-start gap-3.5 lg:grid-cols-2">
                            <article class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:group-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                            {{ t('FS_DASHBOARD_ASSIGNMENTS') }}
                                        </h2>
                                        <p class="m-0 mt-0.5 text-xs text-list-text-muted">{{ t('FS_DASHBOARD_ASSIGNMENTS_HINT') }}</p>
                                    </div>
                                    <button type="button" class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-xs font-semibold text-primary" @click="router.push({ name: canOpenPlanning ? 'admin-planned-maintenances-overview' : 'admin-work-orders-overview' })">
                                        {{ t('FS_DASHBOARD_VIEW_ALL_ASSIGNMENTS') }}
                                        <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                                <div v-if="loading">
                                    <Skeleton class="h-28 rounded-xl" />
                                </div>
                                <ul v-else-if="recentAssignments.length" class="m-0 flex list-none flex-col p-0">
                                    <li v-for="assignment in recentAssignments" :key="assignment.id" class="border-t border-list-border first:border-t-0">
                                        <button type="button" class="flex w-full min-w-0 cursor-pointer items-center gap-2.5 rounded-lg px-1 py-1.5 text-left hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" @click="openWorkOrder(assignment.work_order?.id, 'planning')">
                                            <span class="grid size-8 shrink-0 place-items-center rounded-full text-[11px] font-semibold" :class="initialsClass(assignment.employee?.name)" aria-hidden="true">
                                                {{ initials(assignment.employee?.name) }}
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-list-text">{{ assignment.employee?.name || t('FS_DASHBOARD_NO_EMPLOYEES') }}</span>
                                                <span class="mt-0.5 block truncate text-xs text-list-text-muted">
                                                    <span class="font-semibold text-list-text">{{ assignment.work_order?.number }}</span>
                                                    <template v-if="assignmentRole(assignment.role)"> · {{ assignmentRole(assignment.role) }}</template>
                                                </span>
                                            </span>
                                            <span class="shrink-0 text-right text-xs tabular-nums text-list-text-muted">
                                                <span class="block">{{ t('FS_DASHBOARD_ASSIGNED_AT') }}</span>
                                                <span class="mt-0.5 block">{{ assignmentStamp(assignment) }}</span>
                                            </span>
                                        </button>
                                    </li>
                                </ul>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_ASSIGNMENTS_EMPTY') }}</p>
                            </article>

                            <article class="min-w-0 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:monitoring-rounded" class="size-4 text-primary" aria-hidden="true" />
                                            {{ t('FS_DASHBOARD_ACTIVITY') }}
                                        </h2>
                                        <p class="m-0 mt-0.5 text-xs text-list-text-muted">{{ t('FS_DASHBOARD_ACTIVITY_HINT') }}</p>
                                    </div>
                                </div>
                                <div v-if="loading">
                                    <Skeleton class="h-28 rounded-xl" />
                                </div>
                                <ol v-else-if="generalActivity.length" class="relative m-0 list-none p-0">
                                    <li v-for="(event, index) in generalActivity" :key="event.id" class="relative flex gap-2.5 border-t border-list-border py-1.5 first:border-t-0 first:pt-0 last:pb-0">
                                        <span class="w-11 shrink-0 pt-1 text-xs tabular-nums text-list-text-muted">{{ formatWhen(event.created_at) }}</span>
                                        <div class="relative flex w-4 shrink-0 justify-center">
                                            <span v-if="index < generalActivity.length - 1" class="absolute top-6 bottom-[-0.4rem] w-px bg-list-border" aria-hidden="true" />
                                            <span class="relative z-[1] mt-0.5 grid size-6 place-items-center rounded-full" :class="activityTone(event.event)">
                                                <Icon :icon="activityIcon(event.event)" class="size-3.5" aria-hidden="true" />
                                            </span>
                                        </div>
                                        <button type="button" class="min-w-0 flex-1 cursor-pointer text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" @click="openWorkOrder(event.work_order_id, 'activity')">
                                            <span class="block text-sm font-semibold text-list-text">{{ activityLabel(event.event) }}</span>
                                            <span class="mt-0.5 block truncate text-xs text-list-text-muted">{{ event.work_order_number }}<template v-if="event.work_order_title"> · {{ event.work_order_title }}</template></span>
                                        </button>
                                    </li>
                                </ol>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_GENERAL_ACTIVITY_EMPTY') }}</p>
                            </article>
                        </section>

                        <section v-else class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
                            <article id="fs-tasks" class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-3 flex items-start justify-between gap-3">
                                    <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                        <Icon icon="material-symbols:checklist-rounded" class="size-4 text-primary" aria-hidden="true" />
                                        {{ t('FS_DASHBOARD_TASKS') }}
                                    </h2>
                                    <button v-if="taskDestination" type="button" class="shrink-0 cursor-pointer text-xs font-semibold text-primary" @click="openWorkOrder(taskDestination, 'tasks')">
                                        {{ t('FS_DASHBOARD_ALL_TASKS') }}
                                    </button>
                                </div>
                                <p class="m-0 mb-3 text-xs leading-5 text-list-text-muted">{{ t('FS_DASHBOARD_TASKS_HINT') }}</p>
                                <div v-if="loading">
                                    <Skeleton class="h-36 rounded-xl" />
                                </div>
                                <div v-else class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                    <div class="flex items-center gap-3">
                                        <svg class="size-20 shrink-0" viewBox="0 0 36 36" aria-hidden="true">
                                            <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-list-border" stroke-width="3.5" />
                                            <circle
                                                cx="18"
                                                cy="18"
                                                r="15.5"
                                                fill="none"
                                                class="stroke-emerald-500"
                                                stroke-width="3.5"
                                                stroke-linecap="round"
                                                :stroke-dasharray="`${taskProgress} 100`"
                                                transform="rotate(-90 18 18)"
                                            />
                                            <text x="18" y="19.5" text-anchor="middle" class="fill-list-text text-[7px] font-semibold">{{ dashboard?.tasks.total ?? 0 }}</text>
                                        </svg>
                                        <ul class="m-0 list-none p-0 text-xs text-list-text">
                                            <li class="flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-500" />{{ t('FS_DASHBOARD_TASKS_COMPLETED') }} {{ dashboard?.tasks.completed ?? 0 }}</li>
                                            <li class="mt-1 flex items-center gap-2"><span class="size-2 rounded-full bg-slate-300" />{{ t('FS_DASHBOARD_TASKS_OPEN') }} {{ dashboard?.tasks.open ?? 0 }}</li>
                                        </ul>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="m-0 mb-2 text-xs font-semibold text-list-text">{{ t('FS_DASHBOARD_NEXT_TASKS') }}</p>
                                        <ul v-if="nextTasks.length" class="m-0 flex list-none flex-col gap-2 p-0">
                                            <li v-for="task in nextTasks" :key="task.id" class="flex items-start gap-2">
                                                <input
                                                    :checked="false"
                                                    :disabled="!task.can_complete || completingId === task.id"
                                                    class="mt-1"
                                                    type="checkbox"
                                                    :aria-label="t('FS_DASHBOARD_COMPLETE_TASK')"
                                                    @change="completeTask(task)"
                                                />
                                                <button type="button" class="min-w-0 flex-1 cursor-pointer text-left" @click="openWorkOrder(task.work_order?.id, 'tasks')">
                                                    <span class="block truncate text-sm text-list-text">{{ task.title }}</span>
                                                    <span class="block truncate text-xs text-list-text-muted">{{ task.work_order?.number }}<template v-if="task.visit"> · {{ amsterdamTime(task.visit.planned_start, locale) }}</template></span>
                                                </button>
                                            </li>
                                        </ul>
                                        <p v-else class="m-0 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_TASKS_EMPTY') }}</p>
                                    </div>
                                </div>
                            </article>

                            <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-3 flex items-start justify-between gap-3">
                                    <h2 class="m-0 flex items-center gap-2 text-sm font-semibold text-list-text">
                                        <Icon icon="material-symbols:history-rounded" class="size-4 text-primary" aria-hidden="true" />
                                        {{ t('FS_DASHBOARD_ACTIVITY') }}
                                    </h2>
                                </div>
                                <div v-if="loading">
                                    <Skeleton class="h-36 rounded-xl" />
                                </div>
                                <ol v-else-if="activity.length" class="relative m-0 list-none p-0">
                                    <li v-for="(event, index) in activity" :key="event.id" class="relative flex gap-3 pb-3 last:pb-0">
                                        <div class="relative flex w-4 shrink-0 justify-center">
                                            <span v-if="index < activity.length - 1" class="absolute top-4 bottom-[-0.75rem] w-px bg-list-border" aria-hidden="true" />
                                            <span class="relative z-[1] mt-1 grid size-6 place-items-center rounded-full bg-primary-light text-primary">
                                                <Icon :icon="activityIcon(event.event)" class="size-3.5" aria-hidden="true" />
                                            </span>
                                        </div>
                                        <button type="button" class="min-w-0 flex-1 cursor-pointer text-left" @click="openWorkOrder(event.work_order_id, 'activity')">
                                            <span class="block text-xs tabular-nums text-list-text-muted">{{ formatWhen(event.created_at) }}</span>
                                            <span class="mt-0.5 block text-sm font-semibold text-list-text">{{ activityLabel(event.event) }}</span>
                                            <span class="block truncate text-xs text-list-text-muted">{{ event.work_order_number }}</span>
                                        </button>
                                    </li>
                                </ol>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-4 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_ACTIVITY_EMPTY') }}</p>
                            </article>

                            <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <h2 class="m-0 mb-3 flex items-center gap-2 text-sm font-semibold text-list-text">
                                    <Icon icon="material-symbols:notifications-outline-rounded" class="size-4 text-primary" aria-hidden="true" />
                                    {{ t('FS_DASHBOARD_ATTENTION') }}
                                </h2>
                                <div v-if="loading">
                                    <Skeleton class="h-36 rounded-xl" />
                                </div>
                                <ul v-else-if="attention.length" class="m-0 flex list-none flex-col gap-2 p-0">
                                    <li v-for="item in attention" :key="item.type + '-' + (item.visit_id || item.work_order_id)">
                                        <button type="button" class="flex w-full cursor-pointer items-start gap-2 rounded-xl border border-list-border px-3 py-2.5 text-left hover:border-primary" @click="openWorkOrder(item.work_order_id, item.type === 'open_tasks' ? 'tasks' : 'planning')">
                                            <Icon :icon="attentionIcon(item.type)" class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-list-text">{{ attentionTitle(item) }}</span>
                                                <span class="mt-0.5 block truncate text-xs text-list-text-muted">{{ item.work_order_number }} · {{ item.title }}</span>
                                            </span>
                                        </button>
                                    </li>
                                </ul>
                                <p v-else class="m-0 rounded-xl bg-list-canvas px-3 py-4 text-sm text-list-text-muted">{{ t('FS_DASHBOARD_ATTENTION_EMPTY') }}</p>
                            </article>
                        </section>
                    </template>
                </div>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref, watch } from 'vue';
    import { Icon } from '@iconify/vue';
    import { PageLayout } from '@freelance/vue-ui';
    import axios from 'axios';
    import { useI18n } from 'vue-i18n';
    import { useRouter } from 'vue-router';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import { amsterdamTime, formatCalendarDate } from '@/modules/field-service/amsterdamCalendar';
    import { visitStatusTone } from '@/modules/field-service/maintenanceCalendarStatus';
    import { useAuthStore } from '@/stores/auth';
    import http from '@/utils/http';

    defineOptions({ name: 'FieldServiceDashboardPage' });

    type NamedRef = { id: number; name: string };
    type SiteRef = { id: number | null; name: string | null; city: string | null };
    type EmployeeRef = { id: number; first_name: string; last_name: string; name: string };
    type DashboardVisit = {
        id: number;
        status: string;
        planned_start: string | null;
        planned_end: string | null;
        local_date?: string | null;
        unassigned?: boolean;
        employees?: EmployeeRef[];
        work_order: { id: number; number: string; title: string; status: string } | null;
        customer: NamedRef | null;
        service_site: SiteRef | null;
    };
    type DashboardOrder = {
        id: number;
        number: string;
        title: string;
        status: string;
        closed: boolean;
        customer: NamedRef | null;
        service_site: SiteRef | null;
    };
    type DashboardTask = {
        id: number;
        title: string;
        status: string;
        can_complete: boolean;
        work_order: { id: number; number: string; title: string; status: string; closed: boolean } | null;
        visit: { id: number; planned_start: string | null; status: string } | null;
    };
    type DashboardActivity = {
        id: number;
        event: string;
        work_order_id: number;
        work_order_number: string | null;
        work_order_title?: string | null;
        actor?: string | null;
        created_at: string | null;
    };
    type DashboardAttention = {
        type: string;
        count: number;
        work_order_id: number | null;
        work_order_number: string | null;
        title: string | null;
        visit_id: number | null;
        planned_start: string | null;
    };
    type DashboardAssignment = {
        id: number;
        role: string | null;
        assigned_at: string | null;
        employee: EmployeeRef | null;
        visit: { id: number; status: string; planned_start: string | null; local_date: string | null } | null;
        work_order: { id: number; number: string; title: string } | null;
    };
    type DashboardPayload = {
        local_date: string;
        mode: 'personal' | 'general';
        missing_employee: boolean;
        limited_access: boolean;
        display_name: string;
        capabilities: {
            view_work_orders: boolean;
            manage_tasks: boolean;
            manage_findings: boolean;
            update_work_orders: boolean;
            view_planned_maintenances: boolean;
            create_work_orders: boolean;
            view_service_requests: boolean;
            manage_visits: boolean;
            assign_employees: boolean;
        };
        stats: {
            visits_today: number;
            open_tasks: number;
            active_work_orders: number;
            completed_visits_this_week: number;
            open_work_orders: number;
            upcoming_visits: number;
            unassigned_visits: number;
        };
        today_visits: DashboardVisit[];
        upcoming_visits: DashboardVisit[];
        unassigned_visits: DashboardVisit[];
        work_orders: DashboardOrder[];
        work_order_counts: { active: number; planned: number; in_progress: number };
        tasks: { total: number; completed: number; open: number; next: DashboardTask[] };
        recent_assignments: DashboardAssignment[];
        activity: DashboardActivity[];
        attention: DashboardAttention[];
    };

    const { t, te, locale } = useI18n();
    const router = useRouter();
    const auth = useAuthStore();
    const loading = ref(true);
    const error = ref(false);
    const limitedAccess = ref(false);
    const dashboard = ref<DashboardPayload | null>(null);
    const orderFilter = ref<'active' | 'planned' | 'in_progress'>('active');
    const selectedOrderId = ref<number | null>(null);
    const completingId = ref<number | null>(null);

    const isGeneral = computed(() => dashboard.value?.mode === 'general' || (!dashboard.value && loading.value && !auth.user?.employee_id));
    const pageLabel = computed(() => (isGeneral.value ? t('FS_DASHBOARD_GENERAL_TITLE') : t('FS_DASHBOARD_TITLE')));
    const intro = computed(() => (isGeneral.value ? t('FS_DASHBOARD_GENERAL_INTRO') : t('FS_DASHBOARD_INTRO')));
    const greeting = computed(() => {
        const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Amsterdam', hour: 'numeric', hour12: false }).format(new Date()));
        const name = dashboard.value?.display_name || auth.user?.name?.split(' ')[0] || '';
        const key = hour < 12 ? 'FS_DASHBOARD_GREETING_MORNING' : hour < 18 ? 'FS_DASHBOARD_GREETING_AFTERNOON' : 'FS_DASHBOARD_GREETING_EVENING';
        return t(key, { name });
    });
    const todayLabel = computed(() => {
        const date = dashboard.value?.local_date;
        if (!date) return '';
        return formatCalendarDate(date, locale.value, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    });
    const todayVisits = computed(() => dashboard.value?.today_visits ?? []);
    const upcomingVisits = computed(() => (dashboard.value?.upcoming_visits ?? []).slice(0, 3));
    const upcomingVisitGroups = computed(() => {
        const groups: { date: string; visits: DashboardVisit[] }[] = [];
        for (const visit of upcomingVisits.value) {
            const date = visit.local_date || '';
            const last = groups[groups.length - 1];
            if (last && last.date === date) last.visits.push(visit);
            else groups.push({ date, visits: [visit] });
        }
        return groups;
    });
    const unassignedVisits = computed(() => (dashboard.value?.unassigned_visits ?? []).slice(0, 3));
    const nextTasks = computed(() => dashboard.value?.tasks.next ?? []);
    const activity = computed(() => dashboard.value?.activity ?? []);
    const generalActivity = computed(() => activity.value.slice(0, 4));
    const attention = computed(() => dashboard.value?.attention ?? []);
    const recentAssignments = computed(() => (dashboard.value?.recent_assignments ?? []).slice(0, 4));
    const canOpenPlanning = computed(() => auth.canViewEntity('planned_maintenances'));
    const eligibleOrders = computed(() => (dashboard.value?.work_orders ?? []).filter((order) => !order.closed));
    const filteredOrders = computed(() => {
        const orders = dashboard.value?.work_orders ?? [];
        if (orderFilter.value === 'planned') return orders.filter((order) => order.status === 'planned');
        if (orderFilter.value === 'in_progress') return orders.filter((order) => order.status === 'in_progress');
        return orders;
    });
    const visibleGeneralOrders = computed(() => filteredOrders.value.slice(0, 4));
    const orderFilters = computed(() => [
        { id: 'active' as const, label: `${t('FS_DASHBOARD_FILTER_ACTIVE')} (${dashboard.value?.work_order_counts.active ?? 0})` },
        { id: 'planned' as const, label: `${t('GENERAL_PLANNED')} (${dashboard.value?.work_order_counts.planned ?? 0})` },
        { id: 'in_progress' as const, label: `${t('GENERAL_IN_PROGRESS')} (${dashboard.value?.work_order_counts.in_progress ?? 0})` },
    ]);
    const generalOrderFilters = computed(() => [
        { id: 'active' as const, label: `${t('FS_DASHBOARD_FILTER_ALL_ACTIVE')} (${dashboard.value?.work_order_counts.active ?? 0})` },
        { id: 'planned' as const, label: `${t('GENERAL_PLANNED')} (${dashboard.value?.work_order_counts.planned ?? 0})` },
        { id: 'in_progress' as const, label: `${t('GENERAL_IN_PROGRESS')} (${dashboard.value?.work_order_counts.in_progress ?? 0})` },
    ]);
    const taskProgress = computed(() => {
        const total = dashboard.value?.tasks.total ?? 0;
        if (!total) return 0;
        return Math.round(((dashboard.value?.tasks.completed ?? 0) / total) * 100);
    });
    const taskDestination = computed(() => nextTasks.value[0]?.work_order?.id ?? eligibleOrders.value[0]?.id ?? null);
    const kpiCards = computed(() => {
        if (isGeneral.value) {
            return [
                {
                    id: 'open-orders',
                    value: dashboard.value?.stats.open_work_orders ?? 0,
                    label: t('FS_DASHBOARD_KPI_OPEN_ORDERS'),
                    icon: 'material-symbols:layers-outline-rounded',
                    iconClass: 'bg-white text-sky-800 shadow-[inset_0_0_0_1px_rgba(14,116,144,0.08)]',
                    cardClass: 'border-sky-100 bg-sky-50',
                    go: () => router.push({ name: 'admin-work-orders-overview' }),
                },
                {
                    id: 'upcoming',
                    value: dashboard.value?.stats.upcoming_visits ?? 0,
                    label: t('FS_DASHBOARD_KPI_UPCOMING'),
                    icon: 'material-symbols:calendar-month-outline-rounded',
                    iconClass: 'bg-white text-violet-700 shadow-[inset_0_0_0_1px_rgba(109,40,217,0.08)]',
                    cardClass: 'border-violet-100 bg-violet-50',
                    go: () => (canOpenPlanning.value ? router.push({ name: 'admin-planned-maintenances-overview' }) : document.getElementById('fs-upcoming')?.scrollIntoView({ behavior: 'smooth', block: 'start' })),
                },
                {
                    id: 'unassigned',
                    value: dashboard.value?.stats.unassigned_visits ?? 0,
                    label: t('FS_DASHBOARD_KPI_UNASSIGNED'),
                    icon: 'material-symbols:group-outline-rounded',
                    iconClass: 'bg-white text-amber-700 shadow-[inset_0_0_0_1px_rgba(180,83,9,0.08)]',
                    cardClass: 'border-amber-100 bg-amber-50',
                    go: () => document.getElementById('fs-unassigned')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
                },
                {
                    id: 'completed',
                    value: dashboard.value?.stats.completed_visits_this_week ?? 0,
                    label: t('FS_DASHBOARD_KPI_COMPLETED_WEEK'),
                    icon: 'material-symbols:check-circle-outline-rounded',
                    iconClass: 'bg-white text-emerald-700 shadow-[inset_0_0_0_1px_rgba(4,120,87,0.08)]',
                    cardClass: 'border-emerald-100 bg-emerald-50',
                    go: () => router.push({ name: 'admin-work-orders-overview' }),
                },
            ];
        }

        return [
            {
                id: 'visits',
                value: dashboard.value?.stats.visits_today ?? 0,
                label: t('FS_DASHBOARD_KPI_VISITS'),
                icon: 'material-symbols:calendar-month-outline-rounded',
                iconClass: 'bg-white text-sky-800 shadow-[inset_0_0_0_1px_rgba(14,116,144,0.08)]',
                cardClass: 'border-sky-100 bg-sky-50',
                go: () => document.getElementById('fs-today')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
            },
            {
                id: 'tasks',
                value: dashboard.value?.stats.open_tasks ?? 0,
                label: t('FS_DASHBOARD_KPI_TASKS'),
                icon: 'material-symbols:checklist-rounded',
                iconClass: 'bg-white text-violet-700 shadow-[inset_0_0_0_1px_rgba(109,40,217,0.08)]',
                cardClass: 'border-violet-100 bg-violet-50',
                go: () => document.getElementById('fs-tasks')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
            },
            {
                id: 'orders',
                value: dashboard.value?.stats.active_work_orders ?? 0,
                label: t('FS_DASHBOARD_KPI_ORDERS'),
                icon: 'material-symbols:handyman-outline-rounded',
                iconClass: 'bg-white text-amber-700 shadow-[inset_0_0_0_1px_rgba(180,83,9,0.08)]',
                cardClass: 'border-amber-100 bg-amber-50',
                go: () => document.getElementById('fs-orders')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
            },
            {
                id: 'completed',
                value: dashboard.value?.stats.completed_visits_this_week ?? 0,
                label: t('FS_DASHBOARD_KPI_COMPLETED'),
                icon: 'material-symbols:check-circle-outline-rounded',
                iconClass: 'bg-white text-emerald-700 shadow-[inset_0_0_0_1px_rgba(4,120,87,0.08)]',
                cardClass: 'border-emerald-100 bg-emerald-50',
                go: () => document.getElementById('fs-today')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
            },
        ];
    });
    const quickActions = computed(() => {
        const actions: { id: string; label: string; icon: string; primary?: boolean; run: () => void }[] = [];
        const orderId = selectedOrderId.value;
        if (!orderId) return actions;
        if (dashboard.value?.capabilities.manage_findings) {
            actions.push({ id: 'finding', label: t('FS_DASHBOARD_ACTION_FINDING'), icon: 'material-symbols:add-rounded', primary: true, run: () => openWorkOrder(orderId, 'findings') });
        }
        if (dashboard.value?.capabilities.manage_tasks) {
            actions.push({ id: 'task', label: t('FS_DASHBOARD_ACTION_TASK'), icon: 'material-symbols:task-alt-rounded', run: () => openWorkOrder(orderId, 'tasks') });
        }
        if (dashboard.value?.capabilities.update_work_orders) {
            actions.push({ id: 'photo', label: t('FS_DASHBOARD_ACTION_PHOTO'), icon: 'material-symbols:photo-camera-outline-rounded', run: () => openWorkOrder(orderId, 'attachments') });
        }
        actions.push({ id: 'report', label: t('FS_DASHBOARD_ACTION_REPORT'), icon: 'material-symbols:description-outline-rounded', run: () => openWorkOrder(orderId, 'report') });
        return actions;
    });
    const generalQuickActions = computed(() => {
        const actions: { id: string; label: string; icon: string; primary?: boolean; run: () => void }[] = [];
        if (dashboard.value?.capabilities.create_work_orders) {
            actions.push({ id: 'create', label: t('FS_DASHBOARD_ACTION_CREATE_ORDER'), icon: 'material-symbols:add-rounded', primary: true, run: () => router.push({ name: 'admin-work-orders-overview' }) });
        }
        if (dashboard.value?.capabilities.view_planned_maintenances || canOpenPlanning.value) {
            actions.push({ id: 'planning', label: t('FS_DASHBOARD_ACTION_PLANNING'), icon: 'material-symbols:calendar-month-outline-rounded', run: () => router.push({ name: 'admin-planned-maintenances-overview' }) });
        }
        if (dashboard.value?.capabilities.view_service_requests || auth.canViewEntity('service_requests')) {
            actions.push({ id: 'requests', label: t('FS_DASHBOARD_ACTION_REQUESTS'), icon: 'material-symbols:description-outline-rounded', run: () => router.push({ name: 'admin-service-requests-overview' }) });
        }
        if (dashboard.value?.capabilities.view_work_orders) {
            actions.push({ id: 'orders', label: t('FS_DASHBOARD_ACTION_ORDERS'), icon: 'material-symbols:assignment-outline-rounded', run: () => router.push({ name: 'admin-work-orders-overview' }) });
        }
        return actions;
    });

    watch(eligibleOrders, (orders) => {
        if (!orders.some((order) => order.id === selectedOrderId.value)) {
            selectedOrderId.value = orders[0]?.id ?? null;
        }
    }, { immediate: true });

    function placeLabel(customer?: string | null, site?: string | null): string {
        return [site, customer].filter(Boolean).join(' · ') || t('FS_DASHBOARD_NO_PLACE');
    }

    function visitStatusLabel(status: string): string {
        return t(`WO_VISIT_${status.toUpperCase()}`);
    }

    function visitWeekday(visit: DashboardVisit): string {
        return visit.local_date ? formatCalendarDate(visit.local_date, locale.value, { weekday: 'short' }).replace('.', '').toLocaleUpperCase(locale.value) : '';
    }

    function visitDayMonth(visit: DashboardVisit): string {
        return visit.local_date ? formatCalendarDate(visit.local_date, locale.value, { day: 'numeric', month: 'short' }).replace('.', '').toLocaleUpperCase(locale.value) : '';
    }

    function visitTimeRange(visit: DashboardVisit): string {
        return [amsterdamTime(visit.planned_start, locale.value), amsterdamTime(visit.planned_end, locale.value)].filter(Boolean).join(' – ');
    }

    function visitStamp(visit: DashboardVisit): string {
        const date = visit.local_date ? formatCalendarDate(visit.local_date, locale.value, { day: 'numeric', month: 'short' }) : '';
        return [date, visitTimeRange(visit)].filter(Boolean).join(' · ');
    }

    function initials(name?: string | null): string {
        const parts = (name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '—';
        return parts.slice(0, 2).map((part) => part[0]?.toUpperCase() ?? '').join('');
    }

    function initialsClass(name?: string | null): string {
        const tones = ['bg-sky-100 text-sky-800', 'bg-violet-100 text-violet-800', 'bg-amber-100 text-amber-800', 'bg-emerald-100 text-emerald-800'];
        const seed = (name || '').split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
        return tones[seed % tones.length];
    }

    function assignmentRole(role?: string | null): string {
        if (!role) return '';
        const key = `WO_ROLE_${role.toUpperCase()}`;
        return te(key) ? t(key) : role;
    }

    function assignmentStamp(assignment: DashboardAssignment): string {
        return formatWhen(assignment.assigned_at, true);
    }

    function orderStatusClass(status: string): string {
        if (status === 'in_progress') return 'bg-violet-100 text-violet-800';
        if (status === 'planned') return 'bg-sky-100 text-sky-800';
        if (status === 'on_hold') return 'bg-amber-100 text-amber-800';
        if (status === 'draft') return 'bg-slate-100 text-slate-700';
        return 'bg-list-canvas text-list-text-muted';
    }

    function activityLabel(event: string): string {
        const key = `WO_EVENT_${event.toUpperCase()}`;
        return te(key) ? t(key) : event;
    }

    function activityIcon(event: string): string {
        if (event.includes('task')) return 'material-symbols:task-alt-rounded';
        if (event.includes('visit')) return 'material-symbols:play-arrow-rounded';
        if (event.includes('finding')) return 'material-symbols:search-rounded';
        if (event.includes('attachment')) return 'material-symbols:attach-file-rounded';
        if (event.includes('assign')) return 'material-symbols:group-outline-rounded';
        return 'material-symbols:assignment-outline-rounded';
    }

    function activityTone(event: string): string {
        if (event.includes('task') || event.includes('completed')) return 'bg-emerald-50 text-emerald-700';
        if (event.includes('visit')) return 'bg-violet-50 text-violet-700';
        if (event.includes('assign')) return 'bg-sky-50 text-sky-700';
        return 'bg-primary-light text-primary';
    }

    function attentionIcon(type: string): string {
        if (type === 'open_tasks') return 'material-symbols:checklist-rounded';
        if (type === 'visit_in_progress') return 'material-symbols:play-circle-outline-rounded';
        return 'material-symbols:schedule-outline-rounded';
    }

    function attentionTitle(item: DashboardAttention): string {
        if (item.type === 'open_tasks') return t('FS_DASHBOARD_ATTENTION_TASKS', { count: item.count });
        if (item.type === 'visit_in_progress') return t('FS_DASHBOARD_ATTENTION_PROGRESS');
        if (item.type === 'visit_today') return t('FS_DASHBOARD_ATTENTION_TODAY', { time: amsterdamTime(item.planned_start, locale.value) });
        return t('FS_DASHBOARD_ATTENTION_UPCOMING', { time: amsterdamTime(item.planned_start, locale.value) });
    }

    function formatWhen(value: string | null, withDate = false): string {
        if (!value) return '';
        return new Intl.DateTimeFormat(locale.value, {
            timeZone: 'Europe/Amsterdam',
            ...(withDate ? { day: 'numeric', month: 'short', year: 'numeric' } : {}),
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        }).format(new Date(value));
    }

    function openWorkOrder(id: number | null | undefined, tab?: string): void {
        if (!id) return;
        void router.push({ name: 'admin-work-orders-detail', params: { id: String(id) }, query: tab ? { tab } : undefined });
    }

    async function completeTask(task: DashboardTask): Promise<void> {
        if (!task.can_complete || !task.work_order?.id) return;
        completingId.value = task.id;
        try {
            await http.post(`work-orders/${task.work_order.id}/tasks/${task.id}/complete`);
            await load();
        } catch {
            error.value = true;
        } finally {
            completingId.value = null;
        }
    }

    async function load(): Promise<void> {
        loading.value = true;
        error.value = false;
        limitedAccess.value = false;
        try {
            const response = await http.get<{ data: DashboardPayload }>('field-service/dashboard');
            dashboard.value = response.data.data;
            limitedAccess.value = Boolean(response.data.data.limited_access);
        } catch (caught) {
            if (axios.isAxiosError(caught) && caught.response?.status === 403) {
                limitedAccess.value = true;
            } else {
                error.value = true;
            }
        } finally {
            loading.value = false;
        }
    }

    void load();
    onMounted(() => {
        if (!dashboard.value && !error.value && !limitedAccess.value) void load();
    });
</script>
