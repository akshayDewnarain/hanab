<template>
    <div class="relative h-full min-h-0">
        <div class="flex h-full min-h-0 flex-col">
            <nav
                v-if="locations.length > 0"
                class="flex shrink-0 flex-wrap gap-1.5 border-b border-list-border px-3 py-2"
                :aria-label="t('DASHBOARD_MAP_LIST')"
            >
                <button
                    v-for="location in locations"
                    :key="location.id"
                    type="button"
                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border px-2.5 text-xs font-medium transition-colors duration-200 motion-reduce:transition-none"
                    :class="selectedId === location.id ? 'border-primary bg-primary-light text-emphasis' : 'border-list-border text-list-text hover:border-primary'"
                    :aria-pressed="selectedId === location.id"
                    @click="selectLocation(location.id)"
                >
                    {{ location.name }}
                    <span class="text-list-text-muted tabular-nums">{{ location.employee_count }}</span>
                </button>
            </nav>
            <div class="min-h-0 flex-1">
                <div v-if="locations.length === 0" class="flex h-full flex-col items-center justify-center px-6 text-center">
                    <p class="text-sm font-medium text-list-text">{{ t('DASHBOARD_MAP_EMPTY') }}</p>
                    <p class="mt-1 max-w-sm text-sm text-list-text-muted">{{ t('DASHBOARD_MAP_EMPTY_HINT') }}</p>
                    <button
                        v-if="canManageLocations"
                        type="button"
                        class="mt-3 inline-flex h-9 cursor-pointer items-center rounded-lg border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text hover:border-primary hover:text-primary"
                        @click="emit('manage')"
                    >
                        {{ t('DASHBOARD_MAP_MANAGE') }}
                    </button>
                </div>
                <UiMap
                    v-else
                    :center="[52.15, 5.29]"
                    :fit-max-zoom="12"
                    :fit-padding="36"
                    :markers="markers"
                    :max-zoom="18"
                    :min-zoom="5"
                    :scroll-wheel-zoom="false"
                    :selected-id="selectedId"
                    :single-zoom="10"
                    :zoom="7"
                    @marker-click="selectLocation"
                >
                    <template #error>{{ t('DASHBOARD_MAP_ERROR') }}</template>
                </UiMap>
            </div>
        </div>
        <Teleport to="body">
            <div v-if="selected" class="fixed inset-0 z-[80] flex items-center justify-center p-4">
                <button
                    type="button"
                    class="absolute inset-0 cursor-pointer bg-slate-950/35"
                    :aria-label="t('DASHBOARD_MAP_CLOSE')"
                    @click="closeLocation"
                />
                <div
                    ref="dialog"
                    class="relative z-[1] flex max-h-[min(42rem,calc(100vh-2rem))] w-full max-w-[40rem] flex-col overflow-hidden rounded-2xl border border-list-border bg-list-surface text-list-text shadow-[0_28px_70px_-28px_rgba(15,23,42,0.55)]"
                    role="dialog"
                    aria-modal="true"
                    tabindex="-1"
                    :aria-label="selected.name"
                >
                    <header class="relative shrink-0 overflow-hidden bg-[linear-gradient(110deg,var(--color-list-surface)_42%,var(--color-header-fade,#f6f9fe)_100%)] px-5 pt-5 pb-4">
                        <svg class="pointer-events-none absolute inset-y-0 right-0 h-full w-[58%] max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" fill="var(--color-header-wave, #dceaf9)" opacity="0.5" />
                            <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" fill="var(--color-header-wave-deep, #c6ddf5)" opacity="0.38" />
                        </svg>
                        <div class="relative flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                                <Icon class="size-5" icon="material-symbols:location-on-outline-rounded" />
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="m-0 truncate text-xl font-semibold text-list-text">{{ selected.name }}</h3>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-light px-2 py-0.5 text-xs font-semibold text-success">
                                        <Icon class="size-3.5" icon="material-symbols:check-circle-rounded" aria-hidden="true" />
                                        {{ t('GENERAL_ACTIVE') }}
                                    </span>
                                </div>
                                <p v-if="selected.cluster_name" class="mt-1 flex items-center gap-1 text-sm text-list-text-muted">
                                    <Icon class="size-4 shrink-0" icon="material-symbols:location-on-outline-rounded" aria-hidden="true" />
                                    <span class="truncate">{{ selected.cluster_name }}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-list-text-muted hover:bg-list-row-hover hover:text-list-text"
                                :aria-label="t('DASHBOARD_MAP_CLOSE')"
                                @click="closeLocation"
                            >
                                <Icon class="size-5" icon="material-symbols:close-rounded" />
                            </button>
                        </div>
                    </header>
                    <div class="shrink-0 border-t border-list-border px-5 py-4">
                        <div class="flex w-full items-center gap-3 rounded-xl border border-list-border bg-list-surface px-3 py-2.5 sm:w-52">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                                <Icon class="size-5" icon="material-symbols:group-outline-rounded" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xl leading-6 font-semibold tabular-nums">{{ selected.employee_count }}</span>
                                <span class="block text-xs text-list-text-muted">{{ t('DASHBOARD_MAP_COLLEAGUES') }}</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-list-border px-5 py-3">
                        <h4 class="m-0 flex items-center gap-2 text-sm font-semibold">
                            <Icon class="size-4 text-primary" icon="material-symbols:group-outline-rounded" aria-hidden="true" />
                            {{ t('DASHBOARD_MAP_COLLEAGUES') }} ({{ selected.employee_count }})
                        </h4>
                        <label class="relative block w-full sm:w-56">
                            <span class="sr-only">{{ t('DASHBOARD_MAP_SEARCH') }}</span>
                            <Icon class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-list-text-muted" icon="material-symbols:search-rounded" aria-hidden="true" />
                            <input
                                v-model="colleagueQuery"
                                type="search"
                                class="h-9 w-full rounded-lg border border-list-border bg-list-surface pr-3 pl-8 text-sm text-list-text outline-none placeholder:text-list-text-muted focus:border-primary"
                                :placeholder="t('DASHBOARD_MAP_SEARCH')"
                            />
                        </label>
                    </div>
                    <div class="min-h-0 flex-1 overflow-auto">
                        <p v-if="panelLoading" class="px-5 py-4 text-sm text-list-text-muted">{{ t('DASHBOARD_MAP_LOADING') }}</p>
                        <p v-else-if="colleagues.length === 0" class="px-5 py-4 text-sm text-list-text-muted">{{ t('DASHBOARD_MAP_NONE_HERE') }}</p>
                        <p v-else-if="visibleRows.length === 0" class="px-5 py-4 text-sm text-list-text-muted">{{ t('DASHBOARD_MAP_NO_MATCH') }}</p>
                        <ul v-else class="m-0 list-none p-0">
                            <li v-for="colleague in visibleRows" :key="colleague.id" class="border-t border-list-border">
                                <button
                                    type="button"
                                    class="flex w-full cursor-pointer items-center gap-3 px-5 py-2.5 text-left hover:bg-list-row-hover"
                                    @click="emit('view', colleague.id)"
                                >
                                    <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-light text-[11px] font-bold text-emphasis">
                                        <img v-if="colleague.photo" :alt="colleague.name" class="size-full object-cover" :src="colleague.photo" />
                                        <span v-else>{{ colleague.initials }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-list-text">{{ colleague.name }}</span>
                                        <span v-if="colleague.role" class="block truncate text-xs text-list-text-muted">{{ colleague.role }}</span>
                                    </span>
                                    <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                                </button>
                            </li>
                        </ul>
                        <p v-if="!panelLoading && previewNote" class="px-5 py-2 text-xs text-list-text-muted">{{ previewNote }}</p>
                    </div>
                    <div class="shrink-0 p-4">
                        <button
                            type="button"
                            class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-primary-light text-sm font-semibold text-emphasis hover:brightness-95"
                            @click="emit('directory', selected.id)"
                        >
                            <Icon class="size-4" icon="material-symbols:group-outline-rounded" aria-hidden="true" />
                            {{ t('DASHBOARD_MAP_ALL') }}
                            <Icon class="size-4" icon="material-symbols:arrow-forward-rounded" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script lang="ts" setup>
    import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
    import { Icon } from '@iconify/vue';
    import { UiMap } from '@freelance/vue-ui/map';
    import '@freelance/vue-ui/map.css';
    import '@freelance/vue-ui/leaflet.css';
    import { useI18n } from 'vue-i18n';
    import { useAuthStore } from '@/stores/auth';
    import http from '@/utils/http';

    defineOptions({ name: 'DashboardLocationMap' });

    export type DashboardWorkLocation = {
        id: number;
        name: string;
        cluster_name?: string | null;
        latitude: number;
        longitude: number;
        employee_count: number;
    };

    const props = defineProps<{
        locations: DashboardWorkLocation[];
    }>();

    const emit = defineEmits<{
        view: [id: number];
        directory: [id: number];
        manage: [];
    }>();

    const { t } = useI18n();
    const auth = useAuthStore();
    const dialog = ref<HTMLElement | null>(null);
    const canManageLocations = computed(() => auth.hasPermission('update employee_locations'));
    const previewLimit = 100;
    const selectedId = ref<number | null>(null);
    const colleagueQuery = ref('');
    const colleagues = ref<Record<string, unknown>[]>([]);
    const panelLoading = ref(false);
    let colleagueRequest = 0;

    const markers = computed(() => {
        const seen = new Map<string, number>();
        return props.locations
            .filter((location) => Number.isFinite(location.latitude) && Number.isFinite(location.longitude))
            .map((location) => {
                const key = `${location.latitude.toFixed(5)}:${location.longitude.toFixed(5)}`;
                const overlap = seen.get(key) ?? 0;
                seen.set(key, overlap + 1);
                const angle = overlap * (Math.PI / 3);
                const shift = overlap * 0.002;
                return {
                    id: location.id,
                    latitude: location.latitude + (overlap ? Math.sin(angle) * shift : 0),
                    longitude: location.longitude + (overlap ? Math.cos(angle) * shift : 0),
                    label: location.name,
                    count: location.employee_count,
                };
            });
    });

    const selected = computed(() => props.locations.find((location) => location.id === selectedId.value) ?? null);

    const colleagueRows = computed(() => colleagues.value.map((colleague) => {
        const first = textOf(colleague.first_name);
        const last = textOf(colleague.last_name);
        const role = colleague.employee_role;
        const image = colleague.image;
        const photo = image && typeof image === 'object'
            ? textOf((image as { thumb_url?: unknown; url?: unknown }).thumb_url) || textOf((image as { url?: unknown }).url)
            : '';
        const stored = textOf(colleague.initials);
        return {
            id: Number(colleague.id),
            name: [first, last].filter(Boolean).join(' '),
            role: role && typeof role === 'object' ? textOf((role as { name?: unknown }).name) : '',
            initials: stored || `${first.charAt(0)}${last.charAt(0)}`.toUpperCase(),
            photo,
        };
    }));

    const visibleRows = computed(() => {
        const term = colleagueQuery.value.trim().toLowerCase();
        if (term === '') return colleagueRows.value;
        return colleagueRows.value.filter((row) => `${row.name} ${row.role}`.toLowerCase().includes(term));
    });

    function textOf(value: unknown): string {
        return typeof value === 'string' ? value.trim() : '';
    }

    const previewNote = computed(() => {
        const total = selected.value?.employee_count ?? 0;
        if (total <= colleagues.value.length) return '';
        return t('DASHBOARD_MAP_PREVIEW', { shown: colleagues.value.length, count: total });
    });

    async function loadColleagues(id: number): Promise<void> {
        const current = ++colleagueRequest;
        panelLoading.value = true;
        try {
            const response = await http.get<{ data: Record<string, unknown>[] }>('employees', {
                params: {
                    filter: { employee_location_id: id, is_active: 1 },
                    include: ['employeeRole'],
                    per_page: previewLimit,
                    page: 1,
                },
            });
            if (current !== colleagueRequest) return;
            colleagues.value = response.data.data ?? [];
        } catch {
            if (current !== colleagueRequest) return;
            colleagues.value = [];
        } finally {
            if (current === colleagueRequest) panelLoading.value = false;
        }
    }

    function selectLocation(id: string | number): void {
        const next = Number(id);
        colleagueQuery.value = '';
        selectedId.value = next;
        void loadColleagues(next);
    }

    function closeLocation(): void {
        selectedId.value = null;
        colleagueQuery.value = '';
    }

    function onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape' && selectedId.value !== null) closeLocation();
    }

    onMounted(() => {
        window.addEventListener('keydown', onKeydown);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('keydown', onKeydown);
        document.body.style.overflow = '';
    });

    watch(selectedId, async (id) => {
        document.body.style.overflow = id === null ? '' : 'hidden';
        if (id === null) return;
        await nextTick();
        dialog.value?.focus();
    });

    watch(
        () => props.locations,
        () => {
            if (selectedId.value !== null && !props.locations.some((location) => location.id === selectedId.value)) {
                selectedId.value = null;
            }
        },
    );
</script>
