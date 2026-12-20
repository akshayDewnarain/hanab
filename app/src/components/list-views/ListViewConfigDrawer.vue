<template>
    <div class="flex h-full min-h-0 flex-col" :aria-busy="!ready">
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-4 py-3 sm:px-5">
            <Transition
                mode="out-in"
                enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
                @after-enter="contentVisible = ready"
            >
            <div v-if="!ready" key="loading" class="flex flex-1 items-center justify-center" role="status">
                <span class="size-10 animate-spin rounded-full border-2 border-list-border border-t-primary motion-reduce:animate-none" />
                <span class="sr-only">{{ t('GENERAL_LOADING') }}</span>
            </div>
            <div v-else key="content">
            <div v-if="view === 'overview'">
                <p class="mb-3 text-sm text-list-text-muted">{{ t('LIST_VIEW_MANAGE_SUBTITLE') }}</p>
                <button
                    v-if="canCreate"
                    type="button"
                    class="mb-3 inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand hover:bg-highlight-dark"
                    @click="startCreate"
                >
                    <Icon icon="material-symbols:add-rounded" class="size-4" />
                    {{ t('LIST_VIEW_CREATE') }}
                </button>

                <section v-for="group in overviewGroups" :key="group.id" class="mb-3">
                    <h3 class="mb-1.5 text-[11px] font-semibold tracking-wider text-list-text-muted uppercase">{{ group.label }}</h3>
                    <div class="overflow-visible rounded-xl border border-list-border">
                        <div
                            v-for="config in group.items"
                            :key="String(config.id)"
                            class="flex items-start gap-2.5 border-b border-list-border px-3 py-2 last:border-b-0"
                            :class="activeId === config.id ? 'bg-primary-light' : ''"
                        >
                            <span
                                class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full"
                                :class="listViewScopeIconClass(listViewConfigKind(config))"
                            >
                                <Icon :icon="LIST_VIEW_SCOPE_ICON[listViewConfigKind(config)]" class="size-3.5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="truncate text-sm font-semibold text-list-text">{{ config.name || t('LIST_VIEW_SYSTEM_DEFAULT') }}</p>
                                    <ListViewConfigScopeBadge :kind="listViewConfigKind(config)" />
                                    <Icon
                                        v-if="isPreferred(config)"
                                        icon="material-symbols:star-rounded"
                                        class="size-4 text-list-view-default"
                                        :aria-label="t('LIST_VIEW_DEFAULT')"
                                    />
                                    <Icon
                                        v-if="isLocked(config)"
                                        icon="material-symbols:lock-outline"
                                        class="size-3.5 text-list-text-muted"
                                        :aria-label="t('LIST_VIEW_READ_ONLY')"
                                    />
                                </div>
                                <p v-if="config.description" class="mt-0.5 text-xs text-list-text-muted">{{ config.description }}</p>
                            </div>
                            <div class="relative flex shrink-0 items-center gap-1">
                                <ListViewConfigStatusIndicator v-if="activeId === config.id" kind="active" />
                                <button
                                    v-else
                                    type="button"
                                    class="rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary-light"
                                    @click="apply(config.id)"
                                >
                                    {{ t('LIST_VIEW_APPLY') }}
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-list-text-muted hover:bg-list-canvas"
                                    :aria-label="t('LIST_VIEW_ACTIONS')"
                                    :aria-expanded="openMenu === menuKey(config)"
                                    @click.stop="toggleMenu(config)"
                                >
                                    <Icon icon="material-symbols:more-vert" class="size-5" />
                                </button>
                                <div
                                    v-if="openMenu === menuKey(config)"
                                    class="absolute top-8 right-0 z-20 w-52 rounded-xl border border-list-border bg-list-surface p-1 shadow-md"
                                >
                                    <button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover" @click="startEdit(config)">
                                        {{ isLocked(config) ? t('LIST_VIEW_VIEW') : t('LIST_VIEW_EDIT') }}
                                    </button>
                                    <button
                                        v-if="canDuplicate"
                                        type="button"
                                        class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover"
                                        @click="startDuplicate(config)"
                                    >
                                        {{ isLocked(config) ? t('LIST_VIEW_DUPLICATE_PERSONAL') : t('LIST_VIEW_DUPLICATE') }}
                                    </button>
                                    <button
                                        v-if="canSetDefault"
                                        type="button"
                                        class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-list-row-hover"
                                        @click="setPreferredDefault(config.id)"
                                    >
                                        {{ t('LIST_VIEW_SET_DEFAULT') }}
                                    </button>
                                    <button
                                        v-if="canDeleteConfig(config)"
                                        type="button"
                                        class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                                        @click="removeConfig(config)"
                                    >
                                        {{ t('LIST_VIEW_DELETE') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div v-else>
                <InformationPanel
                    v-if="mode === 'create'"
                    :title="t('LIST_VIEW_EDITOR_INFO')"
                    class="mb-3"
                    :expanded="true"
                >
                    <p>{{ t('LIST_VIEW_EDITOR_INFO_BODY') }}</p>
                </InformationPanel>

                <section
                    v-else
                    class="mb-3 rounded-xl border border-list-border bg-list-view-summary px-3 py-2.5"
                >
                    <div class="flex items-start gap-2.5">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full"
                            :class="listViewScopeIconClass(summaryKind)"
                        >
                            <Icon :icon="LIST_VIEW_SCOPE_ICON[summaryKind]" class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="truncate text-sm font-semibold text-list-text">{{ draftName || t('LIST_VIEW_SYSTEM_DEFAULT') }}</p>
                                <ListViewConfigScopeBadge :kind="summaryKind" />
                                <ListViewConfigStatusIndicator v-if="isSummaryActive" kind="active" />
                                <Icon
                                    v-if="isSummaryDefault"
                                    icon="material-symbols:star-rounded"
                                    class="size-4 text-list-view-default"
                                    :aria-label="t('LIST_VIEW_DEFAULT')"
                                />
                                <ListViewConfigStatusIndicator v-if="editorReadOnly" kind="readonly" />
                            </div>
                            <p v-if="draftDescription" class="mt-0.5 text-xs text-list-text-muted">{{ draftDescription }}</p>
                            <p v-if="editorReadOnly" class="mt-1 text-xs text-list-text-muted">{{ t('LIST_VIEW_READ_ONLY_HINT') }}</p>
                        </div>
                    </div>
                </section>

                <section class="mb-2 overflow-hidden rounded-xl border border-list-border">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 bg-list-view-section px-3 py-1.5 text-left hover:bg-list-row-hover"
                        @click="sections.general = !sections.general"
                    >
                        <Icon icon="material-symbols:tune" class="size-4 text-primary" />
                        <span class="min-w-0 flex-1 text-sm font-semibold text-list-text">{{ t('LIST_VIEW_SECTION_GENERAL') }}</span>
                        <span class="truncate text-xs text-list-text-muted">{{ t('LIST_VIEW_GENERAL_SUMMARY') }}</span>
                        <Icon
                            v-if="nameInvalid"
                            icon="material-symbols:error-outline-rounded"
                            class="size-4 text-error"
                            :aria-label="t('LIST_VIEW_NAME_REQUIRED')"
                        />
                        <Icon
                            icon="material-symbols:expand-more-rounded"
                            class="size-5 text-list-text-muted motion-safe:transition-transform motion-safe:duration-200"
                            :class="sections.general ? 'rotate-180' : ''"
                        />
                    </button>
                    <div
                        class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
                        :class="sections.general ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                    >
                    <div class="min-h-0 overflow-hidden">
                    <div class="space-y-2.5 px-3 py-2.5" :inert="!sections.general">
                        <div class="grid gap-2.5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            <label class="block min-w-0">
                                <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_NAME') }}</span>
                                <input
                                    v-model="draftName"
                                    class="h-9 w-full rounded-lg border bg-list-surface px-3 text-sm text-list-text outline-none focus:border-primary"
                                    :class="nameInvalid ? 'border-error' : 'border-list-border'"
                                    :disabled="editorReadOnly"
                                    maxlength="80"
                                />
                            </label>
                            <div>
                                <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_SCOPE') }}</span>
                                <div v-if="summaryKind === 'system' && mode === 'view'" class="inline-flex h-8 items-center">
                                    <ListViewConfigScopeBadge kind="system" />
                                </div>
                                <div v-else class="inline-flex rounded-lg border border-list-border bg-list-canvas p-0.5">
                                    <button
                                        type="button"
                                        class="inline-flex h-8 items-center gap-1 rounded-md px-2.5 text-xs font-semibold"
                                        :class="draftScope === 'personal' ? 'bg-list-view-personal-bg text-list-view-personal-fg shadow-sm' : 'text-list-text-muted'"
                                        :disabled="scopeLocked"
                                        @click="draftScope = ListViewConfigScope.PERSONAL"
                                    >
                                        <Icon icon="material-symbols:person-outline-rounded" class="size-3.5" />
                                        {{ t('LIST_VIEW_SCOPE_PERSONAL') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex h-8 items-center gap-1 rounded-md px-2.5 text-xs font-semibold disabled:cursor-not-allowed"
                                        :class="draftScope === 'global' ? 'bg-list-view-global-bg text-list-view-global-fg shadow-sm' : 'text-list-text-muted'"
                                        :disabled="scopeLocked || !canManageGlobal"
                                        @click="draftScope = ListViewConfigScope.GLOBAL"
                                    >
                                        <Icon :icon="canManageGlobal ? 'material-symbols:public' : 'material-symbols:lock-outline'" class="size-3.5" />
                                        {{ t('LIST_VIEW_SCOPE_GLOBAL') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p v-if="!canManageGlobal && summaryKind !== 'system'" class="text-xs text-list-text-muted">{{ t('LIST_VIEW_GLOBAL_LOCKED') }}</p>
                        <label class="block">
                            <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_DESCRIPTION') }}</span>
                            <textarea
                                v-model="draftDescription"
                                rows="2"
                                class="w-full resize-y rounded-lg border border-list-border bg-list-surface px-3 py-2 text-sm text-list-text outline-none focus:border-primary"
                                :disabled="editorReadOnly"
                                maxlength="500"
                            />
                        </label>
                        <label class="flex items-start gap-2 text-sm text-list-text">
                            <input v-model="setPersonalDefault" type="checkbox" class="mt-0.5 accent-primary" :disabled="!canSetDefault || editorReadOnly" />
                            <span>
                                <span class="font-medium">{{ t('LIST_VIEW_SET_MY_DEFAULT') }}</span>
                                <span class="block text-xs text-list-text-muted">{{ t('LIST_VIEW_SET_MY_DEFAULT_HINT') }}</span>
                            </span>
                        </label>
                        <label v-if="draftScope === 'global' && canManageGlobal" class="flex items-start gap-2 text-sm text-list-text">
                            <input v-model="setGlobalDefault" type="checkbox" class="mt-0.5 accent-primary" :disabled="editorReadOnly" />
                            <span>
                                <span class="font-medium">{{ t('LIST_VIEW_SET_GLOBAL_DEFAULT') }}</span>
                                <span class="block text-xs text-list-text-muted">{{ t('LIST_VIEW_SET_GLOBAL_DEFAULT_HINT') }}</span>
                            </span>
                        </label>
                        <label v-if="mode === 'create'" class="flex items-start gap-2 text-sm text-list-text">
                            <input v-model="includeCurrentQuery" type="checkbox" class="mt-0.5 accent-primary" @change="applyCurrentQuery" />
                            <span>
                                <span class="font-medium">{{ t('LIST_VIEW_INCLUDE_QUERY') }}</span>
                                <span class="block text-xs text-list-text-muted">{{ t('LIST_VIEW_INCLUDE_QUERY_HINT') }}</span>
                            </span>
                        </label>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_DEFAULT_SORT') }}</span>
                                <select
                                    v-model="draftSort"
                                    class="h-9 w-full rounded-lg border border-list-border bg-list-surface px-2 text-sm"
                                    :disabled="editorReadOnly"
                                >
                                    <option :value="null">{{ t('LIST_VIEW_SORT_DEFAULT') }}</option>
                                    <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_DEFAULT_PAGE_SIZE') }}</span>
                                <select
                                    v-model.number="draft.perPage"
                                    class="h-9 w-full rounded-lg border border-list-border bg-list-surface px-2 text-sm"
                                    :disabled="editorReadOnly"
                                >
                                    <option v-for="size in [10, 25, 50, 100]" :key="size" :value="size">{{ size }}</option>
                                </select>
                            </label>
                        </div>
                        <label class="block">
                            <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_DEFAULT_SEARCH') }}</span>
                            <input
                                v-model="draftSearch"
                                class="h-9 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text outline-none focus:border-primary"
                                :disabled="editorReadOnly"
                                maxlength="255"
                            />
                        </label>
                    </div>
                    </div>
                    </div>
                </section>

                <section class="mb-2 overflow-hidden rounded-xl border border-list-border">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 bg-list-view-section px-3 py-1.5 text-left hover:bg-list-row-hover"
                        @click="sections.columns = !sections.columns"
                    >
                        <Icon icon="material-symbols:view-column-outline-rounded" class="size-4 text-primary" />
                        <span class="min-w-0 flex-1 text-sm font-semibold text-list-text">{{ t('LIST_VIEW_SECTION_COLUMNS') }}</span>
                        <span class="text-xs text-list-text-muted">{{ t('LIST_VIEW_COLUMNS_VISIBLE', { visible: visibleCount, total: draft.columns.length }) }}</span>
                        <Icon
                            icon="material-symbols:expand-more-rounded"
                            class="size-5 text-list-text-muted motion-safe:transition-transform motion-safe:duration-200"
                            :class="sections.columns ? 'rotate-180' : ''"
                        />
                    </button>
                    <div
                        class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
                        :class="sections.columns ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                    >
                    <div class="min-h-0 overflow-hidden">
                    <div class="px-2 py-2" :inert="!sections.columns">
                        <div class="mb-1 grid grid-cols-[1.5rem_minmax(0,1fr)_4.75rem_5.5rem_6.75rem] gap-2 px-2 text-[10px] font-semibold tracking-wider text-list-text-muted uppercase">
                            <span></span>
                            <span>{{ t('GENERAL_COLUMN') }}</span>
                            <span class="text-center whitespace-nowrap">{{ t('LIST_VIEW_VISIBLE') }}</span>
                            <span class="text-center whitespace-nowrap">{{ t('LIST_VIEW_QUICK_FILTER') }}</span>
                            <span class="text-right whitespace-nowrap">{{ t('LIST_VIEW_WIDTH') }}</span>
                        </div>
                        <div ref="sortableRootRef" class="divide-y divide-list-border">
                            <div
                                v-for="column in draft.columns"
                                :key="column.name"
                                class="grid grid-cols-[1.5rem_minmax(0,1fr)_4.75rem_5.5rem_6.75rem] items-center gap-2 px-2 py-1 hover:bg-list-canvas"
                                role="listitem"
                            >
                                <button
                                    type="button"
                                    class="drag-handle cursor-grab text-list-text-muted"
                                    :disabled="columnsLocked"
                                    :aria-label="t('LIST_VIEW_REORDER')"
                                >
                                    <Icon icon="material-symbols:drag-indicator" class="size-4" />
                                </button>
                                <span class="truncate text-sm text-list-text">{{ columnLabel(column.name) }}</span>
                                <div class="flex justify-center">
                                    <ToggleSwitch
                                        v-model="column.visible"
                                        :disabled="columnsLocked"
                                        :aria-label="`${columnLabel(column.name)} ${t('LIST_VIEW_VISIBLE')}`"
                                        @update:model-value="onVisibilityChange(column)"
                                    />
                                </div>
                                <div
                                    class="flex justify-center"
                                    :title="quickFilterTitle(column)"
                                >
                                    <ToggleSwitch
                                        v-model="column.quickFilter"
                                        :disabled="columnsLocked || !column.visible || !columnSupportsQuickFilter(column.name)"
                                        :aria-label="`${columnLabel(column.name)} ${t('LIST_VIEW_QUICK_FILTER')}`"
                                        @update:model-value="syncQuickFilterOrder"
                                    />
                                </div>
                                <div class="flex items-center justify-end gap-1">
                                    <label class="relative">
                                        <input
                                            :value="column.width ?? ''"
                                            class="h-8 w-[4.25rem] rounded-md border border-list-border bg-list-surface px-1.5 text-right text-xs"
                                            :class="column.width != null ? 'pr-5' : ''"
                                            :placeholder="t('LIST_VIEW_WIDTH_AUTO')"
                                            :disabled="columnsLocked"
                                            :aria-label="`${columnLabel(column.name)} ${t('LIST_VIEW_WIDTH')}`"
                                            inputmode="numeric"
                                            @change="onWidthChange(column, ($event.target as HTMLInputElement).value)"
                                        />
                                        <span
                                            v-if="column.width != null"
                                            class="pointer-events-none absolute top-1/2 right-1.5 -translate-y-1/2 text-[10px] text-list-text-muted"
                                        >
                                            px
                                        </span>
                                    </label>
                                    <button
                                        v-if="column.width != null"
                                        type="button"
                                        class="inline-flex size-7 items-center justify-center rounded-md text-list-text-muted hover:bg-list-canvas hover:text-list-text disabled:opacity-40"
                                        :disabled="columnsLocked"
                                        :title="t('LIST_VIEW_RESET_WIDTH_AUTO')"
                                        :aria-label="t('LIST_VIEW_RESET_WIDTH_AUTO')"
                                        @click="column.width = null"
                                    >
                                        <Icon icon="material-symbols:restart-alt-rounded" class="size-4" />
                                    </button>
                                    <span v-else class="inline-flex size-7" aria-hidden="true" />
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2 px-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs font-medium text-list-text-muted hover:text-list-text disabled:opacity-40"
                                :disabled="columnsLocked"
                                @click="resetWidths"
                            >
                                <Icon icon="material-symbols:restart-alt-rounded" class="size-3.5" />
                                {{ t('LIST_VIEW_RESET_WIDTHS') }}
                            </button>
                            <span class="text-list-border">·</span>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs font-medium text-list-text-muted hover:text-list-text disabled:opacity-40"
                                :disabled="columnsLocked"
                                @click="resetColumns"
                            >
                                <Icon icon="material-symbols:restart-alt-rounded" class="size-3.5" />
                                {{ t('LIST_VIEW_RESET_COLUMNS') }}
                            </button>
                        </div>
                    </div>
                    </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-list-border">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 bg-list-view-section px-3 py-1.5 text-left hover:bg-list-row-hover"
                        @click="sections.filters = !sections.filters"
                    >
                        <Icon icon="material-symbols:filter-alt-outline" class="size-4 text-primary" />
                        <span class="min-w-0 flex-1 text-sm font-semibold text-list-text">{{ t('LIST_VIEW_SECTION_FILTERS') }}</span>
                        <span class="text-xs text-list-text-muted">{{ filtersSummary }}</span>
                        <Icon
                            icon="material-symbols:expand-more-rounded"
                            class="size-5 text-list-text-muted motion-safe:transition-transform motion-safe:duration-200"
                            :class="sections.filters ? 'rotate-180' : ''"
                        />
                    </button>
                    <div
                        class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
                        :class="sections.filters ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                    >
                    <div class="min-h-0 overflow-hidden">
                    <div class="space-y-2.5 px-3 py-2.5" :inert="!sections.filters">
                        <p class="text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_DEFAULT_FILTERS') }}</p>
                        <div v-if="filterEntries.length" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="entry in filterEntries"
                                :key="entry.key"
                                class="inline-flex h-7 items-center gap-1 rounded-lg bg-list-view-summary px-2 text-xs"
                            >
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1"
                                    :disabled="editorReadOnly"
                                    @click="editFilter(entry.key)"
                                >
                                    <span class="text-list-text-muted">{{ entry.label }}:</span>
                                    <span class="font-semibold text-list-text">{{ entry.value }}</span>
                                </button>
                                <button
                                    v-if="!editorReadOnly"
                                    type="button"
                                    class="inline-flex size-4 items-center justify-center rounded text-list-text-muted hover:text-list-text"
                                    :aria-label="t('GENERAL_CLOSE')"
                                    @click="removeFilter(entry.key)"
                                >
                                    <Icon icon="material-symbols:close-rounded" class="size-3.5" />
                                </button>
                            </span>
                        </div>
                        <p v-else class="text-sm text-list-text-muted">{{ t('LIST_VIEW_NO_DEFAULT_FILTERS') }}</p>
                        <div v-if="!editorReadOnly" class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="!showAddFilter"
                                type="button"
                                class="inline-flex h-8 items-center gap-1 rounded-lg border border-list-border px-2 text-xs font-medium text-list-text hover:bg-list-row-hover"
                                @click="showAddFilter = true"
                            >
                                <Icon icon="material-symbols:add-rounded" class="size-3.5" />
                                {{ t('LIST_VIEW_ADD_FILTER') }}
                            </button>
                            <template v-else>
                                <select v-model="filterToAdd" class="h-8 rounded-lg border border-list-border bg-list-surface px-2 text-xs">
                                    <option value="">{{ t('LIST_VIEW_ADD_FILTER') }}</option>
                                    <option v-for="column in filterableColumns" :key="column.name" :value="filterKey(column)">
                                        {{ t(column.label) }}
                                    </option>
                                </select>
                                <input
                                    v-if="filterToAdd"
                                    v-model="filterValueToAdd"
                                    class="h-8 rounded-lg border border-list-border px-2 text-xs"
                                    :placeholder="t('LIST_VIEW_FILTER_VALUE')"
                                />
                                <button
                                    v-if="filterToAdd"
                                    type="button"
                                    class="h-8 rounded-lg bg-primary px-2 text-xs font-semibold text-on-brand"
                                    @click="addFilter"
                                >
                                    {{ t('LIST_VIEW_ADD_FILTER') }}
                                </button>
                            </template>
                        </div>
                        <div v-if="draft.quickFilterOrder.length">
                            <p class="text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_QUICK_FILTER_ORDER') }}</p>
                            <p class="mb-1 text-xs text-list-text-muted">{{ t('LIST_VIEW_QUICK_FILTER_ORDER_HINT') }}</p>
                            <div ref="quickFilterSortableRef" class="divide-y divide-list-border rounded-lg border border-list-border">
                                <div
                                    v-for="name in draft.quickFilterOrder"
                                    :key="name"
                                    class="flex items-center gap-2 px-2 py-1"
                                    role="listitem"
                                >
                                    <Icon icon="material-symbols:drag-indicator" class="quick-filter-handle size-4 cursor-grab text-list-text-muted" />
                                    <span class="text-sm text-list-text">{{ columnLabel(name) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                    </div>
                </section>
            </div>
            </div>
            </Transition>
        </div>

        <footer class="flex shrink-0 items-center justify-between gap-2 border-t border-list-border px-4 py-2.5">
            <button type="button" class="h-10 rounded-lg border border-list-border px-4 text-sm font-medium text-list-text" @click="cancel">
                {{ !contentVisible || view === 'overview' || editorReadOnly ? t('GENERAL_CLOSE') : t('GENERAL_CANCEL') }}
            </button>
            <div class="flex flex-wrap justify-end gap-2">
                <button
                    v-if="contentVisible && view === 'editor' && editorReadOnly && canCreate"
                    type="button"
                    class="h-10 rounded-lg border border-list-border px-3 text-sm font-medium"
                    @click="saveAsPersonal"
                >
                    {{ t('LIST_VIEW_SAVE_AS_PERSONAL') }}
                </button>
                <button
                    v-if="contentVisible && view === 'editor' && mode === 'edit' && canCreate"
                    type="button"
                    class="h-10 rounded-lg border border-list-border px-3 text-sm font-medium"
                    @click="saveAsNew"
                >
                    {{ t('LIST_VIEW_SAVE_AS_NEW') }}
                </button>
                <button
                    v-if="contentVisible && view === 'editor' && !editorReadOnly"
                    type="button"
                    class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand disabled:opacity-60"
                    :disabled="saving || !draftName.trim() || (mode === 'edit' && !editorDiffersFromSaved())"
                    @click="save"
                >
                    <Icon icon="material-symbols:save-outline-rounded" class="size-4" />
                    {{ primarySaveLabel }}
                </button>
            </div>
        </footer>
    </div>
</template>

<script lang="ts" setup>
    import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, unref, watch, type MaybeRef } from 'vue';
    import Sortable from 'sortablejs';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import InformationPanel from '@/components/feedback/InformationPanel.vue';
    import ToggleSwitch from '@/components/inputs/ToggleSwitch.vue';
    import ListViewConfigScopeBadge from '@/components/list-views/ListViewConfigScopeBadge.vue';
    import ListViewConfigStatusIndicator from '@/components/list-views/ListViewConfigStatusIndicator.vue';
    import { useListViewConfig } from '@/composables/useListViewConfig';
    import { useModalService } from '@/composables/useModalService';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ListViewConfigScope } from '@/modules/enums/support/list-views/ListViewConfigScope.ts';
    import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';
    import type { ListViewConfigData } from '@/modules/types/support/list-views/ListViewConfigData.ts';
    import type { ListViewColumnConfig } from '@/modules/types/support/list-views/ListViewColumnConfig.ts';
    import type { ModelConstructor } from '@/modules/types/support/models/ModelConstructor.ts';
    import type { TableColumnInterface } from '@/modules/types/support/list-views/TableColumnInterface.ts';
    import { cloneListViewConfig, createDefaultListViewConfig, sanitizeListViewConfig } from '@/modules/utils/listViewConfig';
    import { getColumnFilterKey } from '@/modules/utils/tableColumnFilters';
    import {
        LIST_VIEW_SCOPE_ICON,
        listViewConfigKind,
        listViewScopeIconClass,
    } from '@/modules/utils/listViewConfigUi';

    type DrawerMode = 'overview' | 'create' | 'edit' | 'duplicate' | 'view';

    const props = defineProps<{
        props: Record<string, unknown>;
    }>();

    const { t, te } = useI18n();
    const modalService = useModalService();
    const model = props.props.model as ModelConstructor<unknown>;
    const configApi = props.props.config as ReturnType<typeof useListViewConfig>;
    const runtime = props.props.runtime as {
        filters: Record<string, unknown>;
        sort: string | null;
        perPage: number;
        search: string;
    };

    const startMode = ((props.props.start as DrawerMode) ?? 'overview');
    const view = ref<'overview' | 'editor'>(startMode === 'overview' ? 'overview' : 'editor');
    const mode = ref<DrawerMode>(startMode);
    const currentRecord = ref<ListViewConfigInterface | null>((props.props.record as ListViewConfigInterface | null) ?? null);
    const ready = ref(false);
    const contentVisible = ref(false);
    const draftName = ref('');
    const draftDescription = ref('');
    const draftScope = ref<ListViewConfigScope>(ListViewConfigScope.PERSONAL);
    const draft = ref<ListViewConfigData>(createDefaultListViewConfig(new model().columns()));
    const setPersonalDefault = ref(false);
    const setGlobalDefault = ref(false);
    const includeCurrentQuery = ref(true);
    const filterToAdd = ref('');
    const filterValueToAdd = ref('');
    const showAddFilter = ref(false);
    const openMenu = ref<string | null>(null);

    function sectionDefaults(nextMode: DrawerMode): { general: boolean; columns: boolean; filters: boolean } {
        const openGeneral = nextMode === 'create' || nextMode === 'duplicate';
        return { general: openGeneral, columns: true, filters: false };
    }

    const sections = reactive(sectionDefaults(startMode));
    const sortableRootRef = ref<HTMLElement | null>(null);
    const quickFilterSortableRef = ref<HTMLElement | null>(null);
    let columnSortable: Sortable | null = null;
    let filterSortable: Sortable | null = null;

    const {
        globalConfigs,
        personalConfigs,
        activeId,
        preferredId,
        preferenceExplicit,
        canCreate,
        canDuplicate,
        canSetDefault,
        canManageGlobal,
        settings,
        saving,
        select,
        saveAsNew: persistNew,
        updateRecord,
        remove,
        setPreferred,
        refresh,
    } = configApi;

    function apiValue<T>(value: MaybeRef<T>): T {
        return unref(value);
    }

    const liveColumns = computed(() => new model().columns());
    const editorReadOnly = computed(() => mode.value === 'view');
    const columnsLocked = computed(() => editorReadOnly.value || !apiValue(configApi.canCustomize));
    const scopeLocked = computed(() => editorReadOnly.value || (mode.value !== 'create' && mode.value !== 'duplicate'));
    const visibleCount = computed(() => draft.value.columns.filter((column) => column.visible).length);
    const nameInvalid = computed(() => view.value === 'editor' && !editorReadOnly.value && !draftName.value.trim());
    const summaryKind = computed(() => listViewConfigKind(currentRecord.value));
    const isSummaryActive = computed(() => (currentRecord.value?.id ?? null) === apiValue(activeId));
    const isSummaryDefault = computed(() => (currentRecord.value ? isPreferred(currentRecord.value) : false));
    const draftSort = computed({
        get: () => draft.value.sort,
        set: (value: string | null) => {
            draft.value.sort = value;
        },
    });
    const draftSearch = computed({
        get: () => draft.value.search ?? '',
        set: (value: string) => {
            draft.value.search = value;
        },
    });
    const editorSnapshot = ref('');
    const sortOptions = computed(() =>
        liveColumns.value
            .filter((column) => column.sortable)
            .flatMap((column) => [
                { value: column.name, label: `${t(column.label)} ↑` },
                { value: `-${column.name}`, label: `${t(column.label)} ↓` },
            ]),
    );
    const filterableColumns = computed(() => liveColumns.value.filter((column) => column.filterable || column.quickFilter));
    const filterEntries = computed(() =>
        Object.entries(draft.value.filters).map(([key, value]) => ({
            key,
            label: columnLabelByFilter(key),
            value: formatFilterValue(key, value),
        })),
    );
    const filtersSummary = computed(() => {
        const count = filterEntries.value.length;
        if (count === 1) return t('LIST_VIEW_FILTERS_COUNT_ONE');
        return t('LIST_VIEW_FILTERS_COUNT', { count });
    });
    const overviewGroups = computed(() => {
        const groups = [];
        if (apiValue(globalConfigs).length) {
            groups.push({ id: 'global', label: t('LIST_VIEW_GROUP_GLOBAL'), items: apiValue(globalConfigs) });
        }
        if (apiValue(personalConfigs).length) {
            groups.push({ id: 'personal', label: t('LIST_VIEW_GROUP_PERSONAL'), items: apiValue(personalConfigs) });
        }
        groups.push({
            id: 'system',
            label: t('LIST_VIEW_GROUP_SYSTEM'),
            items: [{ ...configApi.systemRecord(), name: t('LIST_VIEW_SYSTEM_DEFAULT') }],
        });
        return groups;
    });
    const primarySaveLabel = computed(() => {
        if (mode.value === 'create') return t('LIST_VIEW_CREATE_VIEW');
        if (mode.value === 'duplicate') return t('LIST_VIEW_CREATE_COPY');
        return t('LIST_VIEW_SAVE_VIEW');
    });

    function columnLabel(name: string): string {
        const column = liveColumns.value.find((item) => item.name === name);
        return column ? t(column.label) : name;
    }

    function columnLabelByFilter(key: string): string {
        const column = liveColumns.value.find((item) => getColumnFilterKey(item) === key || item.name === key);
        return column ? t(column.label) : key;
    }

    function filterKey(column: TableColumnInterface): string {
        return getColumnFilterKey(column);
    }

    function formatFilterValue(key: string, value: unknown): string {
        const column = liveColumns.value.find((item) => getColumnFilterKey(item) === key || item.name === key);
        const values = Array.isArray(value) ? value : [value];
        return values
            .map((item) => {
                const raw = String(item ?? '');
                const enumToken = column?.component?.enumValues?.[raw] ?? raw;
                const translationKey = `GENERAL_${enumToken.toUpperCase()}`;
                return te(translationKey) ? t(translationKey) : enumToken;
            })
            .join(', ');
    }

    function menuKey(config: ListViewConfigInterface): string {
        return String(config.id ?? 'system');
    }

    function toggleMenu(config: ListViewConfigInterface): void {
        const key = menuKey(config);
        openMenu.value = openMenu.value === key ? null : key;
    }

    function columnSupportsQuickFilter(name: string): boolean {
        const column = liveColumns.value.find((item) => item.name === name);
        return Boolean(column && (column.filterable || column.quickFilter || column.relation));
    }

    function quickFilterTitle(column: ListViewColumnConfig): string | undefined {
        if (!columnSupportsQuickFilter(column.name)) return t('LIST_VIEW_QUICK_FILTER_UNAVAILABLE');
        if (!column.visible) return t('LIST_VIEW_QUICK_FILTER_UNAVAILABLE');
        return undefined;
    }

    function isPreferred(config: ListViewConfigInterface): boolean {
        if (config.id === null) return apiValue(preferenceExplicit) && apiValue(preferredId) === null;
        return apiValue(preferredId) === config.id || (!apiValue(preferenceExplicit) && config.is_default);
    }

    function isLocked(config: ListViewConfigInterface): boolean {
        return config.id === null || (config.scope === ListViewConfigScope.GLOBAL && !apiValue(canManageGlobal));
    }

    function canDeleteConfig(config: ListViewConfigInterface): boolean {
        if (config.id === null) return false;
        if (config.scope === ListViewConfigScope.GLOBAL) return apiValue(canManageGlobal);
        return apiValue(settings).employees_can_delete_listviews;
    }

    function setModalTitle(title: string): void {
        const modal = modalService.modals[modalService.modals.length - 1];
        if (modal) {
            modal.title = title;
            modal.headerIcon = 'material-symbols:tune';
        }
    }

    function applySectionDefaults(nextMode: DrawerMode): void {
        Object.assign(sections, sectionDefaults(nextMode));
    }

    function loadDraft(record: ListViewConfigInterface | null, nextMode: DrawerMode): void {
        mode.value = nextMode;
        currentRecord.value = record;
        const editingActive = (record?.id ?? null) === apiValue(activeId);
        const source =
            editingActive && apiValue(configApi.isDirty)
                ? apiValue(configApi.working)
                : (record?.configuration ?? createDefaultListViewConfig(liveColumns.value));
        draft.value = cloneListViewConfig(sanitizeListViewConfig(source, liveColumns.value));
        draftName.value =
            nextMode === 'duplicate'
                ? `${record?.name || t('LIST_VIEW_SYSTEM_DEFAULT')} (copy)`
                : nextMode === 'create'
                  ? ''
                  : record?.name || t('LIST_VIEW_SYSTEM_DEFAULT');
        draftDescription.value = record?.description ?? '';
        draftScope.value =
            nextMode === 'create' || nextMode === 'duplicate'
                ? props.props.preferGlobal && apiValue(canManageGlobal)
                    ? ListViewConfigScope.GLOBAL
                    : ListViewConfigScope.PERSONAL
                : (record?.scope ?? ListViewConfigScope.PERSONAL);
        setPersonalDefault.value = record?.id != null && apiValue(preferredId) === record.id;
        setGlobalDefault.value = Boolean(record?.is_default);
        includeCurrentQuery.value = nextMode === 'create';
        showAddFilter.value = false;
        if (nextMode === 'create' && includeCurrentQuery.value) applyCurrentQuery();
        editorSnapshot.value = JSON.stringify({
            name: draftName.value,
            description: draftDescription.value,
            scope: draftScope.value,
            configuration: draft.value,
        });
        applySectionDefaults(nextMode);
        view.value = 'editor';
        setModalTitle(
            nextMode === 'create'
                ? 'LIST_VIEW_CREATE_TITLE'
                : nextMode === 'duplicate'
                  ? 'LIST_VIEW_DUPLICATE_TITLE'
                  : nextMode === 'view'
                    ? 'LIST_VIEW_VIEW_TITLE'
                    : 'LIST_VIEW_EDIT_TITLE',
        );
        void nextTick(() => initSortables());
    }

    function applyCurrentQuery(): void {
        if (!includeCurrentQuery.value) return;
        draft.value.filters = { ...runtime.filters };
        draft.value.sort = runtime.sort;
        draft.value.perPage = runtime.perPage;
        if (runtime.search) draft.value.search = runtime.search;
    }

    function startCreate(): void {
        openMenu.value = null;
        loadDraft(null, 'create');
    }

    function startEdit(config: ListViewConfigInterface): void {
        openMenu.value = null;
        loadDraft(config, isLocked(config) ? 'view' : 'edit');
    }

    function startDuplicate(config: ListViewConfigInterface | null): void {
        openMenu.value = null;
        loadDraft(config, 'duplicate');
    }

    async function apply(id: number | null): Promise<void> {
        await select(id, { force: true });
        close();
    }

    async function setPreferredDefault(id: number | null): Promise<void> {
        await setPreferred(id);
    }

    async function removeConfig(config: ListViewConfigInterface): Promise<void> {
        if (!config.id) return;
        if (!window.confirm(t('LIST_VIEW_DELETE_CONFIRM', { name: config.name }))) return;
        await remove(config.id);
    }

    function onVisibilityChange(column: ListViewColumnConfig): void {
        if (!column.visible) column.quickFilter = false;
        syncQuickFilterOrder();
    }

    function onWidthChange(column: ListViewColumnConfig, value: string): void {
        if (value.trim() === '') {
            column.width = null;
            return;
        }
        const width = Number(value);
        column.width = Number.isFinite(width) ? Math.min(960, Math.max(64, Math.round(width))) : null;
    }

    function syncQuickFilterOrder(): void {
        const enabled = draft.value.columns.filter((column) => column.visible && column.quickFilter).map((column) => column.name);
        const kept = draft.value.quickFilterOrder.filter((name) => enabled.includes(name));
        for (const name of enabled) {
            if (!kept.includes(name)) kept.push(name);
        }
        draft.value.quickFilterOrder = kept;
    }

    function resetWidths(): void {
        draft.value.columns = draft.value.columns.map((column) => ({ ...column, width: null }));
    }

    function resetColumns(): void {
        const defaults = createDefaultListViewConfig(liveColumns.value);
        draft.value.columns = defaults.columns;
        draft.value.quickFilterOrder = defaults.quickFilterOrder;
    }

    function removeFilter(key: string): void {
        const next = { ...draft.value.filters };
        delete next[key];
        draft.value.filters = next;
    }

    function editFilter(key: string): void {
        if (editorReadOnly.value) return;
        const value = draft.value.filters[key];
        filterToAdd.value = key;
        filterValueToAdd.value = Array.isArray(value) ? value.join(', ') : String(value ?? '');
        showAddFilter.value = true;
    }

    function addFilter(): void {
        if (!filterToAdd.value || filterValueToAdd.value.trim() === '') return;
        draft.value.filters = { ...draft.value.filters, [filterToAdd.value]: filterValueToAdd.value.trim() };
        filterToAdd.value = '';
        filterValueToAdd.value = '';
        showAddFilter.value = false;
    }

    function initSortables(): void {
        columnSortable?.destroy();
        filterSortable?.destroy();
        if (sortableRootRef.value && !columnsLocked.value) {
            columnSortable = Sortable.create(sortableRootRef.value, {
                handle: '.drag-handle',
                animation: 180,
                ghostClass: 'list-view-config-ghost',
                chosenClass: 'list-view-config-chosen',
                dragClass: 'list-view-config-drag',
                onEnd(event) {
                    if (event.oldIndex == null || event.newIndex == null) return;
                    const next = [...draft.value.columns];
                    const [moved] = next.splice(event.oldIndex, 1);
                    if (!moved) return;
                    next.splice(event.newIndex, 0, moved);
                    draft.value.columns = next;
                },
            });
        }
        if (quickFilterSortableRef.value && !columnsLocked.value) {
            filterSortable = Sortable.create(quickFilterSortableRef.value, {
                handle: '.quick-filter-handle',
                animation: 180,
                ghostClass: 'list-view-config-ghost',
                chosenClass: 'list-view-config-chosen',
                dragClass: 'list-view-config-drag',
                onEnd(event) {
                    if (event.oldIndex == null || event.newIndex == null) return;
                    const next = [...draft.value.quickFilterOrder];
                    const [moved] = next.splice(event.oldIndex, 1);
                    if (!moved) return;
                    next.splice(event.newIndex, 0, moved);
                    draft.value.quickFilterOrder = next;
                },
            });
        }
    }

    async function save(): Promise<void> {
        if (!draftName.value.trim()) {
            sections.general = true;
            return;
        }
        const configuration = sanitizeListViewConfig(draft.value, liveColumns.value);
        if (mode.value === 'edit' && currentRecord.value?.id) {
            const updated = await updateRecord(currentRecord.value.id, {
                name: draftName.value,
                description: draftDescription.value,
                configuration,
                setPersonalDefault: setPersonalDefault.value,
                setGlobalDefault: setGlobalDefault.value,
            });
            if (updated) close();
            return;
        }

        const created = await persistNew({
            name: draftName.value || t('LIST_VIEW_UNTITLED'),
            description: draftDescription.value,
            scope: draftScope.value,
            configuration,
            setPersonalDefault: setPersonalDefault.value,
            setGlobalDefault: setGlobalDefault.value,
        });
        if (created) close();
    }

    async function saveAsNew(): Promise<void> {
        const created = await persistNew({
            name: `${draftName.value} (copy)`,
            description: draftDescription.value,
            scope: ListViewConfigScope.PERSONAL,
            configuration: draft.value,
            setPersonalDefault: setPersonalDefault.value,
        });
        if (created) close();
    }

    async function saveAsPersonal(): Promise<void> {
        await saveAsNew();
    }

    function editorDraftState(): string {
        return JSON.stringify({
            name: draftName.value,
            description: draftDescription.value,
            scope: draftScope.value,
            configuration: draft.value,
        });
    }

    function editorHasUnsavedChanges(): boolean {
        if (view.value !== 'editor' || editorReadOnly.value) return false;
        return editorDraftState() !== editorSnapshot.value;
    }

    function editorDiffersFromSaved(): boolean {
        if (view.value !== 'editor' || editorReadOnly.value) return false;
        if (mode.value !== 'edit' || !currentRecord.value) return editorHasUnsavedChanges();
        return (
            editorDraftState() !==
            JSON.stringify({
                name: currentRecord.value.name,
                description: currentRecord.value.description ?? '',
                scope: currentRecord.value.scope,
                configuration: sanitizeListViewConfig(currentRecord.value.configuration, liveColumns.value),
            })
        );
    }

    function cancel(): void {
        if (!contentVisible.value) {
            close();
            return;
        }
        if (editorHasUnsavedChanges() && !window.confirm(t('LIST_VIEW_DISCARD_CONFIRM'))) {
            return;
        }
        if (view.value === 'editor' && startMode === 'overview') {
            view.value = 'overview';
            setModalTitle('LIST_VIEW_MANAGE_TITLE');
            return;
        }
        close();
    }

    function close(): void {
        const modal = modalService.modals[modalService.modals.length - 1];
        if (modal) modalService.dismiss(modal, { type: ModalResultType.DISMISS });
    }

    function getData(): Record<string, unknown> {
        return {};
    }

    defineExpose({ getData });

    onMounted(async () => {
        applySectionDefaults(mode.value);
        try {
            await refresh();
        } catch {
            // Keep the configuration already available on the page.
        }
        if (mode.value === 'overview') {
            setModalTitle('LIST_VIEW_MANAGE_TITLE');
        } else if (mode.value === 'create') {
            startCreate();
        } else if (mode.value === 'duplicate') {
            startDuplicate(currentRecord.value);
        } else {
            startEdit(currentRecord.value ?? configApi.systemRecord());
        }
        ready.value = true;
        await nextTick();
        initSortables();
    });

    onBeforeUnmount(() => {
        columnSortable?.destroy();
        filterSortable?.destroy();
    });

    watch(
        () => [sections.columns, sections.filters],
        () => nextTick(() => initSortables()),
    );
</script>
