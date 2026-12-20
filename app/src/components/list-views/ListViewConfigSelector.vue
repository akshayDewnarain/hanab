<template>
    <div ref="rootRef" class="relative min-w-0">
        <button
            type="button"
            class="list-view-config-trigger inline-flex h-8 max-w-[18rem] cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 text-[13px] text-list-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            :class="triggerClass"
            :aria-expanded="open"
            aria-haspopup="listbox"
            :title="displayName"
            @click="toggle"
            @keydown="onTriggerKeydown"
        >
            <Icon
                :icon="LIST_VIEW_SCOPE_ICON[activeScope]"
                class="size-4 shrink-0"
                :class="scopeIconTone(activeScope)"
                aria-hidden="true"
            />
            <span class="shrink-0 text-list-text-muted">{{ t('LIST_VIEW_LABEL') }}:</span>
            <span class="min-w-0 truncate font-semibold">{{ displayName }}</span>
            <Icon icon="material-symbols:expand-more-rounded" class="size-4 shrink-0 text-list-text-muted" />
        </button>

        <Teleport to="body">
        <div
            v-if="open"
            ref="menuRef"
            class="list-view-config-menu fixed z-[80] flex max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-list-border bg-list-surface shadow-[0_18px_40px_-24px_rgba(15,23,42,0.45)]"
            :style="menuStyle"
            role="listbox"
            @keydown="onMenuKeydown"
        >
            <div v-if="showSearch" class="border-b border-list-border px-3 py-2">
                <input
                    ref="searchRef"
                    v-model="query"
                    class="h-8 w-full rounded-lg border border-list-border bg-list-canvas px-2.5 text-sm text-list-text outline-none focus:border-primary"
                    :placeholder="t('LIST_VIEW_SEARCH')"
                    @keydown.stop
                />
            </div>
            <div class="max-h-[min(24rem,70vh)] overflow-y-auto py-1.5">
                <div
                    v-for="(group, index) in groups"
                    :key="group.id"
                    class="px-2"
                    :class="index > 0 ? 'mt-1 border-t border-list-border pt-1.5' : ''"
                >
                    <p class="px-2 pt-1 pb-1.5 text-[10px] font-semibold tracking-[0.08em] text-list-text-muted uppercase">
                        {{ group.label }}
                    </p>
                    <button
                        v-for="item in group.items"
                        :key="item.option"
                        type="button"
                        class="flex h-9 w-full cursor-pointer items-center gap-2.5 rounded-lg px-2 text-left text-sm text-list-text hover:bg-list-row-hover"
                        :class="rowClass(item.id, item.option)"
                        role="option"
                        :aria-selected="item.active"
                        @click="choose(item.id)"
                    >
                        <span
                            class="grid size-7 shrink-0 place-items-center rounded-full"
                            :class="listViewScopeIconClass(item.kind)"
                        >
                            <Icon :icon="LIST_VIEW_SCOPE_ICON[item.kind]" class="size-3.5" aria-hidden="true" />
                        </span>
                        <span
                            class="min-w-0 flex-1 truncate"
                            :class="item.active ? 'font-semibold' : ''"
                            :title="item.name"
                        >
                            {{ item.name }}
                        </span>
                        <span class="flex w-10 shrink-0 items-center justify-end gap-1">
                            <Icon
                                v-if="item.preferred"
                                icon="material-symbols:star-outline-rounded"
                                class="size-4 text-list-view-default"
                                :aria-label="t('LIST_VIEW_DEFAULT')"
                            />
                            <Icon
                                v-if="item.active"
                                icon="material-symbols:check-rounded"
                                class="size-4 text-primary"
                                :aria-label="t('LIST_VIEW_ACTIVE')"
                            />
                        </span>
                    </button>
                </div>

                <div class="mt-1 border-t border-list-border px-2 pt-1.5">
                    <button
                        v-if="canCreate"
                        type="button"
                        class="flex h-9 w-full cursor-pointer items-center gap-2.5 rounded-lg px-2 text-left text-sm font-medium text-primary hover:bg-list-row-hover"
                        :class="highlightId === 'create' ? 'bg-list-row-hover' : ''"
                        @click="emitAction('create')"
                    >
                        <Icon icon="material-symbols:add-rounded" class="size-4 shrink-0" aria-hidden="true" />
                        {{ t('LIST_VIEW_CREATE') }}
                    </button>
                    <button
                        type="button"
                        class="flex h-9 w-full cursor-pointer items-center gap-2.5 rounded-lg px-2 text-left text-sm text-list-text hover:bg-list-row-hover"
                        :class="highlightId === 'manage' ? 'bg-list-row-hover' : ''"
                        @click="emitAction('manage')"
                    >
                        <Icon icon="material-symbols:tune" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                        {{ t('LIST_VIEW_MANAGE') }}
                    </button>
                </div>
            </div>
        </div>
        </Teleport>
    </div>
