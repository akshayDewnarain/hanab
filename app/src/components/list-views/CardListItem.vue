<template>
    <article
        v-if="profile"
        class="colleague-card group @container flex h-full flex-col rounded-xl border border-list-border bg-list-surface shadow-sm transition-[border-color,box-shadow] duration-150 ease-out motion-reduce:transition-none hover:border-[color-mix(in_srgb,var(--color-primary)_28%,var(--color-list-border))] hover:shadow-md"
        :class="{ 'cursor-pointer': !disableNavigation }"
        @click="onCardClick"
    >
        <div class="flex items-center gap-3 px-4 pt-4">
            <div class="relative flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-full border border-list-border bg-primary-light text-sm font-semibold text-primary">
                <Icon v-if="!avatarInitials" class="size-6" icon="material-symbols:person-outline-rounded" aria-hidden="true" />
                <span v-else-if="!showPhoto || !photoReady">{{ avatarInitials }}</span>
                <img
                    v-if="showPhoto"
                    :alt="title"
                    :src="imageUrl ?? undefined"
                    class="absolute inset-0 size-full object-cover transition-opacity duration-200 motion-reduce:transition-none"
                    :class="photoReady ? 'opacity-100' : 'opacity-0'"
                    loading="lazy"
                    @load="photoReady = true"
                    @error="photoFailed = true"
                />
            </div>
            <div class="min-w-0">
                <h3 class="m-0 text-base font-semibold leading-tight break-words text-list-text">{{ title || '—' }}</h3>
                <p v-if="profileRole" class="m-0 mt-0.5 truncate text-sm text-list-text-muted">{{ profileRole }}</p>
                <p v-if="profileLocation" class="m-0 mt-0.5 inline-flex max-w-full items-center gap-1 text-sm text-list-text-muted">
                    <Icon class="size-3.5 shrink-0" icon="material-symbols:location-on-outline-rounded" aria-hidden="true" />
                    <span class="truncate">{{ profileLocation }}</span>
                </p>
            </div>
        </div>

        <div v-if="badgeRows.length" class="mt-3 grid grid-cols-1 gap-3 border-t border-list-border px-4 py-3 @min-[22rem]:grid-cols-2">
            <section
                v-for="(row, index) in badgeRows"
                :key="row.key"
                class="min-w-0"
                :class="index > 0 ? '@min-[22rem]:border-l @min-[22rem]:border-list-border @min-[22rem]:pl-3' : ''"
            >
                <h4 class="m-0 flex items-center gap-1.5 text-xs font-medium text-list-text-muted">
                    <Icon class="size-3.5" :icon="row.icon ?? 'material-symbols:label-outline-rounded'" aria-hidden="true" />
                    {{ row.label }}
                </h4>
                <p v-if="row.warning" class="m-0 mt-1.5 text-xs text-list-text-muted">{{ row.warning }}</p>
                <div v-else class="mt-1.5 flex flex-wrap gap-1">
                    <ColorLabel
                        v-for="(badge, badgeIndex) in visibleBadges(row)"
                        :key="`${row.key}-${badgeIndex}`"
                        :label="badge.label"
                        :description="badge.description"
                        :background-color="badge.chipStyle?.backgroundColor"
                        :text-color="badge.chipStyle?.color"
                        :border-color="badge.chipStyle?.borderColor"
                    />
                    <button
                        v-if="hiddenBadgeCount(row) > 0"
                        type="button"
                        class="cursor-pointer text-xs font-semibold text-emphasis"
                        @click.stop="expandedBadges[row.key] = true"
                    >
                        {{ t('EMPLOYEE_CARD_MORE', { count: hiddenBadgeCount(row) }) }}
                    </button>
                </div>
            </section>
        </div>

        <div v-if="showFooter" class="mt-auto flex items-center justify-between gap-2 border-t border-list-border px-4 py-2.5">
            <div class="flex min-w-0 flex-wrap items-center gap-1">
                <a
                    v-if="businessEmail"
                    class="inline-flex h-8 items-center gap-1 rounded-md px-1.5 text-sm text-list-text-muted hover:bg-list-canvas hover:text-primary focus-visible:outline-2 focus-visible:outline-primary"
                    :href="`mailto:${businessEmail}`"
                    :aria-label="t('EMPLOYEE_CARD_EMAIL')"
                    @click.stop
                >
                    <Icon class="size-4" icon="material-symbols:mail-outline-rounded" aria-hidden="true" />
                    {{ t('EMPLOYEE_CARD_EMAIL') }}
                </a>
                <a
                    v-if="businessPhone"
                    class="inline-flex h-8 items-center gap-1 rounded-md px-1.5 text-sm text-list-text-muted hover:bg-list-canvas hover:text-primary focus-visible:outline-2 focus-visible:outline-primary"
                    :href="`tel:${businessPhone}`"
                    :aria-label="t('EMPLOYEE_CALL')"
                    @click.stop
                >
                    <Icon class="size-4" icon="material-symbols:call-outline-rounded" aria-hidden="true" />
                    {{ t('EMPLOYEE_CALL') }}
                </a>
            </div>
            <button
                type="button"
                class="inline-flex h-8 shrink-0 cursor-pointer items-center gap-1 text-sm font-semibold text-primary focus-visible:outline-2 focus-visible:outline-primary"
            >
                {{ t('CARD_LIST_VIEW_DETAIL') }}
                <Icon class="size-4 transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transition-none" icon="material-symbols:arrow-forward-rounded" aria-hidden="true" />
            </button>
        </div>
    </article>
    <article
        v-else
        class="group relative flex h-full flex-col overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg"
        :class="{ 'cursor-pointer': !disableNavigation }"
        role="button"
        tabindex="0"
        @click="onCardClick"
        @keydown.enter.prevent="onCardClick"
    >
        <div class="px-4 py-3" :style="headerGradientStyle">
            <h3 class="text-center text-base font-semibold leading-snug text-white drop-shadow-sm">
                <span class="line-clamp-2">{{ title || '—' }}</span>
            </h3>
        </div>

        <div class="flex flex-1 flex-col px-5 pb-5 pt-5">
            <div class="mb-4 flex justify-center">
                <div
                    v-if="imageUrl"
                    class="size-32 overflow-hidden rounded-full border-4 border-slate-100 bg-white shadow-md ring-2 ring-slate-100"
                >
                    <img :src="imageUrl" :alt="title" class="size-full object-cover" loading="lazy" />
                </div>
                <div
                    v-else
                    class="flex size-32 items-center justify-center rounded-full border-4 border-slate-100 bg-gradient-to-br from-slate-100 to-slate-200 shadow-md ring-2 ring-slate-100"
                >
                    <Icon class="size-14 text-slate-400" icon="material-symbols:person-rounded" />
                </div>
            </div>

            <div
                v-if="subtitle"
                class="mb-5 flex items-center justify-center gap-2 rounded-lg border border-slate-100 bg-slate-50/90 px-3 py-2"
            >
                <span
                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/12 text-[var(--color-primary)]"
                >
                    <Icon class="size-4" icon="material-symbols:mail-outline-rounded" />
                </span>
                <span class="truncate text-sm font-medium text-slate-700">{{ subtitle }}</span>
            </div>

            <dl v-if="visibleRows.length" class="min-h-0 flex-1 space-y-2">
                <div
                    v-for="row in visibleRows"
                    :key="row.key"
                    class="flex items-start gap-3 rounded-lg border border-transparent px-1 py-1.5 transition-colors group-hover:border-slate-50"
                >
                    <span
                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-[var(--color-primary)]/10 text-[var(--color-primary)]"
                    >
                        <Icon :icon="row.icon ?? 'material-symbols:info-outline-rounded'" class="size-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            {{ row.label }}
                        </dt>
                        <dd class="mt-0.5 text-sm font-medium leading-snug text-slate-800">
                            <span v-if="row.warning" class="text-sm font-medium leading-snug text-amber-800">
                                {{ row.warning }}
                            </span>
                            <div v-else-if="row.type === 'badges' && row.badges?.length" class="flex flex-wrap gap-1.5">
                                <ColorLabel
                                    v-for="(badge, index) in row.badges"
                                    :key="`${row.key}-${index}`"
                                    :label="badge.label"
                                    :description="badge.description"
                                    :background-color="badge.chipStyle?.backgroundColor ?? 'color-mix(in srgb, var(--color-primary) 8%, white)'"
                                    :text-color="badge.chipStyle?.color ?? 'var(--color-primary)'"
                                    :border-color="badge.chipStyle?.borderColor ?? 'color-mix(in srgb, var(--color-primary) 20%, white)'"
                                />
                            </div>
                            <span v-else class="break-words">{{ row.text }}</span>
                        </dd>
                    </div>
                </div>
            </dl>

            <div v-if="showFooter" class="mt-5 flex items-center justify-center border-t border-dashed border-slate-200 pt-4">
                <span
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-primary)] transition-colors group-hover:gap-2.5"
                >
                    {{ t('CARD_LIST_VIEW_DETAIL') }}
                    <Icon
                        class="size-4 transition-transform group-hover:translate-x-0.5"
                        icon="material-symbols:arrow-forward-rounded"
                    />
                </span>
            </div>
        </div>
    </article>
