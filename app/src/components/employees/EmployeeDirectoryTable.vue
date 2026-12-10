<template>
    <div>
        <div class="hidden md:block">
            <div
                class="grid grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto] items-center gap-3 border-b border-list-border bg-list-canvas px-4 py-2 text-xs font-semibold text-list-text-muted xl:grid-cols-[minmax(12rem,1.2fr)_minmax(8rem,1fr)_minmax(8rem,1fr)_minmax(10rem,0.9fr)_auto]"
            >
                <span>{{ t('DIRECTORY_COLUMN_COLLEAGUE') }}</span>
                <span>{{ t('DIRECTORY_COLUMN_EXPERTISE') }}</span>
                <span class="hidden xl:block">{{ t('DIRECTORY_COLUMN_CERTIFICATES') }}</span>
                <span class="hidden xl:block">{{ t('DIRECTORY_COLUMN_CONTACT') }}</span>
                <span class="text-right">{{ t('DIRECTORY_COLUMN_ACTIONS') }}</span>
            </div>
            <article
                v-for="row in rows"
                :key="row.id"
                class="grid h-[5.25rem] grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto] items-center gap-3 overflow-hidden border-b border-list-border px-4 transition-colors duration-150 last:border-b-0 hover:bg-primary-light/40 motion-reduce:transition-none xl:grid-cols-[minmax(12rem,1.15fr)_minmax(9rem,1fr)_minmax(9rem,1fr)_minmax(13rem,1.05fr)_auto]"
            >
                <button type="button" class="flex min-w-0 cursor-pointer items-center gap-3 text-left" @click="emit('view', row.id)">
                    <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-light text-xs font-bold text-emphasis">
                        <img v-if="row.photo && !failedPhotos.has(row.id)" :alt="row.name" class="size-full object-cover" :src="row.photo" @error="failedPhotos.add(row.id)" />
                        <Icon v-else-if="!row.name" class="size-5" icon="material-symbols:person-rounded" aria-hidden="true" />
                        <span v-else>{{ row.initials }}</span>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm leading-5 font-semibold text-list-text">{{ row.name || t('DIRECTORY_COLUMN_COLLEAGUE') }}</span>
                        <span class="block h-4 truncate text-xs leading-4 text-list-text-muted">{{ row.role }}</span>
                        <span class="flex h-4 items-center gap-1 text-xs leading-4 text-list-text-muted">
                            <Icon v-if="row.location" class="size-3.5 shrink-0" icon="material-symbols:location-on-outline-rounded" aria-hidden="true" />
                            <span class="truncate">{{ row.location }}</span>
                        </span>
                    </span>
                </button>

                <div class="flex h-14 min-w-0 flex-col justify-center gap-1 overflow-hidden">
                    <p v-if="row.skills.length === 0" class="m-0 truncate text-xs text-list-text-muted">{{ t('DIRECTORY_NO_SKILLS') }}</p>
                    <template v-else>
                        <span
                            class="inline-flex h-6 max-w-full items-center gap-1 self-start rounded-full border px-2 text-[11px] font-medium"
                            :class="badgeClass(row.skills[0])"
                            :style="row.skills[0].matched ? undefined : row.skills[0].style"
                            :title="row.skills[0].label"
                        >
                            <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:psychology-alt-outline-rounded" aria-hidden="true" />
                            <span class="truncate">{{ row.skills[0].label }}</span>
                        </span>
                        <span v-if="row.skills.length > 1" class="inline-flex h-6 max-w-full items-center gap-1 self-start">
                            <span
                                class="inline-flex h-6 min-w-0 items-center gap-1 rounded-full border px-2 text-[11px] font-medium"
                                :class="badgeClass(row.skills[1])"
                                :style="row.skills[1].matched ? undefined : row.skills[1].style"
                                :title="row.skills[1].label"
                            >
                                <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:psychology-alt-outline-rounded" aria-hidden="true" />
                                <span class="truncate">{{ row.skills[1].label }}</span>
                            </span>
                            <span v-if="row.skills.length > 2" class="shrink-0 rounded-full bg-list-canvas px-1.5 py-0.5 text-[11px] font-semibold text-list-text-muted" :title="extraLabels(row.skills)">
                                {{ t('DIRECTORY_MORE', { count: row.skills.length - 2 }) }}
                            </span>
                        </span>
                    </template>
                </div>

                <div class="hidden h-14 min-w-0 flex-col justify-center gap-1 overflow-hidden xl:flex">
                    <p v-if="row.certificates.length === 0" class="m-0 truncate text-xs text-list-text-muted">{{ t('DIRECTORY_NO_CERTIFICATES') }}</p>
                    <template v-else>
                        <span
                            class="inline-flex h-6 max-w-full items-center gap-1 self-start rounded-full border border-transparent px-2 text-[11px] font-medium"
                            :class="badgeClass(row.certificates[0])"
                            :style="row.certificates[0].expired ? undefined : row.certificates[0].style"
                            :title="row.certificates[0].expired ? t('DIRECTORY_CERTIFICATE_EXPIRED') : row.certificates[0].label"
                        >
                            <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:verified-outline-rounded" aria-hidden="true" />
                            <span class="truncate">{{ row.certificates[0].label }}</span>
                        </span>
                        <span v-if="row.certificates.length > 1" class="inline-flex h-6 max-w-full items-center gap-1 self-start">
                            <span
                                class="inline-flex h-6 min-w-0 items-center gap-1 rounded-full border border-transparent px-2 text-[11px] font-medium"
                                :class="badgeClass(row.certificates[1])"
                                :style="row.certificates[1].expired ? undefined : row.certificates[1].style"
                                :title="row.certificates[1].expired ? t('DIRECTORY_CERTIFICATE_EXPIRED') : row.certificates[1].label"
                            >
                                <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:verified-outline-rounded" aria-hidden="true" />
                                <span class="truncate">{{ row.certificates[1].label }}</span>
                            </span>
                            <span v-if="row.certificates.length > 2" class="shrink-0 rounded-full bg-list-canvas px-1.5 py-0.5 text-[11px] font-semibold text-list-text-muted" :title="extraLabels(row.certificates)">
                                {{ t('DIRECTORY_MORE', { count: row.certificates.length - 2 }) }}
                            </span>
                        </span>
                    </template>
                </div>

                <div class="hidden min-w-0 items-center gap-3 xl:flex">
                    <div class="min-w-0 flex-1">
                        <a
                            v-if="row.email"
                            class="flex h-5 items-center gap-1.5 text-xs text-list-text hover:text-emphasis"
                            :href="`mailto:${row.email}`"
                        >
                            <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:mail-outline-rounded" aria-hidden="true" />
                            <span class="truncate">{{ row.email }}</span>
                        </a>
                        <span v-else class="block h-5"></span>
                        <a
                            v-if="row.phone"
                            class="flex h-5 items-center gap-1.5 text-xs text-list-text hover:text-emphasis"
                            :href="`tel:${row.phone}`"
                        >
                            <Icon class="size-3.5 shrink-0 text-list-text-muted" icon="material-symbols:call-outline-rounded" aria-hidden="true" />
                            <span class="truncate">{{ row.phone }}</span>
                        </a>
                        <span v-else class="block h-5"></span>
                    </div>
                    <span
                        class="inline-flex h-6 shrink-0 items-center gap-1 rounded-full px-2 text-[11px] font-semibold"
                        :class="row.active ? 'bg-success-light text-success' : 'bg-list-canvas text-list-text-muted'"
                    >
                        <span class="size-1.5 rounded-full" :class="row.active ? 'bg-success' : 'bg-list-text-muted'" aria-hidden="true" />
                        {{ row.active ? t('DIRECTORY_ACTIVE') : t('DIRECTORY_INACTIVE') }}
                    </span>
                </div>

                <div class="flex items-center justify-end gap-1.5">
                    <button
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-semibold text-on-brand hover:bg-highlight-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        @click="emit('view', row.id)"
                    >
                        <Icon class="size-3.5" icon="material-symbols:arrow-outward-rounded" aria-hidden="true" />
                        {{ t('DIRECTORY_VIEW_PROFILE') }}
                    </button>
                    <a
                        v-if="row.email"
                        class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg bg-primary text-on-brand hover:bg-highlight-dark"
                        :aria-label="t('DIRECTORY_MAIL')"
                        :href="`mailto:${row.email}`"
                    >
                        <Icon class="size-4" icon="material-symbols:mail-outline-rounded" />
                    </a>
                    <button
                        v-else
                        type="button"
                        disabled
                        class="inline-flex size-9 cursor-not-allowed items-center justify-center rounded-lg border border-list-border bg-list-canvas text-list-text-muted opacity-50"
                        :aria-label="t('DIRECTORY_EMAIL_UNAVAILABLE')"
                        :title="t('DIRECTORY_EMAIL_UNAVAILABLE')"
                    >
                        <Icon class="size-4" icon="material-symbols:mail-outline-rounded" />
                    </button>
                </div>
            </article>
        </div>

        <div class="md:hidden">
            <article v-for="row in rows" :key="`mobile-${row.id}`" class="border-b border-list-border px-3 py-3 last:border-b-0">
                <button type="button" class="flex w-full cursor-pointer items-center gap-3 text-left" @click="emit('view', row.id)">
                    <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-light text-xs font-bold text-emphasis">
                        <img v-if="row.photo && !failedPhotos.has(row.id)" :alt="row.name" class="size-full object-cover" :src="row.photo" @error="failedPhotos.add(row.id)" />
                        <span v-else>{{ row.initials || '•' }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-list-text">{{ row.name }}</span>
                        <span v-if="row.role" class="block truncate text-xs text-list-text-muted">{{ row.role }}</span>
                        <span v-if="row.location" class="block truncate text-xs text-list-text-muted">{{ row.location }}</span>
                    </span>
                    <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                </button>
                <div v-if="row.skills.length" class="mt-2 flex flex-wrap gap-1">
                    <span
                        v-for="skill in row.skills.slice(0, 3)"
                        :key="skill.key"
                        class="inline-flex max-w-full rounded-full border border-list-border bg-list-canvas px-2 py-0.5 text-[11px] font-medium text-list-text"
                    >
                        <span class="truncate">{{ skill.label }}</span>
                    </span>
                </div>
            </article>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { computed, reactive } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'EmployeeDirectoryTable' });

    type Badge = {
        key: string;
        label: string;
        matched: boolean;
        expired: boolean;
        style?: Record<string, string>;
    };

    type Row = {
        id: number;
        name: string;
        initials: string;
        role: string;
        location: string;
        photo: string;
        email: string;
        phone: string;
        active: boolean;
        skills: Badge[];
        certificates: Badge[];
    };

    const props = defineProps<{
        items: Record<string, unknown>[];
        query?: string;
    }>();

    const emit = defineEmits<{
        view: [id: number];
    }>();

    const { t } = useI18n();
    const failedPhotos = reactive(new Set<number>());

    const rows = computed(() => props.items.map(toRow));

    function extraLabels(badges: Badge[]): string {
        return badges.slice(2).map((badge) => badge.label).join(', ');
    }

    function badgeClass(badge: Badge): string {
        if (badge.expired) return 'border-list-border bg-list-canvas text-list-text-muted line-through';
        if (badge.matched) return 'border-primary bg-primary-light text-emphasis';
        if (badge.style) return 'border-transparent';
        return 'border-list-border bg-list-surface text-list-text';
    }

    function toRow(employee: Record<string, unknown>): Row {
        const first = text(employee.first_name);
        const last = text(employee.last_name);
        const name = `${first} ${last}`.trim();
        const stored = text(employee.initials);
        const matches = Array.isArray(employee.expertise_matches) ? employee.expertise_matches : [];
        const matchedSkills = new Set(
            matches
                .filter((match) => match && typeof match === 'object' && (match as { kind?: string }).kind !== 'certificate')
                .map((match) => text((match as { name?: unknown }).name).toLowerCase())
                .filter(Boolean),
        );

        return {
            id: Number(employee.id),
            name,
            initials: stored || `${first.charAt(0)}${last.charAt(0)}`.toUpperCase(),
            role: nestedName(employee.employee_role),
            location: nestedName(employee.employee_location),
            photo: photoOf(employee.image),
            email: text(employee.business_email),
            phone: text(employee.business_phone),
            active: employee.is_active !== false,
            skills: listOf(employee.skills).map((skill, index) => ({
                key: `${text(skill.id) || index}`,
                label: text(skill.name),
                matched: matchedSkills.has(text(skill.name).toLowerCase()),
                expired: false,
                style: colors(skill),
            })).filter((skill) => skill.label !== ''),
            certificates: listOf(employee.certificates).map((certificate, index) => ({
                key: `${text(certificate.id) || index}`,
                label: text(certificate.name),
                matched: false,
                expired: expired(certificate.expires_at),
                style: colors(certificate),
            })).filter((certificate) => certificate.label !== ''),
        };
    }

    function text(value: unknown): string {
        return typeof value === 'string' || typeof value === 'number' ? String(value).trim() : '';
    }

    function nestedName(value: unknown): string {
        if (value && typeof value === 'object' && 'name' in value) {
            return text((value as { name?: unknown }).name);
        }
        return '';
    }

    function photoOf(value: unknown): string {
        if (!value || typeof value !== 'object') return '';
        const image = value as { thumb_url?: unknown; url?: unknown };
        return text(image.thumb_url) || text(image.url);
    }

    function listOf(value: unknown): Record<string, unknown>[] {
        if (!Array.isArray(value)) return [];
        return value.filter((item): item is Record<string, unknown> => Boolean(item) && typeof item === 'object');
    }

    function colors(record: Record<string, unknown>): Record<string, string> | undefined {
        const background = hex(record.label_background_color);
        const color = hex(record.label_text_color);
        const border = hex(record.label_border_color);
        if (!background && !color && !border) return undefined;
        return {
            ...(background ? { backgroundColor: background } : {}),
            ...(color ? { color } : {}),
            ...(border ? { borderColor: border } : {}),
        };
    }

    function hex(value: unknown): string {
        const color = text(value);
        return /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(color) ? color : '';
    }

    function expired(value: unknown): boolean {
        const date = text(value);
        if (!date) return false;
        const parsed = new Date(`${date}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return false;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return parsed < today;
    }
</script>
