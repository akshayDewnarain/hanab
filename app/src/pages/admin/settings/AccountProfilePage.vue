<template>
    <PageLayout :label="t('ACCOUNT_PROFILE')">
        <div class="relative flex min-h-0 flex-1 flex-col">
            <div ref="scroller" class="min-h-0 flex-1 overflow-y-auto pt-4">
                <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-1 pt-1 pb-10">
                    <header class="ui-list-in relative isolate overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_42%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
                        <svg class="pointer-events-none absolute inset-y-0 right-0 z-0 h-full w-[58%] max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                            <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                        </svg>
                        <div class="relative z-[1] flex min-w-0 items-center gap-4">
                            <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-full border border-list-border bg-primary-light text-lg font-semibold text-emphasis sm:size-20">
                                <img v-if="shownAvatar" alt="" class="size-full object-cover" :src="shownAvatar" @error="avatarFailed = true" />
                                <Icon v-else-if="!initials" class="size-8" icon="material-symbols:person-rounded" aria-hidden="true" />
                                <span v-else>{{ initials }}</span>
                            </div>
                            <div class="min-w-0">
                                <h1 class="m-0 text-2xl font-semibold tracking-tight text-list-text">{{ t('ACCOUNT_PROFILE') }}</h1>
                                <p class="m-0 mt-1 max-w-xl text-sm text-list-text-muted">{{ t('ACCOUNT_PROFILE_INTRO') }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span v-for="item in roleLabels" :key="item" class="inline-flex rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold text-list-text">{{ item }}</span>
                                    <span v-if="statusLabel" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold" :class="user?.status === 'active' ? 'bg-success-light text-success' : 'bg-list-canvas text-list-text-muted'">
                                        <Icon v-if="user?.status === 'active'" class="size-3.5" icon="material-symbols:check-circle-rounded" aria-hidden="true" />
                                        {{ statusLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </header>

                    <div class="grid items-start gap-4 lg:grid-cols-[15rem_minmax(0,1fr)]">
                        <nav class="flex gap-1 overflow-x-auto rounded-xl border border-list-border bg-list-surface p-2 shadow-sm lg:sticky lg:top-0 lg:flex-col" :aria-label="t('ACCOUNT_PROFILE')">
                            <component
                                :is="item.to ? 'router-link' : 'button'"
                                v-for="item in navItems"
                                :key="item.id"
                                class="inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-lg px-3 text-sm transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                :class="section === item.id ? 'bg-primary-light font-semibold text-emphasis' : 'font-medium text-list-text hover:bg-list-row-hover'"
                                :to="item.to"
                                :type="item.to ? undefined : 'button'"
                                @click="item.to ? undefined : openSection(item)"
                            >
                                <Icon class="size-[18px]" :icon="item.icon" aria-hidden="true" />
                                {{ item.label }}
                            </component>
                        </nav>

                        <div class="flex min-w-0 flex-col gap-4">
                            <section id="account-overview" class="scroll-mt-4 rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-light text-emphasis">
                                        <Icon class="size-5" icon="material-symbols:person-outline-rounded" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="m-0 text-base font-semibold text-list-text">{{ t('ACCOUNT_DETAILS_TITLE') }}</h2>
                                        <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('ACCOUNT_DETAILS_INTRO') }}</p>
                                    </div>
                                </div>
                                <dl class="m-0 mt-4 grid gap-4 border-t border-list-border pt-4 sm:grid-cols-3 sm:gap-0 sm:divide-x sm:divide-list-border">
                                    <div class="min-w-0 sm:px-4 sm:first:pl-0 sm:last:pr-0">
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('INVITATION_FULL_NAME') }}</dt>
                                        <dd class="m-0 mt-1 truncate text-sm font-semibold text-list-text">{{ user?.name || '—' }}</dd>
                                    </div>
                                    <div class="min-w-0 sm:px-4">
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('LOGIN_EMAIL') }}</dt>
                                        <dd class="m-0 mt-1 truncate text-sm font-semibold text-list-text">{{ user?.email || '—' }}</dd>
                                    </div>
                                    <div class="min-w-0 sm:px-4 sm:last:pr-0">
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('USERS_ROLE') }}</dt>
                                        <dd class="m-0 mt-1 truncate text-sm font-semibold text-list-text">{{ roleLabels.join(', ') || '—' }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.45fr)_minmax(16rem,0.9fr)]">
                                <MessagePreferencesSection />
                                <section class="rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm">
                                    <div class="flex items-start gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-light text-emphasis">
                                            <Icon class="size-5" icon="material-symbols:shield-outline-rounded" aria-hidden="true" />
                                        </span>
                                        <div class="min-w-0">
                                            <h2 class="m-0 text-base font-semibold text-list-text">{{ t('ACCOUNT_SECURITY_CARD_TITLE') }}</h2>
                                            <p class="m-0 mt-1 text-sm leading-5 text-list-text-muted">{{ t('ACCOUNT_SECURITY_CARD_HELP') }}</p>
                                        </div>
                                    </div>
                                    <div v-if="security" class="mt-2">
                                        <router-link class="flex items-center gap-3 border-t border-list-border py-3 first:border-t-0 hover:text-emphasis" :to="{ name: 'admin-settings-security' }">
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-list-canvas text-list-text">
                                                <Icon class="size-5" icon="material-symbols:lock-outline" aria-hidden="true" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-semibold text-list-text">{{ t('ACCOUNT_PASSWORD_STATUS') }}</span>
                                                <span class="block text-xs text-list-text-muted">{{ passwordLine }}</span>
                                            </span>
                                            <Icon class="size-5 text-list-text-muted" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                                        </router-link>
                                        <router-link class="flex items-center gap-3 border-t border-list-border py-3 hover:text-emphasis" :to="{ name: 'admin-settings-security' }">
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-list-canvas text-list-text">
                                                <Icon class="size-5" icon="material-symbols:phonelink-lock-outline-rounded" aria-hidden="true" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-semibold text-list-text">{{ t('ACCOUNT_2FA_STATUS') }}</span>
                                            </span>
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="security.two_factor_enabled ? 'bg-success-light text-success' : 'bg-list-canvas text-list-text-muted'">
                                                {{ security.two_factor_enabled ? t('ACCOUNT_2FA_ACTIVE') : t('ACCOUNT_2FA_OFF') }}
                                            </span>
                                            <Icon class="size-5 text-list-text-muted" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                                        </router-link>
                                    </div>
                                    <p v-else-if="securityFailed" class="m-0 mt-4 text-sm text-list-text-muted" role="status">
                                        {{ t('ACCOUNT_UNAVAILABLE') }}
                                        <router-link class="ml-1 font-medium text-emphasis" :to="{ name: 'admin-settings-security' }">{{ t('ACCOUNT_SECURITY_OPEN') }}</router-link>
                                    </p>
                                </section>
                            </div>

                            <section v-if="session" id="account-sessions" class="scroll-mt-4 rounded-xl border border-list-border bg-list-surface px-5 py-4 shadow-sm" tabindex="-1">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-light text-emphasis">
                                        <Icon class="size-5" icon="material-symbols:devices-outline-rounded" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="m-0 text-base font-semibold text-list-text">{{ t('ACCOUNT_SESSIONS_TITLE') }}</h2>
                                        <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('ACCOUNT_SESSIONS_INTRO') }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center gap-3 border-t border-list-border pt-4">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-list-canvas text-list-text">
                                        <Icon class="size-5" icon="material-symbols:computer-outline-rounded" aria-hidden="true" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-list-text">{{ t('ACCOUNT_SESSION_CURRENT') }}</span>
                                        <span class="block truncate text-xs text-list-text-muted">{{ sessionLine }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-light px-2 py-0.5 text-xs font-semibold text-success">
                                        <Icon class="size-3.5" icon="material-symbols:check-circle-rounded" aria-hidden="true" />
                                        {{ t('ACCOUNT_STATUS_ACTIVE') }}
                                    </span>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { PageLayout } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed, nextTick, onMounted, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import MessagePreferencesSection from '@/components/messages/MessagePreferencesSection.vue';
    import { useAuthStore } from '@/stores/auth';
    import http from '@/utils/http';

    defineOptions({ name: 'AccountProfilePage' });

    type SecurityStatus = {
        password_set_at: string | null;
        two_factor_enabled: boolean;
    };

    type CurrentSession = {
        platform: string | null;
        browser: string | null;
        last_activity: string | null;
        current: boolean;
    };

    const { t, locale } = useI18n();
    const route = useRoute();
    const router = useRouter();
    const auth = useAuthStore();
    const user = computed(() => auth.user);
    const scroller = ref<HTMLElement | null>(null);
    const security = ref<SecurityStatus | null>(null);
    const securityFailed = ref(false);
    const session = ref<CurrentSession | null>(null);
    const avatarFailed = ref(false);

    const shownAvatar = computed(() => (avatarFailed.value ? '' : user.value?.profile_picture_url || ''));
    const initials = computed(() => {
        const parts = (user.value?.name || '').trim().split(/\s+/).filter(Boolean);
        if (parts.length > 1) return `${parts[0]?.[0] ?? ''}${parts.at(-1)?.[0] ?? ''}`.toUpperCase();
        return parts[0]?.slice(0, 2).toUpperCase() || '';
    });
    const roleLabels = computed(() => {
        const names = user.value?.roles?.map((role) => role.name).filter(Boolean) ?? [];
        const source = names.length ? names : user.value?.role_name ? [user.value.role_name] : [];
        return source.map((name) => {
            const key = `GENERAL_${name.toUpperCase()}`;
            return t(key) !== key ? t(key) : name;
        });
    });
    const statusLabel = computed(() => {
        const status = user.value?.status;
        if (status === 'active') return t('ACCOUNT_STATUS_ACTIVE');
        if (status === 'invited') return t('ACCOUNT_STATUS_INVITED');
        if (status === 'disabled') return t('ACCOUNT_STATUS_DISABLED');
        return '';
    });
    const passwordLine = computed(() => {
        const stamp = security.value?.password_set_at;
        if (!stamp) return t('ACCOUNT_PASSWORD_MANAGE');
        return t('ACCOUNT_PASSWORD_LAST_CHANGED', { when: relativeWhen(stamp) });
    });
    const sessionLine = computed(() => {
        const current = session.value;
        if (!current) return '';
        const when = current.last_activity ? sessionWhen(current.last_activity) : '';
        return [current.platform, current.browser, when].filter(Boolean).join(' · ');
    });
    const section = computed(() => {
        if (route.hash === '#message-preferences') return 'preferences';
        if (route.hash === '#account-sessions') return 'sessions';
        return 'overview';
    });
    const navItems = computed(() => {
        const items: Array<{ id: string; label: string; icon: string; hash: string; to?: { name: string } }> = [
            { id: 'overview', label: t('ACCOUNT_NAV_OVERVIEW'), icon: 'material-symbols:person-outline-rounded', hash: '' },
            { id: 'preferences', label: t('ACCOUNT_NAV_PREFERENCES'), icon: 'material-symbols:notifications-outline-rounded', hash: '#message-preferences' },
            { id: 'security', label: t('ACCOUNT_NAV_SECURITY'), icon: 'material-symbols:shield-outline-rounded', hash: '', to: { name: 'admin-settings-security' } },
        ];
        if (session.value) {
            items.push({ id: 'sessions', label: t('ACCOUNT_NAV_SESSIONS'), icon: 'material-symbols:devices-outline-rounded', hash: '#account-sessions' });
        }
        return items;
    });

    function relativeWhen(value: string): string {
        const then = new Date(value).getTime();
        if (Number.isNaN(then)) return t('ACCOUNT_PASSWORD_MANAGE');
        const days = Math.round((then - Date.now()) / 86_400_000);
        const format = new Intl.RelativeTimeFormat(locale.value, { numeric: 'auto' });
        if (Math.abs(days) < 31) return format.format(days, 'day');
        return format.format(Math.round(days / 30), 'month');
    }

    function sessionWhen(value: string): string {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return '';
        const time = new Intl.DateTimeFormat(locale.value, { hour: '2-digit', minute: '2-digit' }).format(date);
        const sameDay = new Date().toDateString() === date.toDateString();
        if (sameDay) return t('ACCOUNT_SESSION_TODAY', { time });
        return new Intl.DateTimeFormat(locale.value, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(date);
    }

    function revealHash(): void {
        const id = route.hash === '#message-preferences' ? 'message-preferences' : route.hash === '#account-sessions' ? 'account-sessions' : '';
        if (!id) return;
        const target = document.getElementById(id);
        if (!target) return;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
        if (target instanceof HTMLElement) target.focus({ preventScroll: true });
    }

    function openSection(item: { hash: string }): void {
        if (!item.hash) {
            void router.replace({ hash: '' });
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            scroller.value?.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
            return;
        }
        void router.replace({ hash: item.hash });
    }

    watch(() => route.hash, () => {
        void nextTick(revealHash);
    });

    watch(() => user.value?.profile_picture_url, () => {
        avatarFailed = false;
    });

    onMounted(() => {
        void http.get('security/account').then((response) => {
            security.value = response.data.data;
        }).catch(() => {
            securityFailed.value = true;
        });
        void http.get('security/session').then((response) => {
            session.value = response.data.data?.session ?? null;
            void nextTick(revealHash);
        }).catch(() => {
            session.value = null;
        });
        void nextTick(revealHash);
    });
</script>