</template>

<script lang="ts" setup>
    import { computed, reactive, ref, watch } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import { ColorLabel } from '@freelance/vue-ui';
    import type { CardListFieldConfig } from '@/modules/types/support/list-views/CardListConfig.ts';
    import type { TableColumnInterface } from '@/modules/types/support/list-views/TableColumnInterface.ts';
    import {
        formatCardFieldValue,
        isEmptyFieldValue,
        normalizeToColoredBadges,
        type CardListBadge,
        resolveCardHeaderColor,
        resolveCardImageUrl,
        resolveCardSubtitle,
        resolveCardTitle,
    } from '@/modules/utils/cardListView.ts';
    import type { CardListConfig } from '@/modules/types/support/list-views/CardListConfig.ts';

    const props = withDefaults(
        defineProps<{
            item: Record<string, unknown>;
            cardConfig: CardListConfig;
            fields: CardListFieldConfig[];
            columnsByName: Record<string, TableColumnInterface>;
            disableNavigation?: boolean;
            showFooter?: boolean;
            getColumnValue: (item: unknown, col: TableColumnInterface) => unknown;
            convertToString: (value: unknown) => string;
        }>(),
        {
            disableNavigation: false,
            showFooter: true,
        },
    );

    const emit = defineEmits<{
        (e: 'click'): void;
        (e: 'view'): void;
    }>();

    const { t, te } = useI18n();

    const title = computed(() => resolveCardTitle(props.item, props.cardConfig));
    const subtitle = computed(() => resolveCardSubtitle(props.item, props.cardConfig));
    const imageUrl = computed(() => resolveCardImageUrl(props.item, props.cardConfig));
    const photoFailed = ref(false);
    const photoReady = ref(false);
    const showPhoto = computed(() => Boolean(imageUrl.value) && !photoFailed.value);
    watch(imageUrl, () => {
        photoFailed.value = false;
        photoReady.value = false;
    });
    const headerColor = computed(() => resolveCardHeaderColor(props.item, props.cardConfig));

    const headerGradientStyle = computed(() => ({
        background: `linear-gradient(135deg, ${headerColor.value} 0%, color-mix(in srgb, ${headerColor.value} 78%, #0f172a) 100%)`,
    }));

    type DisplayRow = {
        key: string;
        label: string;
        icon?: string;
        type?: CardListFieldConfig['type'];
        text?: string;
        href?: string;
        badges?: CardListBadge[];
        warning?: string;
    };

    const profile = computed(() => props.cardConfig.variant === 'profile');

    function withCategoryTips(raw: unknown, badges: CardListBadge[], fieldKey: string): CardListBadge[] {
        if (!Array.isArray(raw)) return badges;
        const prefix = fieldKey === 'certificates' ? 'CERTIFICATE_CATEGORY' : fieldKey === 'skills' ? 'SKILL_CATEGORY' : '';
        if (!prefix) return badges;
        const records = raw.filter((item): item is Record<string, unknown> => Boolean(item) && typeof item === 'object');
        return badges.map((badge) => {
            const record = records.find((item) => {
                const code = typeof item.code === 'string' ? item.code.trim() : '';
                const name = typeof item.name === 'string' ? item.name.trim() : '';
                return badge.label === code || badge.label === name;
            });
            if (badge.description?.trim() && !(fieldKey === 'certificates' && isExpired(record))) return badge;
            const expired = fieldKey === 'certificates' && isExpired(record);
            const next = expired
                ? {
                      ...badge,
                      chipStyle: {
                          backgroundColor: 'var(--color-list-canvas)',
                          color: 'var(--color-list-text-muted)',
                          borderColor: 'var(--color-list-border)',
                      },
                  }
                : badge;
            const category = typeof record?.category === 'string' ? record.category.trim() : '';
            if (!category) return next;
            const key = `${prefix}_${category.toUpperCase()}`;
            return te(key) ? { ...next, description: t(key) } : next;
        });
    }
    const expandedBadges = reactive<Record<string, boolean>>({});
    const badgeLimit = computed(() => props.cardConfig.profileBadgeLimit ?? 6);

    const visibleRows = computed((): DisplayRow[] => {
        const rows: DisplayRow[] = [];

        for (const field of props.fields) {
            const column = field.columnName ? props.columnsByName[field.columnName] : undefined;
            let raw: unknown;

            if (field.badgeKey && field.key in props.item) {
                raw = props.item[field.key];
            } else if (column) {
                raw = props.getColumnValue(props.item, column);
            } else {
                raw = props.item[field.key];
            }

            const labelKey = field.label ?? column?.label ?? `GENERAL_${field.key.toUpperCase()}`;
            const label = t(labelKey);
            const isEmpty = isEmptyFieldValue(raw);

            if (isEmpty && field.hideEmpty !== false) {
                continue;
            }

            if (isEmpty && field.emptyWarningKey) {
                rows.push({
                    key: field.key,
                    label,
                    icon: field.icon,
                    warning: t(field.emptyWarningKey),
                });
                continue;
            }

            if (field.type === 'badges') {
                const badges = withCategoryTips(raw, normalizeToColoredBadges(raw, field.badgeKey ?? 'name'), field.key);
                if (!badges.length && field.hideEmpty !== false) {
                    continue;
                }
                if (!badges.length && field.emptyWarningKey) {
                    rows.push({
                        key: field.key,
                        label,
                        icon: field.icon,
                        warning: t(field.emptyWarningKey),
                    });
                    continue;
                }
                rows.push({ key: field.key, label, icon: field.icon, type: 'badges', badges });
                continue;
            }

            const text = formatCardFieldValue(raw, field, {
                t,
                convertToString: props.convertToString,
            });

            if ((text == null || text === '') && field.hideEmpty !== false) {
                continue;
            }

            rows.push({
                key: field.key,
                label,
                icon: field.icon,
                type: field.type,
                text: text ?? '—',
                href: text && text !== '—' ? fieldHref(field.key, text) : undefined,
            });
        }

        return rows;
    });

    const badgeRows = computed(() => visibleRows.value.filter((row) => row.type === 'badges' || row.warning));
    const profileRole = computed(() => textFor(props.cardConfig.profileRoleField));
    const profileLocation = computed(() => textFor(props.cardConfig.profileLocationField));
    const avatarInitials = computed(() => {
        const fromName = title.value
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => Array.from(part)[0]?.toLocaleUpperCase('nl') ?? '')
            .join('');
        if (fromName) return fromName;
        const stored = typeof props.item.initials === 'string' ? props.item.initials : '';
        return Array.from(stored)
            .filter((character) => /\p{L}/u.test(character))
            .slice(0, 2)
            .join('')
            .toLocaleUpperCase('nl');
    });

    const businessEmail = computed(() => contactValue('business_email'));
    const businessPhone = computed(() => contactValue('business_phone'));

    function contactValue(key: 'business_email' | 'business_phone'): string {
        const value = props.item[key];
        return typeof value === 'string' ? value.trim() : '';
    }

    function isExpired(record: Record<string, unknown> | undefined): boolean {
        const raw = record?.expires_at;
        if (typeof raw !== 'string' || raw.trim() === '') return false;
        const time = Date.parse(raw);
        return Number.isFinite(time) && time < Date.now();
    }

    function textFor(key: string | undefined): string {
        if (!key) return '';
        const row = visibleRows.value.find((item) => item.key === key && item.text);
        return row?.text && row.text !== '—' ? row.text : '';
    }

    function fieldHref(key: string, text: string | null): string | undefined {
        if (!text) return undefined;
        if (key === 'email' || key === 'business_email') return `mailto:${text}`;
        if (key === 'phone' || key === 'business_phone') return `tel:${text}`;
        return undefined;
    }

    function visibleBadges(row: DisplayRow): CardListBadge[] {
        const badges = row.badges ?? [];
        if (expandedBadges[row.key]) return badges;
        return badges.slice(0, badgeLimit.value);
    }

    function hiddenBadgeCount(row: DisplayRow): number {
        if (expandedBadges[row.key]) return 0;
        return Math.max(0, (row.badges?.length ?? 0) - badgeLimit.value);
    }

    function onCardClick(): void {
        if (props.disableNavigation) {
            return;
        }
        emit('click');
    }
</script>

<style scoped>
    .colleague-card {
        animation: colleague-card-in 220ms ease both;
    }

    @keyframes colleague-card-in {
        from {
            opacity: 0;
            transform: translateY(6px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .colleague-card {
            animation: none;
        }
    }
</style>