</template>

<script lang="ts" setup>
    import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';
    import {
        LIST_VIEW_SCOPE_ICON,
        listViewScopeIconClass,
        type ListViewConfigKind,
    } from '@/modules/utils/listViewConfigUi';

    type MenuItem = {
        id: number | null;
        option: string;
        name: string;
        kind: ListViewConfigKind;
        preferred: boolean;
        active: boolean;
    };

    const props = defineProps<{
        activeId: number | null;
        activeName: string | null;
        activeScope: ListViewConfigKind;
        preferredId: number | null;
        preferenceExplicit: boolean;
        canCreate: boolean;
        globalConfigs: ListViewConfigInterface[];
        personalConfigs: ListViewConfigInterface[];
    }>();

    const emit = defineEmits<{
        select: [id: number | null];
        create: [];
        manage: [];
    }>();

    const { t } = useI18n();
    const open = ref(false);
    const query = ref('');
    const highlightId = ref<string | null>(null);
    const rootRef = ref<HTMLElement | null>(null);
    const menuRef = ref<HTMLElement | null>(null);
    const searchRef = ref<HTMLInputElement | null>(null);
    const menuStyle = ref<Record<string, string>>({});
    const displayName = computed(() => props.activeName || t('LIST_VIEW_SYSTEM_DEFAULT'));
    const showSearch = computed(() => props.globalConfigs.length + props.personalConfigs.length >= 6);
    const filteredGlobal = computed(() => filterConfigs(props.globalConfigs));
    const filteredPersonal = computed(() => filterConfigs(props.personalConfigs));
    const groups = computed(() => {
        const next: { id: string; label: string; items: MenuItem[] }[] = [];
        if (filteredGlobal.value.length) {
            next.push({
                id: 'global',
                label: t('LIST_VIEW_GROUP_GLOBAL'),
                items: filteredGlobal.value.map((config) => menuItem(config.id, config.name, 'global')),
            });
        }
        if (filteredPersonal.value.length) {
            next.push({
                id: 'personal',
                label: t('LIST_VIEW_GROUP_PERSONAL'),
                items: filteredPersonal.value.map((config) => menuItem(config.id, config.name, 'personal')),
            });
        }
        if (!query.value.trim() || t('LIST_VIEW_SYSTEM_DEFAULT').toLowerCase().includes(query.value.trim().toLowerCase())) {
            next.push({
                id: 'system',
                label: t('LIST_VIEW_GROUP_SYSTEM'),
                items: [menuItem(null, t('LIST_VIEW_SYSTEM_DEFAULT'), 'system')],
            });
        }
        return next;
    });
    const triggerClass = computed(() => {
        const tint =
            props.activeScope === 'global'
                ? '!bg-list-view-global-bg'
                : props.activeScope === 'personal'
                  ? '!bg-list-view-personal-bg'
                  : '!bg-list-view-system-bg';
        return [tint, open.value ? 'border-primary' : 'border-list-border'];
    });
    const optionIds = computed(() => [
        ...groups.value.flatMap((group) => group.items.map((item) => item.option)),
        ...(props.canCreate ? ['create'] : []),
        'manage',
    ]);

    function optionId(id: number | null): string {
        return id == null ? 'system' : String(id);
    }

    function menuItem(id: number | null, name: string, kind: ListViewConfigKind): MenuItem {
        return {
            id,
            option: optionId(id),
            name,
            kind,
            preferred: props.preferredId === id && (id !== null || props.preferenceExplicit),
            active: props.activeId === id,
        };
    }

    function scopeIconTone(kind: ListViewConfigKind): string {
        if (kind === 'global') return 'text-list-view-global-fg';
        if (kind === 'personal') return 'text-list-view-personal-fg';
        return 'text-list-view-system-fg';
    }

    function filterConfigs(configs: ListViewConfigInterface[]): ListViewConfigInterface[] {
        const needle = query.value.trim().toLowerCase();
        if (!needle) return configs;
        return configs.filter((config) => config.name.toLowerCase().includes(needle));
    }

    function rowClass(id: number | null, option: string): string {
        if (props.activeId === id) return 'bg-list-view-global-bg font-semibold';
        if (highlightId.value === option) return 'bg-list-row-hover';
        return '';
    }

    function updateMenuPosition(): void {
        const rect = rootRef.value?.getBoundingClientRect();
        if (!rect) return;
        const width = Math.min(304, window.innerWidth - 32);
        const left = Math.min(Math.max(16, rect.left), window.innerWidth - width - 16);
        menuStyle.value = {
            top: `${rect.bottom + 6}px`,
            left: `${left}px`,
            width: `${width}px`,
        };
    }

    function toggle(): void {
        open.value = !open.value;
        if (open.value) {
            query.value = '';
            highlightId.value = optionId(props.activeId);
            void nextTick(() => {
                updateMenuPosition();
                searchRef.value?.focus();
            });
        }
    }

    function choose(id: number | null): void {
        open.value = false;
        emit('select', id);
    }

    function emitAction(action: 'create' | 'manage'): void {
        open.value = false;
        if (action === 'create') emit('create');
        else emit('manage');
    }

    function moveHighlight(step: number): void {
        const ids = optionIds.value;
        if (!ids.length) return;
        const current = highlightId.value ? ids.indexOf(highlightId.value) : -1;
        const next = current < 0 ? 0 : (current + step + ids.length) % ids.length;
        highlightId.value = ids[next] ?? null;
    }

    function activateHighlight(): void {
        if (highlightId.value === 'create') emitAction('create');
        else if (highlightId.value === 'manage') emitAction('manage');
        else if (highlightId.value === 'system') choose(null);
        else if (highlightId.value) choose(Number(highlightId.value));
    }

    function onTriggerKeydown(event: KeyboardEvent): void {
        if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            if (!open.value) toggle();
            else if (event.key === 'ArrowDown') moveHighlight(1);
            else activateHighlight();
        } else if (event.key === 'Escape') {
            open.value = false;
        }
    }

    function onMenuKeydown(event: KeyboardEvent): void {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            moveHighlight(1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            moveHighlight(-1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            activateHighlight();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            open.value = false;
        }
    }

    function onDocumentClick(event: MouseEvent): void {
        const target = event.target as Node;
        if (!rootRef.value?.contains(target) && !menuRef.value?.contains(target)) {
            open.value = false;
        }
    }

    onMounted(() => {
        document.addEventListener('click', onDocumentClick);
        window.addEventListener('resize', updateMenuPosition);
        window.addEventListener('scroll', updateMenuPosition, true);
    });
    onBeforeUnmount(() => {
        document.removeEventListener('click', onDocumentClick);
        window.removeEventListener('resize', updateMenuPosition);
        window.removeEventListener('scroll', updateMenuPosition, true);
    });
</script>
