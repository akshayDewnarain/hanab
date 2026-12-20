<template>
    <PageLayout :label="t('MAINTENANCE_CALENDAR_TITLE')">
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto pt-4 xl:overflow-hidden">
            <div class="flex w-full flex-col gap-4 xl:min-h-0 xl:flex-1">
                <header class="relative isolate shrink-0 overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
                    <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                        <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                    </svg>
                    <div class="relative z-[1] flex min-w-0 items-start gap-3.5">
                        <div class="grid size-14 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                            <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-7" />
                        </div>
                        <div class="min-w-0">
                            <h1 class="m-0 text-xl leading-tight font-semibold tracking-tight text-list-text">{{ t('MAINTENANCE_CALENDAR_TITLE') }}</h1>
                            <p class="mt-1 max-w-3xl text-sm leading-5 text-list-text">{{ t('MAINTENANCE_CALENDAR_SUBTITLE') }}</p>
                        </div>
                    </div>
                </header>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 text-sm font-semibold"
                        :class="tab.id === 'calendar' ? 'bg-primary-light text-primary' : 'text-list-text-muted hover:bg-list-surface hover:text-list-text'"
                        @click="tab.id === 'list' ? emit('show-list') : undefined"
                    >
                        <Icon :icon="tab.id === 'calendar' ? 'material-symbols:calendar-month-outline-rounded' : 'material-symbols:format-list-bulleted-rounded'" class="size-4" aria-hidden="true" />
                        {{ t(tab.label) }}
                    </button>
                </div>

                <Teleport to="body" :disabled="!expanded">
                    <div
                        v-if="expanded"
                        class="fixed inset-0 z-50 bg-slate-900/45"
                        @click="collapseCalendar"
                    ></div>
                    <div
                        class="flex min-h-0 flex-col gap-4"
                        :class="expanded ? 'fixed inset-3 z-50 overflow-y-auto rounded-2xl border border-list-border bg-list-canvas p-3 shadow-2xl md:inset-5 md:p-4 xl:overflow-hidden' : 'xl:min-h-0 xl:flex-1'"
                        :role="expanded ? 'dialog' : undefined"
                        :aria-modal="expanded ? 'true' : undefined"
                        :aria-label="expanded ? t('MAINTENANCE_CALENDAR_EXPANDED') : undefined"
                    >
                        <UiStickySurface v-slot="{ scrolled }" offset="0px" class="shrink-0">
                            <section
                                class="rounded-xl border border-list-border bg-list-surface px-3 py-3 shadow-sm sm:px-4"
                                :style="scrolled ? frostStyle : undefined"
                            >
                                <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                                    <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2 xl:grid-cols-4">
                                        <label class="maintenance-filter flex min-w-0 items-center gap-2 rounded-xl border border-list-border bg-list-surface px-3 py-1.5">
                                            <Icon icon="material-symbols:apartment-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-medium text-list-text-muted">{{ t('GENERAL_CUSTOMER') }}</span>
                                                <ChoiceDropdown v-model="customerId" class="w-full" :full-width="true" size="sm" :options="customerOptions" :aria-label="t('GENERAL_CUSTOMER')" :placeholder="t('MAINTENANCE_CALENDAR_ALL_CUSTOMERS')" />
                                            </span>
                                        </label>
                                        <label class="maintenance-filter flex min-w-0 items-center gap-2 rounded-xl border border-list-border bg-list-surface px-3 py-1.5">
                                            <Icon icon="material-symbols:location-on-outline-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</span>
                                                <ChoiceDropdown v-model="siteId" class="w-full" :full-width="true" size="sm" :options="siteOptions" :aria-label="t('SERVICE_SITE')" :placeholder="t('MAINTENANCE_CALENDAR_ALL_SITES')" />
                                            </span>
                                        </label>
                                        <label class="maintenance-filter flex min-w-0 items-center gap-2 rounded-xl border border-list-border bg-list-surface px-3 py-1.5">
                                            <Icon icon="material-symbols:group-outline-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-medium text-list-text-muted">{{ t('GENERAL_EMPLOYEE') }}</span>
                                                <ChoiceDropdown v-model="employeeId" class="w-full" :full-width="true" size="sm" :options="employeeOptions" :aria-label="t('GENERAL_EMPLOYEE')" :placeholder="t('MAINTENANCE_CALENDAR_ALL_EMPLOYEES')" />
                                            </span>
                                        </label>
                                        <label class="maintenance-filter flex min-w-0 items-center gap-2 rounded-xl border border-list-border bg-list-surface px-3 py-1.5">
                                            <Icon icon="material-symbols:layers-outline-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-medium text-list-text-muted">{{ t('GENERAL_STATUS') }}</span>
                                                <ChoiceDropdown v-model="status" class="w-full" :full-width="true" size="sm" :options="statusOptions" :aria-label="t('GENERAL_STATUS')" :placeholder="t('MAINTENANCE_CALENDAR_ALL_STATUSES')" />
                                            </span>
                                        </label>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-list-border px-3 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:filter-alt-outline-rounded" class="size-4" aria-hidden="true" />
                                            {{ t('MAINTENANCE_CALENDAR_FILTERS') }} ({{ activeFilterCount }})
                                        </span>
                                        <button
                                            type="button"
                                            class="inline-flex size-10 cursor-pointer items-center justify-center rounded-lg border border-list-border text-list-text"
                                            :aria-label="t('GENERAL_RESET')"
                                            @click="resetFilters"
                                        >
                                            <Icon icon="material-symbols:restart-alt-rounded" class="size-5" aria-hidden="true" />
                                        </button>
                                        <button
                                            v-if="canCreate"
                                            type="button"
                                            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand shadow-sm"
                                            @click="emit('create')"
                                        >
                                            <Icon icon="material-symbols:add-rounded" class="size-4" aria-hidden="true" />
                                            {{ t('PLANNED_MAINTENANCE_NEW') }}
                                        </button>
                                    </div>
                                </div>
                            </section>
                        </UiStickySurface>

                        <p v-if="loadError" class="m-0 shrink-0 text-sm font-medium text-error" role="alert">{{ loadError }}</p>

                        <div
                            class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]"
                            :class="expanded ? 'min-h-0 flex-1' : 'xl:min-h-0 xl:flex-1'"
                        >
                            <section
                                class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-list-border bg-list-surface shadow-sm"
                                :class="expanded ? 'min-h-[22rem] flex-1 xl:min-h-0' : 'min-h-[28rem] xl:min-h-0 xl:flex-1'"
                            >
                                <div class="flex shrink-0 flex-col gap-3 border-b border-list-border px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <SegmentedControl v-model="viewMode" :label="t('MAINTENANCE_CALENDAR_VIEW')" :options="viewOptions" />
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border bg-list-surface text-list-text" :aria-label="t('MAINTENANCE_CALENDAR_PREVIOUS')" @click="shiftPeriod(-1)">
                                                <Icon icon="material-symbols:chevron-left-rounded" class="size-5" />
                                            </button>
                                            <p class="m-0 inline-flex h-9 items-center gap-1.5 rounded-lg border border-list-border px-3 text-sm font-semibold text-list-text">
                                                <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-4 text-list-text-muted" aria-hidden="true" />
                                                {{ periodLabel }}
                                            </p>
                                            <button type="button" class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border bg-list-surface text-list-text" :aria-label="t('MAINTENANCE_CALENDAR_NEXT')" @click="shiftPeriod(1)">
                                                <Icon icon="material-symbols:chevron-right-rounded" class="size-5" />
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-list-border bg-list-surface px-3 text-sm font-semibold text-list-text" @click="goToday">
                                            {{ t('MAINTENANCE_CALENDAR_TODAY') }}
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border text-list-text"
                                            :aria-label="expanded ? t('MAINTENANCE_CALENDAR_COLLAPSE') : t('MAINTENANCE_CALENDAR_EXPAND')"
                                            @click="expanded ? collapseCalendar() : expandCalendar()"
                                        >
                                            <Icon :icon="expanded ? 'material-symbols:close-fullscreen-rounded' : 'material-symbols:open-in-full-rounded'" class="size-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>

                                <div v-if="loading" class="px-4 py-10 text-sm text-list-text-muted">{{ t('GENERAL_LOADING') }}</div>

                                <div
                                    v-else-if="compactAgenda"
                                    class="flex flex-col gap-4 overflow-y-auto p-4"
                                    :class="expanded ? 'min-h-0 flex-1' : 'xl:min-h-0 xl:flex-1'"
                                >
                                    <article v-for="day in agendaDays" :key="day" class="flex flex-col gap-2">
                                        <h2 class="m-0 text-sm font-semibold text-list-text">{{ formatDayHeading(day) }}</h2>
                                        <p v-if="!visitsOn(day).length" class="m-0 text-sm text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_EMPTY_DAY') }}</p>
                                        <button
                                            v-for="visit in visitsOn(day)"
                                            :key="visit.id"
                                            type="button"
                                            class="w-full cursor-pointer rounded-lg border border-transparent border-l-4 px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                            :class="visitStatusTone(visit.status).card"
                                            :title="eventLabel(visit)"
                                            @click="openVisit(visit)"
                                        >
                                            <span class="flex items-center gap-1.5 text-sm font-semibold text-list-text">
                                                <Icon icon="material-symbols:build-outline-rounded" class="size-3.5 shrink-0" aria-hidden="true" />
                                                {{ visit.work_order?.number }}
                                            </span>
                                            <span class="mt-0.5 block truncate text-xs text-list-text">{{ visit.service_site?.name || visit.title }}</span>
                                            <span class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-list-text-muted">
                                                <span class="inline-flex items-center gap-1">
                                                    <Icon icon="material-symbols:schedule-outline-rounded" class="size-3.5" aria-hidden="true" />
                                                    {{ timeRange(visit) }}
                                                </span>
                                                <span class="rounded-full px-1.5 py-0.5 font-semibold" :class="visitStatusTone(visit.status).badge">{{ statusLabel(visit.status) }}</span>
                                            </span>
                                        </button>
                                    </article>
                                </div>

                                <div
                                    v-else-if="viewMode === 'month'"
                                    class="overflow-auto p-3"
                                    :class="expanded ? 'min-h-0 flex-1' : 'xl:min-h-0 xl:flex-1'"
                                >
                                    <div class="grid h-full min-h-[32rem] min-w-[40rem] grid-cols-7 grid-rows-[auto_repeat(6,minmax(0,1fr))] gap-px overflow-hidden rounded-lg border border-list-border bg-list-border">
                                        <div
                                            v-for="(label, index) in weekdayLabels"
                                            :key="label"
                                            class="px-2 py-2 text-center text-xs font-semibold text-list-text-muted"
                                            :class="index >= 5 ? 'bg-slate-50' : 'bg-list-canvas'"
                                        >
                                            {{ label }}
                                        </div>
                                        <button
                                            v-for="cell in monthCells"
                                            :key="cell.date"
                                            type="button"
                                            class="min-h-24 cursor-pointer p-2 text-left"
                                            :class="[
                                                cell.inMonth ? 'bg-list-surface' : 'bg-slate-50 opacity-60',
                                                cell.date === today ? 'bg-sky-50' : '',
                                                isWeekend(cell.date) && cell.inMonth ? 'bg-slate-50/80' : '',
                                            ]"
                                            @click="openDay(cell.date)"
                                        >
                                            <span class="text-xs font-semibold" :class="cell.date === today ? 'text-primary' : 'text-list-text'">{{ cell.dayNumber }}</span>
                                            <span class="mt-1 block text-xs text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_VISIT_COUNT', visitsOn(cell.date).length) }}</span>
                                            <span
                                                v-for="visit in visitsOn(cell.date).slice(0, 2)"
                                                :key="visit.id"
                                                class="mt-1 block truncate rounded border-l-4 px-1 py-0.5 text-[11px] font-medium text-list-text"
                                                :class="visitStatusTone(visit.status).card"
                                            >
                                                {{ visit.work_order?.number }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div
                                    v-else
                                    class="relative min-h-0"
                                    :class="expanded ? 'flex-1' : 'xl:flex-1'"
                                >
                                    <div
                                        ref="weekScroller"
                                        class="maintenance-week-scroll h-full overflow-auto"
                                        @scroll="onWeekScroll"
                                    >
                                        <div
                                            class="maintenance-week-grid"
                                            :class="viewMode === 'day' ? 'maintenance-week-grid--day' : ''"
                                        >
                                            <div class="maintenance-week-employee maintenance-week-head">
                                                {{ t('MAINTENANCE_CALENDAR_EMPLOYEE_COUNT', { count: employeeRowCount }) }}
                                            </div>
                                            <div
                                                v-for="day in visibleDays"
                                                :key="`head-${day}`"
                                                class="maintenance-week-head px-2 py-2 text-center"
                                                :class="dayHeadClass(day)"
                                            >
                                                <span class="block text-[11px] font-medium text-list-text-muted">{{ formatWeekday(day) }}</span>
                                                <span class="mt-0.5 block text-sm font-semibold" :class="day === today ? 'text-primary' : 'text-list-text'">{{ formatDayNumber(day) }}</span>
                                            </div>

                                            <template v-if="!rows.length">
                                                <div class="maintenance-week-empty col-span-full px-4 py-10 text-sm text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_EMPTY') }}</div>
                                            </template>

                                            <template v-for="row in rows" :key="row.key">
                                                <div class="maintenance-week-employee" :class="row.key === 'unassigned' ? 'maintenance-week-employee--unassigned' : ''">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-full text-xs font-semibold"
                                                            :class="row.key === 'unassigned' ? 'bg-slate-200 text-slate-600' : 'bg-primary-light text-primary'"
                                                        >
                                                            <Icon v-if="row.key === 'unassigned'" icon="material-symbols:group-outline-rounded" class="size-4" aria-hidden="true" />
                                                            <img v-else-if="row.image" :src="row.image" alt="" class="size-full object-cover" />
                                                            <span v-else>{{ row.initials }}</span>
                                                        </span>
                                                        <span class="min-w-0">
                                                            <span class="block truncate text-sm font-semibold text-list-text">{{ row.name }}</span>
                                                            <span v-if="row.role" class="block truncate text-xs text-list-text-muted">{{ row.role }}</span>
                                                            <span v-else-if="row.key === 'unassigned'" class="block truncate text-xs text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_UNASSIGNED_COUNT', { count: unassignedVisitCount }) }}</span>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div
                                                    v-for="day in visibleDays"
                                                    :key="`${row.key}-${day}`"
                                                    class="maintenance-week-cell"
                                                    :class="dayCellClass(day)"
                                                >
                                                    <button
                                                        v-for="visit in visitsFor(row, day)"
                                                        :key="`${row.key}-${visit.id}`"
                                                        type="button"
                                                        class="w-full cursor-pointer rounded-lg border border-transparent border-l-4 px-2 py-1.5 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                                        :class="visitStatusTone(visit.status).card"
                                                        :title="eventLabel(visit)"
                                                        :aria-label="eventLabel(visit)"
                                                        @click="openVisit(visit)"
                                                    >
                                                        <span class="flex items-center gap-1 truncate text-xs font-semibold text-list-text">
                                                            <Icon icon="material-symbols:build-outline-rounded" class="size-3.5 shrink-0" aria-hidden="true" />
                                                            {{ visit.work_order?.number }}
                                                        </span>
                                                        <span class="mt-0.5 block truncate text-[11px] text-list-text">{{ visit.service_site?.name || visit.title }}</span>
                                                        <span class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] text-list-text-muted">
                                                            <span class="inline-flex items-center gap-1">
                                                                <Icon icon="material-symbols:schedule-outline-rounded" class="size-3.5 shrink-0" aria-hidden="true" />
                                                                {{ timeRange(visit) }}
                                                            </span>
                                                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold" :class="visitStatusTone(visit.status).badge">{{ statusLabel(visit.status) }}</span>
                                                        </span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div
                                        v-if="canScrollDays"
                                        class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-list-surface to-transparent"
                                        :aria-label="t('MAINTENANCE_CALENDAR_SCROLL_HINT')"
                                    ></div>
                                </div>

                                <div class="mt-auto flex shrink-0 flex-wrap gap-3 border-t border-list-border px-4 py-3">
                                    <span v-for="item in legend" :key="item.status" class="inline-flex items-center gap-1.5 text-xs font-medium text-list-text">
                                        <span class="size-2.5 rounded-full" :class="visitStatusTone(item.status).dot" aria-hidden="true" />
                                        {{ t(item.label) }}
                                    </span>
                                </div>
                            </section>

                            <aside
                                class="flex flex-col gap-3"
                                :class="expanded ? 'min-h-0' : 'xl:min-h-0'"
                            >
                                <section class="grid shrink-0 grid-cols-3 gap-2">
                                    <article class="rounded-xl border px-3 py-3" :class="visitStatusTone('scheduled').stat">
                                        <div class="flex items-center gap-1.5">
                                            <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-4" :class="visitStatusTone('scheduled').icon" aria-hidden="true" />
                                            <p class="m-0 text-lg font-semibold">{{ payload?.summary.scheduled ?? 0 }}</p>
                                        </div>
                                        <p class="m-0 mt-1 text-xs">{{ t('WO_VISIT_SCHEDULED') }}</p>
                                    </article>
                                    <article class="rounded-xl border px-3 py-3" :class="visitStatusTone('in_progress').stat">
                                        <div class="flex items-center gap-1.5">
                                            <Icon icon="material-symbols:play-arrow-rounded" class="size-4" :class="visitStatusTone('in_progress').icon" aria-hidden="true" />
                                            <p class="m-0 text-lg font-semibold">{{ payload?.summary.in_progress ?? 0 }}</p>
                                        </div>
                                        <p class="m-0 mt-1 text-xs">{{ t('WO_VISIT_IN_PROGRESS') }}</p>
                                    </article>
                                    <article class="rounded-xl border px-3 py-3" :class="visitStatusTone('completed').stat">
                                        <div class="flex items-center gap-1.5">
                                            <Icon icon="material-symbols:check-rounded" class="size-4" :class="visitStatusTone('completed').icon" aria-hidden="true" />
                                            <p class="m-0 text-lg font-semibold">{{ payload?.summary.completed ?? 0 }}</p>
                                        </div>
                                        <p class="m-0 mt-1 text-xs">{{ t('WO_VISIT_COMPLETED') }}</p>
                                    </article>
                                </section>

                                <section
                                    class="flex flex-col overflow-hidden rounded-xl border border-list-border bg-list-surface shadow-sm"
                                    :class="expanded ? 'min-h-0 flex-1' : 'xl:min-h-0 xl:flex-1'"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full cursor-pointer items-center justify-between gap-2 px-4 py-3 text-left"
                                        @click="unplannedOpen = !unplannedOpen"
                                    >
                                        <span class="inline-flex items-center gap-2 text-sm font-semibold text-list-text">
                                            <Icon icon="material-symbols:assignment-late-outline-rounded" class="size-4 text-list-text-muted" aria-hidden="true" />
                                            {{ t('MAINTENANCE_CALENDAR_UNPLANNED_COUNT', { count: payload?.unplanned_total ?? 0 }) }}
                                        </span>
                                        <Icon :icon="unplannedOpen ? 'material-symbols:expand-less-rounded' : 'material-symbols:expand-more-rounded'" class="size-5 text-list-text-muted" aria-hidden="true" />
                                    </button>
                                    <div v-if="unplannedOpen" class="flex min-h-0 flex-1 flex-col px-3 pb-3">
                                        <p v-if="!payload?.unplanned.length" class="m-0 px-1 text-sm text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_UNPLANNED_EMPTY') }}</p>
                                        <ul v-else class="m-0 flex min-h-0 list-none flex-col overflow-y-auto p-0">
                                            <li
                                                v-for="item in payload.unplanned"
                                                :key="item.id"
                                                class="flex items-start gap-2 border-t border-list-border py-3 first:border-t-0"
                                            >
                                                <Icon icon="material-symbols:build-outline-rounded" class="mt-0.5 size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                                <div class="min-w-0 flex-1">
                                                    <button type="button" class="block w-full cursor-pointer text-left text-sm leading-5 font-semibold text-list-text" :title="item.title" @click="openMaintenance(item.id)">
                                                        {{ item.title }}
                                                    </button>
                                                    <p class="m-0 mt-0.5 text-xs leading-4 text-list-text-muted">{{ item.customer?.name }} · {{ item.service_site?.name }}</p>
                                                    <p class="m-0 mt-0.5 inline-flex items-center gap-1 text-xs text-list-text-muted">
                                                        <Icon icon="material-symbols:calendar-month-outline-rounded" class="size-3.5" aria-hidden="true" />
                                                        {{ formatPlainDate(item.planned_date) }}
                                                    </p>
                                                </div>
                                                <button
                                                    type="button"
                                                    class="inline-flex h-8 shrink-0 cursor-pointer items-center rounded-lg border border-list-border px-2.5 text-xs font-semibold text-primary"
                                                    @click="planItem(item)"
                                                >
                                                    {{ t('MAINTENANCE_CALENDAR_PLAN') }}
                                                </button>
                                            </li>
                                        </ul>
                                        <button
                                            type="button"
                                            class="mt-2 inline-flex cursor-pointer items-center gap-1 px-1 text-xs font-semibold text-primary"
                                            @click="emit('show-list')"
                                        >
                                            {{ t('MAINTENANCE_CALENDAR_VIEW_ALL_UNPLANNED') }}
                                            <Icon icon="material-symbols:arrow-forward-rounded" class="size-3.5" aria-hidden="true" />
                                        </button>
                                    </div>
                                </section>
                            </aside>
                        </div>
                    </div>
                </Teleport>
            </div>
        </div>

        <div v-if="selectedVisit" class="fixed inset-0 z-[60]" @click="selectedVisit = null">
            <div
                class="absolute top-24 right-6 w-[min(22rem,calc(100%-2rem))] rounded-xl border border-list-border bg-list-surface p-4 shadow-lg"
                role="dialog"
                :aria-label="t('MAINTENANCE_CALENDAR_EVENT')"
                @click.stop
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="m-0 text-sm font-semibold text-list-text">{{ selectedVisit.work_order?.number }}</p>
                        <p class="m-0 mt-1 text-xs text-list-text-muted">{{ selectedVisit.title }}</p>
                    </div>
                    <button type="button" class="cursor-pointer text-list-text-muted" :aria-label="t('GENERAL_CLOSE')" @click="selectedVisit = null">
                        <Icon icon="material-symbols:close-rounded" class="size-5" />
                    </button>
                </div>
                <dl class="mt-3 grid gap-2 text-sm">
                    <div>
                        <dt class="text-xs text-list-text-muted">{{ t('GENERAL_CUSTOMER') }}</dt>
                        <dd class="m-0 text-list-text">{{ selectedVisit.customer?.name || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-list-text-muted">{{ t('SERVICE_SITE') }}</dt>
                        <dd class="m-0 text-list-text">{{ selectedVisit.service_site?.name || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_VISIT_TIME') }}</dt>
                        <dd class="m-0 text-list-text">{{ selectedVisit.local_date ? formatPlainDate(selectedVisit.local_date) : '—' }} · {{ timeRange(selectedVisit) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-list-text-muted">{{ t('GENERAL_STATUS') }}</dt>
                        <dd class="m-0">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="visitStatusTone(selectedVisit.status).badge">{{ statusLabel(selectedVisit.status) }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-list-text-muted">{{ t('MAINTENANCE_CALENDAR_EMPLOYEES') }}</dt>
                        <dd class="m-0 text-list-text">{{ employeeNames(selectedVisit) }}</dd>
                    </div>
                </dl>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand" @click="openWorkOrder(selectedVisit, false)">
                        {{ t('MAINTENANCE_CALENDAR_OPEN_WORK_ORDER') }}
                    </button>
                    <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-list-border px-3 text-sm font-semibold text-list-text" @click="openWorkOrder(selectedVisit, true)">
                        {{ t('MAINTENANCE_CALENDAR_VIEW_PLANNING') }}
                    </button>
                </div>
            </div>
        </div>
    </PageLayout>
</template>

<script setup lang="ts">
    import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
    import { useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { PageLayout, SegmentedControl, UiStickySurface } from '@freelance/vue-ui';
    import ChoiceDropdown from '@/components/inputs/ChoiceDropdown.vue';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import type { CustomerRecord, MaintenanceCalendarPayload, MaintenanceCalendarUnplanned, MaintenanceCalendarVisit, ServiceSiteRecord } from '@/modules/types/field-service/records.ts';
    import {
        addDays,
        addMonths,
        amsterdamTime,
        amsterdamToday,
        endOfWeek,
        formatCalendarDate,
        monthGrid,
        rangeForView,
        startOfWeek,
        weekDays,
        weekdayMondayIndex,
        type CalendarViewMode,
    } from '@/modules/field-service/amsterdamCalendar.ts';
    import { visitStatusTone } from '@/modules/field-service/maintenanceCalendarStatus.ts';

    const emit = defineEmits<{
        create: [];
        'show-list': [];
    }>();

    const router = useRouter();
    const { t, locale } = useI18n();
    const auth = useAuthStore();
    const frostStyle = { backgroundColor: 'var(--color-list-surface)', backdropFilter: 'blur(12px)' };

    const today = amsterdamToday();
    const selectedDate = ref(today);
    const viewMode = ref<CalendarViewMode>(window.matchMedia('(max-width: 767px)').matches ? 'day' : 'week');
    const customerId = ref<number | null>(null);
    const siteId = ref<number | null>(null);
    const employeeId = ref<number | null>(null);
    const status = ref<string | null>(null);
    const loading = ref(false);
    const loadError = ref('');
    const payload = ref<MaintenanceCalendarPayload | null>(null);
    const customers = ref<CustomerRecord[]>([]);
    const sites = ref<ServiceSiteRecord[]>([]);
    const employees = ref<{ id: number; name: string }[]>([]);
    const selectedVisit = ref<MaintenanceCalendarVisit | null>(null);
    const isMobile = ref(window.matchMedia('(max-width: 767px)').matches);
    const expanded = ref(false);
    const unplannedOpen = ref(true);
    const weekScroller = ref<HTMLElement | null>(null);
    const canScrollDays = ref(false);

    const canCreate = computed(() => auth.hasPermission('create planned_maintenances'));
    const tabs = [
        { id: 'calendar', label: 'MAINTENANCE_CALENDAR_TAB' },
        { id: 'list', label: 'MAINTENANCE_CALENDAR_LIST' },
    ];
    const viewOptions = computed(() => [
        { value: 'day', label: t('MAINTENANCE_CALENDAR_DAY') },
        { value: 'week', label: t('MAINTENANCE_CALENDAR_WEEK') },
        { value: 'month', label: t('MAINTENANCE_CALENDAR_MONTH') },
    ]);
    const customerOptions = computed(() => [
        { value: null, label: t('MAINTENANCE_CALENDAR_ALL_CUSTOMERS') },
        ...customers.value.map((customer) => ({ value: customer.id, label: customer.name })),
    ]);
    const siteOptions = computed(() => {
        const relevant = customerId.value ? sites.value.filter((site) => site.customer_id === customerId.value) : sites.value;
        return [
            { value: null, label: t('MAINTENANCE_CALENDAR_ALL_SITES') },
            ...relevant.map((site) => ({ value: site.id, label: `${site.name}, ${site.city}` })),
        ];
    });
    const employeeOptions = computed(() => [
        { value: null, label: t('MAINTENANCE_CALENDAR_ALL_EMPLOYEES') },
        ...employees.value.map((employee) => ({ value: employee.id, label: employee.name })),
    ]);
    const statusOptions = computed(() => [
        { value: null, label: t('MAINTENANCE_CALENDAR_ALL_STATUSES') },
        { value: 'scheduled', label: t('WO_VISIT_SCHEDULED') },
        { value: 'in_progress', label: t('WO_VISIT_IN_PROGRESS') },
        { value: 'completed', label: t('WO_VISIT_COMPLETED') },
        { value: 'cancelled', label: t('WO_VISIT_CANCELLED') },
    ]);
    const visibleDays = computed(() => (viewMode.value === 'day' ? [selectedDate.value] : weekDays(selectedDate.value)));
    const monthCells = computed(() => monthGrid(selectedDate.value).flat());
    const compactAgenda = computed(() => isMobile.value && viewMode.value !== 'month');
    const agendaDays = computed(() => (viewMode.value === 'day' ? [selectedDate.value] : weekDays(selectedDate.value)));
    const weekdayLabels = computed(() => weekDays(today).map((day) => formatWeekday(day)));
    const activeFilterCount = computed(() => [customerId.value, siteId.value, employeeId.value, status.value].filter((value) => value !== null && value !== '').length);
    const periodLabel = computed(() => {
        if (viewMode.value === 'day') return formatCalendarDate(selectedDate.value, locale.value, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        if (viewMode.value === 'month') return formatCalendarDate(selectedDate.value, locale.value, { month: 'long', year: 'numeric' });
        const start = startOfWeek(selectedDate.value);
        const end = endOfWeek(selectedDate.value);
        if (start.slice(0, 7) === end.slice(0, 7)) {
            return `${formatCalendarDate(start, locale.value, { day: 'numeric' })} – ${formatCalendarDate(end, locale.value, { day: 'numeric', month: 'long', year: 'numeric' })}`;
        }
        return `${formatCalendarDate(start, locale.value, { day: 'numeric', month: 'short' })} – ${formatCalendarDate(end, locale.value, { day: 'numeric', month: 'short', year: 'numeric' })}`;
    });
    const legend = [
        { status: 'scheduled', label: 'WO_VISIT_SCHEDULED' },
        { status: 'in_progress', label: 'WO_VISIT_IN_PROGRESS' },
        { status: 'completed', label: 'WO_VISIT_COMPLETED' },
        { status: 'cancelled', label: 'WO_VISIT_CANCELLED' },
    ];

    const rows = computed(() => {
        const visits = payload.value?.visits ?? [];
        const people = new Map<number, { key: string; name: string; initials: string; role: string | null; image: string | null }>();
        for (const visit of visits) {
            for (const employee of visit.employees) {
                if (!people.has(employee.id)) {
                    people.set(employee.id, {
                        key: `employee-${employee.id}`,
                        name: employee.name,
                        initials: employee.initials,
                        role: employee.role,
                        image: employee.image?.thumb_url || null,
                    });
                }
            }
        }
        const employeeRows = [...people.values()].sort((left, right) => left.name.localeCompare(right.name, locale.value));
        if (visits.some((visit) => visit.unassigned) && employeeId.value === null) {
            employeeRows.push({
                key: 'unassigned',
                name: t('MAINTENANCE_CALENDAR_UNASSIGNED'),
                initials: '—',
                role: null,
                image: null,
            });
        }
        return employeeRows;
    });
    const employeeRowCount = computed(() => rows.value.filter((row) => row.key !== 'unassigned').length);
    const unassignedVisitCount = computed(() => (payload.value?.visits ?? []).filter((visit) => visit.unassigned).length);

    watch(customerId, () => {
        if (siteId.value && !sites.value.some((site) => site.id === siteId.value && (!customerId.value || site.customer_id === customerId.value))) {
            siteId.value = null;
        }
    });

    watch([selectedDate, viewMode, customerId, siteId, employeeId, status], () => {
        void loadCalendar();
    });

    watch([rows, visibleDays, loading, viewMode], async () => {
        await nextTick();
        updateScrollHint();
    });

    onMounted(() => {
        window.addEventListener('resize', onResize);
        window.addEventListener('keydown', onKeydown);
        void loadFilters();
        void loadCalendar();
    });

    onBeforeUnmount(() => {
        window.removeEventListener('resize', onResize);
        window.removeEventListener('keydown', onKeydown);
        document.body.style.overflow = '';
    });

    function onResize(): void {
        isMobile.value = window.matchMedia('(max-width: 767px)').matches;
        updateScrollHint();
    }

    function onWeekScroll(): void {
        updateScrollHint();
    }

    function updateScrollHint(): void {
        const scroller = weekScroller.value;
        canScrollDays.value = !!scroller && scroller.scrollWidth - scroller.clientWidth - scroller.scrollLeft > 8;
    }

    function onKeydown(event: KeyboardEvent): void {
        if (event.key !== 'Escape') return;
        if (selectedVisit.value) {
            selectedVisit.value = null;
            return;
        }
        if (expanded.value) collapseCalendar();
    }

    function expandCalendar(): void {
        expanded.value = true;
        document.body.style.overflow = 'hidden';
    }

    function collapseCalendar(): void {
        expanded.value = false;
        document.body.style.overflow = '';
    }

    function visitsOn(day: string): MaintenanceCalendarVisit[] {
        return (payload.value?.visits ?? []).filter((visit) => visit.local_date === day);
    }

    function visitsFor(row: { key: string }, day: string): MaintenanceCalendarVisit[] {
        return visitsOn(day).filter((visit) => {
            if (row.key === 'unassigned') return visit.unassigned;
            const id = Number(row.key.replace('employee-', ''));
            return visit.employees.some((employee) => employee.id === id);
        });
    }

    function statusLabel(statusValue: string): string {
        return t(`WO_VISIT_${statusValue.toUpperCase()}`);
    }

    function timeRange(visit: MaintenanceCalendarVisit): string {
        return `${amsterdamTime(visit.planned_start, locale.value)} – ${amsterdamTime(visit.planned_end, locale.value)}`;
    }

    function employeeNames(visit: MaintenanceCalendarVisit): string {
        return visit.employees.map((employee) => employee.name).join(', ') || t('MAINTENANCE_CALENDAR_UNASSIGNED');
    }

    function eventLabel(visit: MaintenanceCalendarVisit): string {
        return `${visit.work_order?.number ?? ''} ${visit.title ?? ''} ${visit.service_site?.name ?? ''} ${timeRange(visit)} ${statusLabel(visit.status)}`.trim();
    }

    function formatWeekday(day: string): string {
        const label = formatCalendarDate(day, locale.value, { weekday: 'short' });
        return label.charAt(0).toUpperCase() + label.slice(1);
    }

    function formatDayNumber(day: string): string {
        return formatCalendarDate(day, locale.value, { day: 'numeric', month: 'short' });
    }

    function formatDayHeading(day: string): string {
        return formatCalendarDate(day, locale.value, { weekday: 'long', day: 'numeric', month: 'long' });
    }

    function formatPlainDate(value: string | null): string {
        if (!value) return '—';
        return formatCalendarDate(value, locale.value, { day: 'numeric', month: 'short', year: 'numeric' });
    }

    function isWeekend(day: string): boolean {
        return weekdayMondayIndex(day) >= 5;
    }

    function dayHeadClass(day: string): string {
        if (day === today) return 'bg-sky-50';
        if (isWeekend(day)) return 'bg-slate-50';
        return 'bg-list-surface';
    }

    function dayCellClass(day: string): string {
        if (day === today) return 'bg-sky-50/70';
        if (isWeekend(day)) return 'bg-slate-50/80';
        return 'bg-list-surface';
    }

    function shiftPeriod(direction: number): void {
        if (viewMode.value === 'day') selectedDate.value = addDays(selectedDate.value, direction);
        else if (viewMode.value === 'month') selectedDate.value = addMonths(selectedDate.value, direction);
        else selectedDate.value = addDays(selectedDate.value, direction * 7);
    }

    function goToday(): void {
        selectedDate.value = amsterdamToday();
    }

    function openDay(date: string): void {
        selectedDate.value = date;
        viewMode.value = 'day';
    }

    function resetFilters(): void {
        customerId.value = null;
        siteId.value = null;
        employeeId.value = null;
        status.value = null;
    }

    function openVisit(visit: MaintenanceCalendarVisit): void {
        selectedVisit.value = visit;
    }

    function openWorkOrder(visit: MaintenanceCalendarVisit, planning: boolean): void {
        if (!visit.work_order) return;
        void router.push({
            name: 'admin-work-orders-detail',
            params: { id: String(visit.work_order.id) },
            query: planning ? { tab: 'planning' } : undefined,
        });
    }

    function openMaintenance(id: number): void {
        void router.push({ name: 'admin-planned-maintenances-detail', params: { id: String(id) } });
    }

    function planItem(item: MaintenanceCalendarUnplanned): void {
        if (item.work_order) {
            void router.push({
                name: 'admin-work-orders-detail',
                params: { id: String(item.work_order.id) },
                query: { tab: 'planning' },
            });
            return;
        }
        openMaintenance(item.id);
    }

    async function loadFilters(): Promise<void> {
        try {
            const [customerResponse, siteResponse, employeeResponse] = await Promise.all([
                http.get<{ data: CustomerRecord[] }>('customers', { params: { per_page: 100 } }),
                http.get<{ data: ServiceSiteRecord[] }>('service-sites', { params: { per_page: 100 } }),
                http.get<{ data: { id: number; first_name: string; last_name: string; is_active?: boolean }[] }>('employees', { params: { per_page: 200 } }),
            ]);
            customers.value = customerResponse.data.data.filter((customer) => customer.is_active !== false);
            sites.value = siteResponse.data.data.filter((site) => site.is_active !== false);
            employees.value = employeeResponse.data.data
                .filter((person) => person.is_active !== false)
                .map((person) => ({ id: person.id, name: `${person.first_name} ${person.last_name}` }));
        } catch {
            customers.value = [];
            sites.value = [];
            employees.value = [];
        }
    }

    async function loadCalendar(): Promise<void> {
        loading.value = true;
        loadError.value = '';
        const range = rangeForView(viewMode.value, selectedDate.value);
        try {
            const response = await http.get<{ data: MaintenanceCalendarPayload }>('planned-maintenances/calendar', {
                params: {
                    from: range.from,
                    to: range.to,
                    customer_id: customerId.value || undefined,
                    service_site_id: siteId.value || undefined,
                    employee_id: employeeId.value || undefined,
                    status: status.value || undefined,
                },
            });
            payload.value = response.data.data;
        } catch {
            payload.value = null;
            loadError.value = t('MAINTENANCE_CALENDAR_LOAD_FAILED');
        } finally {
            loading.value = false;
        }
    }

    defineExpose({ reload: loadCalendar });
</script>

<style scoped>
.maintenance-week-scroll {
    min-height: 0;
}

.maintenance-week-grid {
    --employee-column-width: 168px;
    --day-column-min-width: 155px;
    display: grid;
    grid-template-columns: var(--employee-column-width) repeat(7, minmax(var(--day-column-min-width), 1fr));
    min-width: max(100%, calc(var(--employee-column-width) + (7 * var(--day-column-min-width))));
}

.maintenance-week-grid--day {
    grid-template-columns: var(--employee-column-width) minmax(var(--day-column-min-width), 1fr);
    min-width: max(100%, calc(var(--employee-column-width) + var(--day-column-min-width)));
}

.maintenance-week-head {
    position: sticky;
    top: 0;
    z-index: 2;
    min-height: 3.5rem;
    border-bottom: 1px solid var(--color-list-border);
}

@layer utilities {
    .maintenance-filter :deep(.ui-select-trigger) {
        min-height: 1.5rem;
        height: auto;
        border-color: transparent !important;
        background: transparent !important;
        box-shadow: none;
        padding-inline: 0;
    }

    .maintenance-filter :deep(.ui-select-trigger:hover) {
        background: transparent !important;
    }
}

.maintenance-week-employee {
    position: sticky;
    left: 0;
    z-index: 3;
    display: flex;
    align-items: center;
    min-height: 4.75rem;
    padding: 0.75rem;
    border-right: 1px solid var(--color-list-border);
    border-bottom: 1px solid var(--color-list-border);
    background: var(--color-list-surface);
}

.maintenance-week-employee:hover {
    background: #f8fafc;
}

.maintenance-week-employee--unassigned {
    background: #f8fafc;
}

.maintenance-week-head.maintenance-week-employee {
    z-index: 4;
    min-height: 3.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--color-list-text-muted);
}

.maintenance-week-cell {
    display: flex;
    min-height: 4.75rem;
    flex-direction: column;
    gap: 0.375rem;
    padding: 0.5rem;
    border-right: 1px solid var(--color-list-border);
    border-bottom: 1px solid var(--color-list-border);
}

.maintenance-week-empty {
    grid-column: 1 / -1;
}
</style>
