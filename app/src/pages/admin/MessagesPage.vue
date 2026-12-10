<template>
    <PageLayout class="!overflow-hidden" :label="t('MESSAGES_TITLE')">
        <div class="relative flex h-full min-h-0 flex-col overflow-hidden">
            <div class="relative min-h-0 flex-1 overflow-y-auto pt-4 pb-4">
                <header
                    class="messages-header relative isolate mb-3 overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5"
                    :class="managing ? 'sticky top-0 z-30' : ''"
                >
                    <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                        <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                    </svg>
                    <div class="relative z-[1] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="messages-header__icon grid size-10 shrink-0 place-items-center rounded-xl bg-primary-light text-primary">
                            <Icon class="size-5" icon="material-symbols:chat-outline-rounded" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h1 class="flex items-center gap-1.5 text-2xl font-semibold tracking-tight text-list-text">
                                {{ t('MESSAGES_TITLE') }}
                                <HelpTrigger context="messages.compose" />
                            </h1>
                            <p class="mt-0.5 text-sm text-list-text-muted">{{ t('MESSAGES_INTRO') }}</p>
                        </div>
                    </div>
                    <div v-if="managing || unreadCount > 0" class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="!managing && unreadCount > 0"
                            class="inline-flex h-8 items-center rounded-full bg-primary-light px-3 text-xs font-semibold text-primary xl:hidden"
                        >
                            {{ t('MESSAGES_UNREAD', { count: unreadCount }) }}
                        </span>
                        <button
                            v-if="managing"
                            type="button"
                            class="inline-flex h-9 cursor-pointer items-center rounded-full border border-list-border bg-list-surface px-4 text-sm font-semibold text-list-text shadow-sm hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary"
                            @click="managing = false"
                        >
                            {{ t('MESSAGES_BACK') }}
                        </button>
                        <button
                            v-if="managing && canCreate"
                            type="button"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full bg-primary px-4 text-sm font-semibold text-on-brand shadow-sm transition-colors duration-150 hover:bg-highlight-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            @click="openCompose(null)"
                        >
                            <Icon icon="material-symbols:add" class="size-4" aria-hidden="true" />
                            {{ t('MESSAGES_NEW') }}
                        </button>
                    </div>
                    </div>
                </header>

                <MessageManageView
                    v-if="managing"
                    :drafts="draftItems"
                    :published="managed"
                    :can-publish="canPublish"
                    :can-update="canUpdate"
                    :can-delete="canDelete"
                    :failed="manageFailed"
                    @view="openReader"
                    @edit="openCompose"
                    @publish="confirmPublish"
                    @remove="confirmDelete"
                />

                <template v-else>
                    <UiStickySurface v-slot="{ scrolled }" class="messages-toolbar">
                        <section
                            class="relative rounded-2xl border border-list-border px-3 py-2.5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_20px_-16px_rgba(15,23,42,0.35)] transition-[background-color,box-shadow,backdrop-filter] duration-200 ease-out motion-reduce:transition-none"
                            :class="
                                scrolled
                                    ? 'bg-[color-mix(in_srgb,var(--color-list-surface)_88%,transparent)] shadow-[0_10px_28px_-16px_rgba(15,23,42,0.45)] backdrop-blur-md'
                                    : 'bg-list-surface'
                            "
                        >
                            <div class="flex flex-col gap-2 md:flex-row md:items-center">
                                <form class="flex min-w-0 flex-1 items-center" @submit.prevent>
                                    <label class="sr-only" for="messages-search">{{ t('MESSAGES_SEARCH') }}</label>
                                    <div class="relative min-w-0 flex-1">
                                        <Icon class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-list-text-muted" icon="material-symbols:search-rounded" />
                                        <input
                                            id="messages-search"
                                            v-model="query"
                                            type="search"
                                            autocomplete="off"
                                            :placeholder="t('MESSAGES_SEARCH')"
                                            class="h-9 w-full min-w-0 rounded-xl border border-list-border bg-list-canvas/70 pr-9 pl-10 text-sm text-list-text outline-none placeholder:text-list-text-muted focus:border-primary focus:bg-list-surface focus:ring-2 focus:ring-primary/15 [&::-webkit-search-cancel-button]:hidden"
                                        />
                                        <button
                                            v-if="query"
                                            type="button"
                                            class="absolute top-1/2 right-1.5 inline-flex size-6 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-list-text-muted hover:bg-list-canvas hover:text-list-text focus-visible:outline-2 focus-visible:outline-primary"
                                            :aria-label="t('USERS_CLEAR_SEARCH')"
                                            @click="query = ''"
                                        >
                                            <Icon icon="material-symbols:close-rounded" class="size-3.5" />
                                        </button>
                                    </div>
                                </form>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="inline-flex h-9 items-center gap-2 text-sm text-list-text">
                                        <span class="whitespace-nowrap">{{ t('MESSAGES_UNREAD_ONLY') }}</span>
                                        <ToggleSwitch v-model="unreadOnly" :label="t('MESSAGES_UNREAD_ONLY')" />
                                    </label>
                                    <ChoiceDropdown
                                        v-model="sort"
                                        :aria-label="t('MESSAGES_SORT')"
                                        :full-width="false"
                                        :options="sortOptions"
                                    />
                                    <router-link
                                        class="inline-flex size-9 items-center justify-center rounded-xl border border-list-border bg-list-surface text-list-text transition-colors duration-150 hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        :to="{ name: 'admin-account', hash: '#message-preferences' }"
                                        :aria-label="t('MESSAGE_PREFERENCES_TITLE')"
                                        :title="t('MESSAGE_PREFERENCES_TITLE')"
                                    >
                                        <Icon class="size-4" icon="material-symbols:tune-rounded" />
                                    </router-link>
                                    <button
                                        v-if="canManage"
                                        type="button"
                                        class="inline-flex h-9 cursor-pointer items-center rounded-full border border-list-border bg-list-surface px-3.5 text-sm font-semibold text-list-text shadow-sm transition-colors duration-150 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="openManage"
                                    >
                                        {{ t('MESSAGES_MANAGE') }}
                                    </button>
                                    <button
                                        v-if="canCreate"
                                        type="button"
                                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full bg-primary px-3.5 text-sm font-semibold text-on-brand shadow-sm transition-colors duration-150 hover:bg-highlight-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="openCompose(null)"
                                    >
                                        <Icon icon="material-symbols:add" class="size-4" aria-hidden="true" />
                                        {{ t('MESSAGES_NEW') }}
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2.5 flex items-center gap-1.5 overflow-x-auto" role="tablist" :aria-label="t('MESSAGES_TITLE')">
                                <button
                                    v-for="filter in filters"
                                    :key="filter.id"
                                    type="button"
                                    class="inline-flex h-8 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3 text-xs font-semibold transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                    :class="
                                        category === filter.id
                                            ? 'bg-primary text-on-brand'
                                            : 'border border-list-border bg-list-canvas/80 text-list-text hover:bg-list-canvas'
                                    "
                                    :aria-selected="category === filter.id"
                                    role="tab"
                                    @click="selectCategory(filter.id)"
                                >
                                    <Icon :icon="filter.icon" class="size-3.5" aria-hidden="true" />
                                    {{ filter.label }}
                                    <span class="tabular-nums" :class="category === filter.id ? 'text-on-brand/80' : 'text-list-text-muted'">{{ countFor(filter.id) }}</span>
                                </button>
                                <button
                                    v-if="filtersActive"
                                    type="button"
                                    class="h-8 shrink-0 cursor-pointer rounded-full px-2 text-xs font-semibold text-primary hover:underline focus-visible:outline-2 focus-visible:outline-primary"
                                    @click="clearFilters"
                                >
                                    {{ t('MESSAGES_CLEAR_FILTERS') }}
                                </button>
                            </div>
                        </section>
                    </UiStickySurface>

                    <div class="pt-4">
                    <div v-if="isLoading && feed.length === 0" class="flex flex-col gap-3" role="status" :aria-label="t('MESSAGES_LOADING')">
                        <div v-for="row in 3" :key="row" class="h-28 animate-pulse rounded-xl bg-list-surface motion-reduce:animate-none" />
                    </div>
                    <p v-else-if="failed && feed.length === 0" role="alert" class="flex items-center gap-3 rounded-xl border border-list-border bg-list-surface px-4 py-6 text-sm text-list-text">
                        {{ t('MESSAGES_ERROR') }}
                        <button type="button" class="cursor-pointer font-semibold underline" @click="load('feed')">{{ t('MESSAGES_RETRY') }}</button>
                    </p>
                    <div v-else class="grid items-start gap-x-6 gap-y-4 xl:grid-cols-[minmax(0,1fr)_18.5rem]">
                        <div class="min-w-0">
                            <div
                                v-if="filtered.length === 0"
                                role="status"
                                class="rounded-2xl border border-dashed border-list-border bg-list-surface px-4 py-10 text-center"
                            >
                                <p class="m-0 text-sm font-semibold text-list-text">{{ emptyTitle }}</p>
                                <p class="m-0 mt-1 text-sm text-list-text-muted">{{ emptyHint }}</p>
                                <button v-if="filtersActive" type="button" class="mt-3 cursor-pointer text-sm font-semibold text-primary" @click="clearFilters">
                                    {{ t('MESSAGES_CLEAR_FILTERS') }}
                                </button>
                            </div>
                            <div v-else class="message-timeline relative">
                                <div class="absolute top-4 bottom-6 left-[15px] w-0.5 rounded-full bg-list-text-muted/45" aria-hidden="true" />
                                <section v-for="(group, groupIndex) in groups" :key="group.id" class="message-timeline__group mb-5" :style="{ animationDelay: `${Math.min(groupIndex, 6) * 40}ms` }">
                                    <h2 class="relative mb-3 flex items-center gap-3">
                                        <span class="z-10 grid size-8 place-items-center rounded-full border border-list-border bg-list-surface text-list-text-muted shadow-sm">
                                            <Icon icon="material-symbols:calendar-today-outline-rounded" class="size-4" aria-hidden="true" />
                                        </span>
                                        <span class="flex min-w-0 flex-wrap items-baseline gap-x-2">
                                            <span class="text-base font-semibold text-list-text">{{ group.title }}</span>
                                            <span class="text-sm text-list-text-muted">{{ group.detail }}</span>
                                        </span>
                                    </h2>
                                    <ol class="m-0 list-none p-0">
                                        <li
                                            v-for="(message, index) in group.messages"
                                            :key="message.id"
                                            class="message-timeline__item relative pb-3 pl-12"
                                            :style="{ animationDelay: `${Math.min(groupIndex * 4 + index, 8) * 40}ms` }"
                                        >
                                            <span
                                                class="absolute top-6 left-[11px] z-10 size-2.5 rounded-full ring-4 ring-list-canvas transition-colors duration-200 motion-reduce:transition-none"
                                                :class="isUnread(message.id) ? 'bg-primary' : 'bg-list-text-muted'"
                                                aria-hidden="true"
                                            />
                                            <MessageFeedCard
                                                :message="message"
                                                :unread="isUnread(message.id)"
                                                @react="onReact"
                                                @open="openReader"
                                            />
                                        </li>
                                    </ol>
                                </section>
                                <div class="relative pl-12">
                                    <span class="absolute top-4 left-[11px] size-2.5 rounded-full bg-list-border ring-4 ring-list-canvas" aria-hidden="true" />
                                    <button
                                        v-if="visible.length < filtered.length"
                                        type="button"
                                        class="h-10 w-full cursor-pointer rounded-xl border border-list-border bg-list-surface text-sm font-semibold text-list-text transition-colors duration-150 hover:border-primary focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="visibleCount += pageSize"
                                    >
                                        {{ t('MESSAGES_LOAD_MORE') }}
                                    </button>
                                    <p v-else-if="filtered.length > pageSize" class="m-0 py-2 text-center text-xs text-list-text-muted">{{ t('MESSAGES_END') }}</p>
                                </div>
                            </div>
                        </div>
                        <aside class="flex flex-col gap-3">
                            <button
                                type="button"
                                class="relative overflow-hidden rounded-2xl border border-primary/15 bg-list-surface p-4 text-left shadow-[0_1px_2px_rgba(15,23,42,0.04),0_10px_24px_-18px_rgba(15,23,42,0.35)] transition-[border-color,box-shadow] duration-150 hover:border-primary/30 focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                :aria-pressed="unreadOnly && category === 'all'"
                                @click="toggleUnreadOverview"
                            >
                                <span class="pointer-events-none absolute inset-0 bg-[radial-gradient(120%_140%_at_100%_0%,color-mix(in_srgb,var(--color-primary)_16%,transparent),transparent_58%)]" aria-hidden="true" />
                                <span class="relative flex items-center gap-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary text-on-brand shadow-sm">
                                        <Icon icon="material-symbols:chat-bubble-outline-rounded" class="size-5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-list-text">{{ t('MESSAGES_UNREAD_PANEL', { count: scopedUnread }) }}</span>
                                        <span class="mt-0.5 block text-xs text-list-text-muted">{{ t('MESSAGES_UNREAD_OF', { count: scopedTotal }) }}</span>
                                    </span>
                                    <Icon icon="material-symbols:chevron-right-rounded" class="size-5 shrink-0 text-list-text-muted" aria-hidden="true" />
                                </span>
                            </button>
                            <section class="rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_10px_24px_-18px_rgba(15,23,42,0.28)]">
                                <h2 class="m-0 mb-2 flex items-center gap-2 px-1 text-sm font-semibold text-list-text">
                                    <Icon icon="material-symbols:filter-list-rounded" class="size-4 text-list-text-muted" />
                                    {{ t('MESSAGES_QUICK_FILTERS') }}
                                </h2>
                                <div class="flex flex-col gap-0.5" role="group" :aria-label="t('MESSAGES_QUICK_FILTERS')">
                                    <button
                                        v-for="filter in quickFilters"
                                        :key="filter.id"
                                        type="button"
                                        class="flex h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-2 text-sm transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        :class="filter.active ? 'bg-primary-light font-semibold text-emphasis' : 'text-list-text hover:bg-list-canvas'"
                                        :aria-pressed="filter.active"
                                        @click="applyQuickFilter(filter.id)"
                                    >
                                        <Icon :icon="filter.icon" class="size-4 shrink-0" :class="filter.active ? 'text-primary' : 'text-list-text-muted'" />
                                        <span class="min-w-0 flex-1 text-left">{{ filter.label }}</span>
                                        <span
                                            class="inline-flex min-w-6 justify-center rounded-full px-1.5 text-xs font-semibold tabular-nums"
                                            :class="filter.active ? 'bg-list-surface text-primary' : 'bg-list-canvas text-list-text-muted'"
                                        >
                                            {{ filter.count }}
                                        </span>
                                    </button>
                                </div>
                            </section>
                            <section v-if="recent.length" class="rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_10px_24px_-18px_rgba(15,23,42,0.28)]">
                                <h2 class="m-0 mb-2 flex items-center gap-2 px-1 text-sm font-semibold text-list-text">
                                    <Icon icon="material-symbols:history-rounded" class="size-4 text-list-text-muted" />
                                    {{ t('MESSAGES_RECENT') }}
                                </h2>
                                <div class="relative">
                                    <div class="absolute top-3 bottom-3 left-1 w-0.5 rounded-full bg-list-text-muted/40" aria-hidden="true" />
                                    <button
                                        v-for="(message, index) in recent"
                                        :key="message.id"
                                        type="button"
                                        class="relative flex w-full cursor-pointer gap-3 rounded-lg py-1.5 pr-1 pl-0 text-left transition-colors duration-150 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                                        @click="openReader(message)"
                                    >
                                        <span
                                            class="relative z-10 mt-1.5 size-2.5 shrink-0 rounded-full ring-4 ring-list-surface"
                                            :class="index === 0 ? 'bg-primary' : 'bg-list-text-muted/45'"
                                            aria-hidden="true"
                                        />
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm" :class="index === 0 ? 'font-semibold text-list-text' : 'text-list-text'">{{ message.title }}</span>
                                            <span class="block text-xs text-list-text-muted">{{ recentWhen(message) }}</span>
                                        </span>
                                    </button>
                                </div>
                            </section>
                        </aside>
                    </div>
                    </div>
                </template>
            </div>
            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-4 bg-gradient-to-t from-list-canvas to-transparent"></div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { PageLayout, ToggleSwitch, UiStickySurface } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import HelpTrigger from '@/components/help/HelpTrigger.vue';
    import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
    import { useI18n } from 'vue-i18n';
    import ChoiceDropdown from '@/components/inputs/ChoiceDropdown.vue';
    import MessageComposeModal from '@/components/messages/MessageComposeModal.vue';
    import MessageFeedCard from '@/components/messages/MessageFeedCard.vue';
    import MessageManageView from '@/components/messages/MessageManageView.vue';
    import MessageReaderModal from '@/components/messages/MessageReaderModal.vue';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { type FeedMessage, useMessages } from '@/composables/useMessages';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType';
    import { ModalType } from '@/modules/enums/support/modals/ModalType';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant';
    import { formatMessageDate, messageCategoryAppearance } from '@/modules/messages/messagePresentation';
    import { readSeenMessageIds } from '@/modules/messages/seenMessages';

    defineOptions({ name: 'MessagesPage' });

    const { t, locale } = useI18n();
    const modalService = useModalService();
    const toast = useToastService();
    const {
        feed,
        managed,
        draftItems,
        canPublish,
        canCreate,
        canUpdate,
        canDelete,
        failed,
        manageFailed,
        isLoading,
        load,
        react,
        publish,
        removeDraft,
    } = useMessages();

    const category = ref<'all' | 'company' | 'people' | 'milestones'>('all');
    const query = ref('');
    const unreadOnly = ref(false);
    const sort = ref<'newest' | 'oldest'>('newest');
    const managing = ref(false);
    const visibleCount = ref(8);
    const pageSize = 8;
    const seenVersion = ref(0);
    const canManage = computed(() => canPublish.value || canCreate.value || canUpdate.value || canDelete.value);
    const filters = computed(() => [
        { id: 'all' as const, label: t('MESSAGES_FILTER_ALL'), icon: 'material-symbols:forum-outline-rounded' },
        { id: 'company' as const, label: t('MESSAGES_FILTER_COMPANY'), icon: messageCategoryAppearance('company').icon },
        { id: 'people' as const, label: t('MESSAGE_CATEGORY_PEOPLE'), icon: messageCategoryAppearance('people').icon },
        { id: 'milestones' as const, label: t('MESSAGE_CATEGORY_MILESTONES'), icon: messageCategoryAppearance('milestones').icon },
    ]);
    const sortOptions = computed(() => [
        { value: 'newest' as const, label: t('MESSAGES_SORT_NEWEST') },
        { value: 'oldest' as const, label: t('MESSAGES_SORT_OLDEST') },
    ]);
    const seenIds = computed(() => {
        seenVersion.value;
        return new Set(readSeenMessageIds() ?? []);
    });
    const filtered = computed(() => {
        const needle = query.value.trim().toLowerCase();
        const rows = feed.value.filter((message) => {
            if (category.value !== 'all' && message.category !== category.value) return false;
            if (unreadOnly.value && !isUnread(message.id)) return false;
            if (!needle) return true;
            const haystack = [message.title, message.text, message.subjectName, message.authorName].join(' ').toLowerCase();
            return haystack.includes(needle);
        });
        return rows.sort((left, right) => {
            const leftTime = Date.parse(left.publishedAt ?? left.updatedAt ?? '') || 0;
            const rightTime = Date.parse(right.publishedAt ?? right.updatedAt ?? '') || 0;
            return sort.value === 'oldest' ? leftTime - rightTime : rightTime - leftTime;
        });
    });
    const visible = computed(() => filtered.value.slice(0, visibleCount.value));
    const unreadCount = computed(() => feed.value.filter((message) => isUnread(message.id)).length);
    const scopedMessages = computed(() =>
        category.value === 'all' ? feed.value : feed.value.filter((message) => message.category === category.value),
    );
    const scopedUnread = computed(() => scopedMessages.value.filter((message) => isUnread(message.id)).length);
    const scopedTotal = computed(() => scopedMessages.value.length);
    const filtersActive = computed(() => query.value.trim() !== '' || category.value !== 'all' || unreadOnly.value);
    const groups = computed(() => groupMessages(visible.value));
    const recent = computed(() =>
        [...feed.value]
            .sort((left, right) => messageTime(right) - messageTime(left))
            .slice(0, 4),
    );
    const quickFilters = computed(() => [
        { id: 'all' as const, label: t('MESSAGES_FILTER_ALL'), icon: 'material-symbols:forum-outline-rounded', count: feed.value.length, active: category.value === 'all' && !unreadOnly.value },
        { id: 'unread' as const, label: t('MESSAGES_QUICK_UNREAD'), icon: 'material-symbols:mark-chat-unread-outline-rounded', count: unreadCount.value, active: unreadOnly.value && category.value === 'all' },
        { id: 'company' as const, label: t('MESSAGES_FILTER_COMPANY'), icon: messageCategoryAppearance('company').icon, count: countFor('company'), active: category.value === 'company' && !unreadOnly.value },
        { id: 'people' as const, label: t('MESSAGE_CATEGORY_PEOPLE'), icon: messageCategoryAppearance('people').icon, count: countFor('people'), active: category.value === 'people' && !unreadOnly.value },
        { id: 'milestones' as const, label: t('MESSAGE_CATEGORY_MILESTONES'), icon: messageCategoryAppearance('milestones').icon, count: countFor('milestones'), active: category.value === 'milestones' && !unreadOnly.value },
    ]);
    const emptyTitle = computed(() => {
        if (unreadOnly.value && feed.value.length > 0) return t('MESSAGES_CAUGHT_UP');
        if (query.value.trim() || category.value !== 'all') return t('MESSAGES_NONE_FOUND');
        return t('MESSAGES_EMPTY');
    });
    const emptyHint = computed(() => (filtersActive.value ? t('MESSAGES_EMPTY_FILTER') : ''));

    function isUnread(id: string): boolean {
        return !seenIds.value.has(id);
    }

    function countFor(id: 'all' | 'company' | 'people' | 'milestones'): number {
        if (id === 'all') return feed.value.length;
        return feed.value.filter((message) => message.category === id).length;
    }

    function messageTime(message: FeedMessage): number {
        return Date.parse(message.publishedAt ?? message.updatedAt ?? '') || 0;
    }

    function startOfDay(date: Date): number {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime();
    }

    function startOfWeek(date: Date): number {
        const copy = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        const day = copy.getDay();
        copy.setDate(copy.getDate() - (day === 0 ? 6 : day - 1));
        return copy.getTime();
    }

    function addDays(time: number, days: number): Date {
        const date = new Date(time);
        date.setDate(date.getDate() + days);
        return date;
    }

    function formatShort(date: Date): string {
        return new Intl.DateTimeFormat(locale.value === 'nl' ? 'nl-NL' : 'en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    }

    function formatRange(start: Date, end: Date): string {
        if (startOfDay(start) === startOfDay(end)) return formatShort(start);
        const sameMonth = start.getMonth() === end.getMonth() && start.getFullYear() === end.getFullYear();
        if (!sameMonth) return `${formatShort(start)} – ${formatShort(end)}`;
        const month = new Intl.DateTimeFormat(locale.value === 'nl' ? 'nl-NL' : 'en-GB', { month: 'short', year: 'numeric' }).format(end);
        return `${start.getDate()}–${end.getDate()} ${month}`;
    }

    function monthTitle(date: Date): string {
        const language = locale.value === 'nl' ? 'nl-NL' : 'en-GB';
        const label = new Intl.DateTimeFormat(language, { month: 'long', year: 'numeric' }).format(date);
        return label.charAt(0).toLocaleUpperCase(language) + label.slice(1);
    }

    function groupKey(timestamp: number): { id: string; title: string; detail: string } {
        const today = startOfDay(new Date());
        const day = timestamp ? startOfDay(new Date(timestamp)) : 0;
        if (day === today) return { id: 'today', title: t('MESSAGES_GROUP_TODAY'), detail: formatShort(new Date(today)) };
        const yesterday = addDays(today, -1).getTime();
        if (day === yesterday) return { id: 'yesterday', title: t('MESSAGES_GROUP_YESTERDAY'), detail: formatShort(new Date(yesterday)) };
        const week = startOfWeek(new Date());
        if (day >= week) return { id: 'week', title: t('MESSAGES_GROUP_WEEK'), detail: formatRange(new Date(week), addDays(week, 6)) };
        const lastWeek = addDays(week, -7).getTime();
        if (day >= lastWeek) return { id: 'last-week', title: t('MESSAGES_GROUP_LAST_WEEK'), detail: formatRange(new Date(lastWeek), addDays(lastWeek, 6)) };
        const date = timestamp ? new Date(timestamp) : new Date();
        return { id: `month-${date.getFullYear()}-${date.getMonth()}`, title: monthTitle(date), detail: '' };
    }

    function groupMessages(messages: FeedMessage[]): Array<{ id: string; title: string; detail: string; messages: FeedMessage[] }> {
        const groups: Array<{ id: string; title: string; detail: string; messages: FeedMessage[] }> = [];
        for (const message of messages) {
            const key = groupKey(messageTime(message));
            let group = groups.find((item) => item.id === key.id);
            if (!group) {
                group = { ...key, messages: [] };
                groups.push(group);
            }
            group.messages.push(message);
        }
        for (const group of groups) {
            if (!group.id.startsWith('month-') || group.messages.length === 0) continue;
            const times = group.messages.map((message) => messageTime(message)).filter((time) => time > 0).sort((left, right) => left - right);
            group.detail = times.length ? formatRange(new Date(times[0]), new Date(times[times.length - 1])) : t('MESSAGES_GROUP_EARLIER_HINT');
        }
        return groups;
    }

    function recentWhen(message: FeedMessage): string {
        return formatMessageDate(message.publishedAt ?? message.updatedAt, locale.value);
    }

    function toggleUnreadOverview(): void {
        if (unreadOnly.value && category.value === 'all') {
            unreadOnly.value = false;
            return;
        }
        category.value = 'all';
        unreadOnly.value = true;
    }

    function selectCategory(next: 'all' | 'company' | 'people' | 'milestones'): void {
        category.value = next;
        visibleCount.value = pageSize;
    }

    function applyQuickFilter(id: 'all' | 'unread' | 'company' | 'people' | 'milestones'): void {
        if (id === 'unread') {
            unreadOnly.value = true;
            category.value = 'all';
        } else if (id === 'all') {
            category.value = 'all';
            unreadOnly.value = false;
        } else {
            category.value = id;
            unreadOnly.value = false;
        }
        visibleCount.value = pageSize;
    }

    function clearFilters(): void {
        query.value = '';
        category.value = 'all';
        unreadOnly.value = false;
        visibleCount.value = pageSize;
    }

    function bumpSeen(): void {
        seenVersion.value += 1;
    }

    async function onReact(id: string, emoji: string | null): Promise<void> {
        try {
            await react(id, emoji);
        } catch {
            toast.error('MESSAGE_REACTION_FAILED');
        }
    }

    function openCompose(message: FeedMessage | null): void {
        if (message && message.type !== 'contract') return;
        void modalService.open({
            title: message ? 'MESSAGE_COMPOSE_EDIT' : 'MESSAGE_COMPOSE_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: MessageComposeModal,
            bare: true,
            disableDefaultPadding: true,
            widthClass: 'w-full max-w-xl',
            panelClass: '!h-auto !rounded-2xl !border-list-border !bg-list-surface !text-list-text',
            props: { message, canPublish: canPublish.value },
        });
    }

    function openReader(message: FeedMessage): void {
        void modalService.open({
            title: 'MESSAGES_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: MessageReaderModal,
            bare: true,
            disableDefaultPadding: true,
            widthClass: 'w-full max-w-xl',
            panelClass: '!h-auto !rounded-2xl !border-list-border !bg-list-surface !text-list-text',
            props: { id: message.id },
        });
    }

    async function confirmPublish(message: FeedMessage): Promise<void> {
        const confirmed = await modalService.open({
            title: 'MESSAGE_PUBLISH_CONFIRM_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: { message: 'MESSAGE_PUBLISH_CONFIRM', variant: ModalVariant.INFO },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'MESSAGE_COMPOSE_PUBLISH', variant: ModalActionType.PRIMARY, target: ModalActionTarget.CONFIRM },
            ],
        });
        if (confirmed.type !== ModalResultType.ACCEPT) return;
        try {
            await publish(message.id);
            toast.success('MESSAGE_PUBLISHED_TOAST');
        } catch {
            toast.error('MESSAGE_SAVE_ERROR');
        }
    }

    async function confirmDelete(message: FeedMessage): Promise<void> {
        const confirmed = await modalService.open({
            title: 'MESSAGE_DELETE_CONFIRM_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: { message: 'MESSAGE_DELETE_CONFIRM', variant: ModalVariant.WARNING },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'MESSAGE_DELETE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.CONFIRM },
            ],
        });
        if (confirmed.type !== ModalResultType.ACCEPT) return;
        try {
            await removeDraft(message.id);
            toast.success('MESSAGE_DELETED_TOAST');
        } catch {
            toast.error('MESSAGE_SAVE_ERROR');
        }
    }

    function openManage(): void {
        managing.value = true;
        void load('manage');
    }

    watch([query, unreadOnly, sort], () => {
        visibleCount.value = pageSize;
    });

    onMounted(() => {
        window.addEventListener('hanab-messages-seen', bumpSeen);
        void load('feed');
    });

    onBeforeUnmount(() => {
        window.removeEventListener('hanab-messages-seen', bumpSeen);
    });
</script>

<style scoped>
    .messages-header,
    .messages-header__icon {
        animation: messages-header-in 240ms ease both;
    }

    .messages-toolbar {
        animation: messages-toolbar-in 220ms ease both;
    }

    .message-timeline__group,
    .message-timeline__item {
        animation: message-timeline-in 220ms ease both;
    }

    @keyframes messages-header-in {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    @keyframes messages-toolbar-in {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    @keyframes message-timeline-in {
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
        .messages-header,
        .messages-header__icon,
        .messages-toolbar,
        .message-timeline__group,
        .message-timeline__item {
            animation: none;
        }
    }
</style>
